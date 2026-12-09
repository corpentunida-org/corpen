<?php

namespace App\Services\Sgrh;

use App\Http\Controllers\AuditoriaController;
use App\Models\Sgrh\Cargo;
use App\Models\Sgrh\Contrato;
use App\Models\Sgrh\Empleado;
use App\Models\Sgrh\TipoContrato;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * SGRH · carga de contratos (sgrh_contratos) desde la plantilla de Excel (hoja «Contratos»).
 * Crea contratos y, si quien importa lo confirma, actualiza los que ya existen (el del mismo tipo y
 * fecha de inicio o, si la fila viene «Activo», el contrato activo del colaborador): la vista previa
 * muestra el antes → después y cada cambio queda en el historial con su causal. Las filas idénticas
 * a lo guardado se ignoran. Mismas reglas que el registro manual:
 *
 * - El colaborador (cod_ter) debe existir en SGRH (importarlo antes con Importar colaboradores).
 * - Tipo de contrato y cargo se buscan por nombre en los catálogos (sin importar mayúsculas,
 *   tildes ni espacios); un cargo repetido en varias áreas se desempata con la columna «area».
 * - fecha_inicio y fecha_vencimiento son obligatorias salvo en «Indefinido»; vencimiento ≥ inicio.
 * - Un colaborador no puede tener dos contratos «Activo» (ni en la base ni en el mismo archivo).
 * - Un contrato «Activo» con vencimiento ya pasado se registra como «Vencido» (con aviso).
 * - Dos filas que apuntan al mismo contrato en el archivo: la segunda se omite.
 * - Cada contrato deja su evento «Creación» con la foto del contrato, queda en la auditoría y el
 *   colaborador pasa a «activo» si queda con contrato activo (como en el registro manual).
 * Las filas con error se omiten (se listan en la vista previa); las demás se graban todas o nada.
 */
class ImportadorContratos
{
    public const HOJA = 'Contratos';

    public const COLUMNAS = [
        'cod_ter', 'nombre', 'tipo_contrato', 'cargo', 'area', 'fecha_inicio', 'fecha_vencimiento',
        'salario', 'estado', 'fecha_terminacion_real', 'fecha_creacion_contrato', 'documento_url',
    ];

    public const ESTADOS = ['Activo', 'Vencido', 'Liquidado', 'Renovado'];

    public function __construct(private HistorialContratos $historial)
    {
    }

    /**
     * Lee el archivo y arma el plan sin grabar nada.
     *
     * @return array{error: ?string, filas: list<array>, nuevos: int, omitidas: int, avisos: int, activan: list<string>, desbloquean: int}
     */
    public function analizar(string $ruta, bool $crearCargos = false): array
    {
        $vacio = fn (string $error) => ['error' => $error, 'filas' => [], 'nuevos' => 0, 'actualizar' => 0, 'iguales' => 0, 'omitidas' => 0, 'avisos' => 0, 'activan' => [], 'desbloquean' => 0, 'cargos_nuevos' => []];
        $nuevosCargos = [];

        try {
            $libro = IOFactory::load($ruta);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('SGRH importar contratos: no se pudo leer el Excel', ['ruta' => $ruta, 'error' => $e->getMessage()]);
            return $vacio('No se pudo leer el archivo. Verifica que sea un Excel (.xlsx) válido.');
        }
        $hoja = $libro->getSheetByName(self::HOJA);
        if (!$hoja) {
            return $vacio('El archivo no tiene la hoja «' . self::HOJA . '». Usa la plantilla descargada desde esta pantalla.');
        }

        // formatData=false: las fechas llegan como número de serie de Excel o como texto.
        $filas = $hoja->toArray(null, true, false, false);
        // Nombres alternos de columna (plantilla anterior: salario_contrato, area_cargo…).
        $alias = ['salario_contrato' => 'salario', 'area_cargo' => 'area', 'area_del_cargo' => 'area', 'cedula' => 'cod_ter'];
        $encabezados = array_map(function ($h) use ($alias) {
            $k = Str::snake(Str::before(trim((string) $h), ' ('));
            return $alias[$k] ?? $k;
        }, array_shift($filas) ?? []);
        if (($encabezados[0] ?? null) !== 'cod_ter') {
            return $vacio('La primera columna de la hoja debe ser «cod_ter» (cédula).');
        }

        $tipos = TipoContrato::where('activo', true)->get(['id', 'nombre']);
        $cargos = Cargo::with('area:id,nombre')->where('activo', true)->get(['id', 'nombre', 'sgrh_area_id']);
        $areas = \App\Models\Sgrh\Area::where('activo', true)->get(['id', 'nombre']);
        $idIndefinido = $tipos->first(fn ($t) => $this->clave($t->nombre) === 'INDEFINIDO')?->id;

        $plan = [];
        $activosEnArchivo = [];
        $clavesEnArchivo = [];
        foreach ($filas as $i => $fila) {
            $numFila = $i + 2;
            $f = array_combine($encabezados, array_pad(array_slice($fila, 0, count($encabezados)), count($encabezados), null));
            $codTer = preg_replace('/\D/', '', (string) ($f['cod_ter'] ?? ''));
            if ($codTer === '') {
                continue;
            }
            $r = ['fila' => $numFila, 'cod_ter' => $codTer, 'nombre' => trim((string) ($f['nombre'] ?? '')), 'errores' => [], 'avisos' => [], 'datos' => [], 'resumen' => []];

            $empleado = Empleado::where('cod_ter', $codTer)->first();
            if (!$empleado) {
                $r['errores'][] = 'el colaborador no existe en SGRH (impórtalo primero en Colaboradores)';
            }
            $r['nombre'] = $r['nombre'] ?: ($empleado?->nombre_completo ?? '');

            // Tipo de contrato
            $tipo = $this->buscar($tipos, (string) ($f['tipo_contrato'] ?? ''));
            if (!$tipo) {
                $r['errores'][] = trim((string) ($f['tipo_contrato'] ?? '')) === ''
                    ? 'falta el tipo de contrato'
                    : "el tipo de contrato «{$f['tipo_contrato']}» no está en el catálogo";
            }
            $esIndefinido = $tipo && $tipo->id === $idIndefinido;

            // Cargo: se compara sin tildes, mayúsculas, «de», puntuación ni plurales. Área: la de la
            // columna «area» o, si no viene, la que se deduce del nombre (sirve para desempatar un
            // cargo repetido y para crear uno nuevo).
            $cargo = null;
            $cargoNuevo = null;
            $textoCargo = trim(preg_replace('/\s+/u', ' ', (string) ($f['cargo'] ?? '')));
            if ($textoCargo === '') {
                $r['errores'][] = 'falta el cargo';
            } else {
                $textoArea = trim((string) ($f['area'] ?? ''));
                $area = $textoArea !== ''
                    ? $areas->first(fn ($a) => $this->clave($a->nombre) === $this->clave($textoArea))
                    : $this->areaDeducida($textoCargo, $areas);
                if ($textoArea !== '' && !$area) {
                    $r['errores'][] = "el área «{$textoArea}» no existe";
                }

                $candidatos = $cargos->filter(fn ($c) => $this->claveCargo($c->nombre) === $this->claveCargo($textoCargo));
                if ($candidatos->isEmpty()) {
                    // Sin coincidencia exacta: se ignora el número final («Asistente de Cartera 2»).
                    $candidatos = $cargos->filter(fn ($c) => $this->claveCargo($c->nombre, true) === $this->claveCargo($textoCargo, true));
                }
                if ($candidatos->count() > 1 && $area) {
                    $candidatos = $candidatos->filter(fn ($c) => $c->sgrh_area_id === $area->id);
                }
                if ($candidatos->count() === 1) {
                    $cargo = $candidatos->first();
                } elseif ($candidatos->count() > 1) {
                    $r['errores'][] = "el cargo «{$textoCargo}» existe en varias áreas (" . $candidatos->map(fn ($c) => $c->area->nombre ?? '—')->implode(', ') . '): indica el área';
                } elseif (!$crearCargos) {
                    $r['errores'][] = "el cargo «{$textoCargo}» no está en el catálogo (marca «Crear en el catálogo los cargos que no existan» y vuelve a subir el archivo)";
                } elseif (!$area) {
                    $r['errores'][] = "el cargo «{$textoCargo}» no existe y no se pudo deducir su área: indícala en la columna «area»";
                } else {
                    $claveNuevo = $this->claveCargo($textoCargo) . '|' . $area->id;
                    $nuevosCargos[$claveNuevo] ??= ['nombre' => $this->nombreCargo($textoCargo), 'sgrh_area_id' => $area->id, 'area' => $area->nombre, 'filas' => []];
                    $nuevosCargos[$claveNuevo]['filas'][] = $numFila;
                    $cargoNuevo = $claveNuevo;
                }
            }

            // Fechas
            $inicio = $this->fecha($f['fecha_inicio'] ?? null, 'fecha_inicio', $r);
            $venc = $this->fecha($f['fecha_vencimiento'] ?? null, 'fecha_vencimiento', $r);
            $terminacion = $this->fecha($f['fecha_terminacion_real'] ?? null, 'fecha_terminacion_real', $r);
            $creacion = $this->fecha($f['fecha_creacion_contrato'] ?? null, 'fecha_creacion_contrato', $r);
            if ($tipo && !$esIndefinido) {
                if (!$inicio) {
                    $r['errores'][] = 'falta la fecha de inicio (solo «Indefinido» puede ir sin ella)';
                }
                if (!$venc) {
                    $r['errores'][] = 'falta la fecha de vencimiento (solo «Indefinido» puede ir sin ella)';
                }
            }
            if ($inicio && $venc && $venc->lt($inicio)) {
                $r['errores'][] = 'la fecha de vencimiento es anterior a la de inicio';
            }

            // Estado
            $textoEstado = trim((string) ($f['estado'] ?? ''));
            $estado = $textoEstado === '' ? 'Activo'
                : collect(self::ESTADOS)->first(fn ($e) => $this->clave($e) === $this->clave($textoEstado));
            if (!$estado) {
                $r['errores'][] = "el estado «{$textoEstado}» no es válido (" . implode(', ', self::ESTADOS) . ')';
            }
            if ($estado === 'Activo' && $venc && $venc->lt(today())) {
                $estado = 'Vencido';
                $r['avisos'][] = 'está «Activo» pero su vencimiento (' . $venc->format('d/m/Y') . ') ya pasó: se registra como «Vencido»';
            }
            if ($estado === 'Liquidado' && !$terminacion) {
                $terminacion = $venc ?? today();
                $r['avisos'][] = 'liquidado sin fecha de terminación: se usa ' . $terminacion->format('d/m/Y');
            }

            // Salario
            $salario = $this->salario($f['salario'] ?? null);
            if ($salario === null) {
                $r['errores'][] = 'falta el salario o no es un número';
            }

            // Enlace al documento
            $url = trim((string) ($f['documento_url'] ?? ''));
            if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
                $r['avisos'][] = 'documento_url no es un enlace válido: se omite';
                $url = '';
            }

            // ¿Es un contrato que ya existe? Primero el del mismo tipo y fecha de inicio; si no hay y
            // la fila viene «Activo», el contrato activo del colaborador (la fila lo corrige).
            $existente = null;
            if ($empleado && $tipo) {
                $existente = Contrato::with('cargo:id,nombre', 'tipoContrato:id,nombre')
                    ->where('empleado_id', $empleado->id)->where('tipo_contrato_id', $tipo->id)
                    ->when($inicio, fn ($q) => $q->whereDate('fecha_inicio', $inicio), fn ($q) => $q->whereNull('fecha_inicio'))
                    ->first();
                if (!$existente && $estado === 'Activo') {
                    $existente = Contrato::with('cargo:id,nombre', 'tipoContrato:id,nombre')
                        ->where('empleado_id', $empleado->id)->where('estado', 'Activo')->first();
                }

                $claveDup = $existente ? "c{$existente->id}" : $empleado->id . '|' . $tipo->id . '|' . ($inicio?->format('Y-m-d') ?? '-');
                if (isset($clavesEnArchivo[$claveDup])) {
                    $r['errores'][] = "contrato repetido en el archivo (igual a la fila {$clavesEnArchivo[$claveDup]})";
                } else {
                    $clavesEnArchivo[$claveDup] = $numFila;
                }

                if ($estado === 'Activo') {
                    $otroActivo = Contrato::where('empleado_id', $empleado->id)->where('estado', 'Activo')
                        ->when($existente, fn ($q) => $q->where('id', '!=', $existente->id))->exists();
                    if ($otroActivo) {
                        $r['errores'][] = 'el colaborador ya tiene otro contrato activo (ciérralo o renuévalo desde su ficha)';
                    } elseif (isset($activosEnArchivo[$empleado->id])) {
                        $r['errores'][] = "el colaborador ya tiene otro contrato «Activo» en la fila {$activosEnArchivo[$empleado->id]}";
                    } elseif (!$r['errores']) {
                        $activosEnArchivo[$empleado->id] = $numFila;
                    }
                }
            }

            if ($inicio && $venc && $estado === 'Activo' && $venc->gt(today()->addYears(2))) {
                $r['avisos'][] = 'el vencimiento es a más de 2 años (' . $venc->format('d/m/Y') . '): revisa que el año esté bien';
            }

            $r['datos'] = [
                'empleado_id'             => $empleado?->id,
                'tipo_contrato_id'        => $tipo?->id,
                'cargo_id'                => $cargo?->id,
                'fecha_inicio'            => $inicio?->format('Y-m-d'),
                'fecha_vencimiento'       => $esIndefinido && !$venc ? null : $venc?->format('Y-m-d'),
                'fecha_terminacion_real'  => $terminacion?->format('Y-m-d'),
                // Fecha de suscripción: la de la plantilla; si no viene, la de inicio; si no, hoy.
                'fecha_creacion_contrato' => ($creacion ?? $inicio ?? today())->format('Y-m-d'),
                'estado'                  => $estado,
                'salario_contrato'        => $salario,
                'documento_url'           => $url ?: null,
            ];
            $r['cargo_nuevo'] = $cargoNuevo;
            $r['accion'] = 'crear';
            $r['existente_id'] = null;
            $r['cambios'] = [];
            $r['cambios_datos'] = [];
            if ($existente && !$r['errores']) {
                $r['existente_id'] = $existente->id;
                [$r['cambios'], $r['cambios_datos']] = $this->diferencias($existente, $r['datos'], $cargo, $cargoNuevo ? $nuevosCargos[$cargoNuevo]['nombre'] : null, $tipo);
                $r['accion'] = $r['cambios'] ? 'actualizar' : 'igual';
            }
            $r['resumen'] = [
                'tipo'   => $tipo?->nombre,
                'cargo'  => $cargo
                    ? $cargo->nombre . ' · ' . ($cargo->area->nombre ?? '—')
                    : ($cargoNuevo ? $nuevosCargos[$cargoNuevo]['nombre'] . ' · ' . $nuevosCargos[$cargoNuevo]['area'] . ' (nuevo)' : null),
                'estado_empleado' => $empleado?->estado,
                'correo' => $empleado?->correo_corporativo,
            ];
            $plan[] = $r;
        }

        $validas = array_filter($plan, fn ($r) => !$r['errores']);
        $aGrabar = array_filter($validas, fn ($r) => $r['accion'] !== 'igual');
        $deCrear = array_filter($validas, fn ($r) => $r['accion'] === 'crear');

        // Cargos nuevos: solo los que usa alguna fila que se crea o se actualiza.
        $filasGrabar = array_column($aGrabar, 'accion', 'fila');
        $cargosNuevos = [];
        foreach ($nuevosCargos as $clave => $c) {
            $filas = array_values(array_filter($c['filas'], fn ($n) => isset($filasGrabar[$n])));
            if ($filas) {
                $cargosNuevos[$clave] = ['nombre' => $c['nombre'], 'sgrh_area_id' => $c['sgrh_area_id'], 'area' => $c['area'], 'filas' => $filas,
                    // Si solo lo usan contratos existentes, se crea únicamente si se elige actualizarlos.
                    'solo_actualizacion' => !array_filter($filas, fn ($n) => $filasGrabar[$n] === 'crear')];
            }
        }

        // Colaboradores que pasan a «activo» con los contratos nuevos (y usuarios que se desbloquean).
        $activan = [];
        $correos = [];
        foreach ($deCrear as $r) {
            if ($r['datos']['estado'] === 'Activo' && $r['resumen']['estado_empleado'] !== 'activo') {
                $activan[$r['cod_ter']] = $r['nombre'] ?: $r['cod_ter'];
                if ($r['resumen']['correo']) {
                    $correos[] = mb_strtolower($r['resumen']['correo']);
                }
            }
        }
        $desbloquean = $correos
            ? DB::table('users')->whereIn(DB::raw('LOWER(email)'), $correos)->where('bloqueado', true)->count()
            : 0;

        return [
            'error'       => null,
            'filas'       => $plan,
            'nuevos'      => count($deCrear),
            'actualizar'  => count($aGrabar) - count($deCrear),
            'iguales'     => count($validas) - count($aGrabar),
            'omitidas'    => count($plan) - count($validas),
            'avisos'      => array_sum(array_map(fn ($r) => count($r['avisos']), $aGrabar)),
            'activan'     => array_values($activan),
            'desbloquean' => $desbloquean,
            'cargos_nuevos' => $cargosNuevos,
        ];
    }

    /**
     * Graba las filas sin errores, todo o nada. Debe correr con un usuario autenticado (la
     * auditoría de SGRH lo exige).
     *
     * Con $actualizar=false los contratos existentes que cambian se dejan como están.
     *
     * @return array{creados: int, actualizados: int, cargos: int, activados: int}
     */
    public function ejecutar(array $resultado, bool $actualizar = false): array
    {
        $creados = 0;
        $actualizados = 0;
        $empleados = [];
        $idsNuevos = [];

        DB::transaction(function () use ($resultado, $actualizar, &$creados, &$actualizados, &$empleados, &$idsNuevos) {
            // Cada cargo nuevo se crea una sola vez, la primera vez que una fila que se graba lo usa.
            $cargoDe = function (string $clave) use ($resultado, &$idsNuevos) {
                if (!isset($idsNuevos[$clave])) {
                    $c = $resultado['cargos_nuevos'][$clave];
                    $cargo = Cargo::create(['nombre' => $c['nombre'], 'sgrh_area_id' => $c['sgrh_area_id'], 'activo' => true,
                        'observaciones' => 'Creado al importar contratos desde Excel']);
                    $idsNuevos[$clave] = $cargo->id;
                    $this->historial->auditoria("Cargo creado #{$cargo->id} «{$cargo->nombre}» ({$c['area']}) al importar contratos desde Excel");
                }

                return $idsNuevos[$clave];
            };

            foreach ($resultado['filas'] as $r) {
                if ($r['errores'] || $r['accion'] === 'igual' || ($r['accion'] === 'actualizar' && !$actualizar)) {
                    continue;
                }

                if ($r['accion'] === 'crear') {
                    if ($r['cargo_nuevo']) {
                        $r['datos']['cargo_id'] = $cargoDe($r['cargo_nuevo']);
                    }
                    $contrato = Contrato::create($r['datos']);
                    $this->historial->registrarModificacion($contrato, 'Creación', 'Importado desde Excel', $this->historial->snapshot($contrato));
                    $this->historial->auditoria("Contrato creado #{$contrato->id} para colaborador " . AuditoriaController::refColaborador($contrato->empleado_id) . ' (importación desde Excel)');
                    $creados++;
                } else {
                    $datos = $r['cambios_datos'];
                    if (array_key_exists('cargo_id', $datos) && $r['cargo_nuevo']) {
                        $datos['cargo_id'] = $cargoDe($r['cargo_nuevo']);
                    }
                    $contrato = Contrato::findOrFail($r['existente_id']);
                    $contrato->update($datos);
                    $observacion = 'Actualizado desde Excel: ' . implode('; ', array_map(fn ($c) => "{$c['campo']} {$c['antes']} → {$c['despues']}", $r['cambios']));
                    $this->historial->registrarModificacion($contrato, $this->causal($datos), $observacion, $this->historial->snapshot($contrato));
                    $this->historial->auditoria("Contrato actualizado #{$contrato->id} del colaborador " . AuditoriaController::refColaborador($contrato->empleado_id) . ' (importación desde Excel)');
                    $actualizados++;
                }
                $empleados[$contrato->empleado_id] = true;
            }
        });
        $cargos = count($idsNuevos);

        // Fuera de la transacción, igual que el registro manual: el estado del colaborador sale
        // de sus contratos (y sincroniza el bloqueo de su usuario).
        $activados = 0;
        foreach (array_keys($empleados) as $id) {
            $empleado = Empleado::find($id);
            $antes = $empleado->estado;
            $this->historial->sincronizarEstadoColaborador($empleado);
            if ($antes !== 'activo' && $empleado->fresh()->estado === 'activo') {
                $activados++;
            }
        }

        return compact('creados', 'actualizados', 'cargos', 'activados');
    }

    /**
     * Qué cambia entre el contrato guardado y la fila. Las celdas vacías de fecha de terminación y
     * documento no borran lo que ya hay; la fecha de suscripción nunca se toca.
     *
     * @return array{0: list<array{campo: string, antes: string, despues: string}>, 1: array}
     */
    private function diferencias(Contrato $c, array $datos, ?Cargo $cargo, ?string $cargoNuevo, TipoContrato $tipo): array
    {
        $f = fn ($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';
        $pesos = fn ($v) => $v === null ? '—' : '$ ' . number_format((float) $v, 0, ',', '.');
        $cambios = [];
        $nuevos = [];
        $anotar = function (string $campo, string $etiqueta, $antes, $despues, string $textoAntes, string $textoDespues) use (&$cambios, &$nuevos, $datos) {
            if ((string) $antes !== (string) $despues) {
                $cambios[] = ['campo' => $etiqueta, 'antes' => $textoAntes, 'despues' => $textoDespues];
                $nuevos[$campo] = $datos[$campo];
            }
        };

        $anotar('tipo_contrato_id', 'tipo', $c->tipo_contrato_id, $datos['tipo_contrato_id'], $c->tipoContrato->nombre ?? '—', $tipo->nombre);
        if ($cargoNuevo !== null) {
            $cambios[] = ['campo' => 'cargo', 'antes' => $c->cargo->nombre ?? '—', 'despues' => "{$cargoNuevo} (nuevo)"];
            $nuevos['cargo_id'] = null; // se asigna al crear el cargo
        } else {
            $anotar('cargo_id', 'cargo', $c->cargo_id, $datos['cargo_id'], $c->cargo->nombre ?? '—', $cargo->nombre ?? '—');
        }
        $anotar('fecha_inicio', 'inicio', $c->fecha_inicio?->format('Y-m-d'), $datos['fecha_inicio'], $f($c->fecha_inicio), $f($datos['fecha_inicio']));
        $anotar('fecha_vencimiento', 'vencimiento', $c->fecha_vencimiento?->format('Y-m-d'), $datos['fecha_vencimiento'], $f($c->fecha_vencimiento), $f($datos['fecha_vencimiento']));
        $anotar('salario_contrato', 'salario', $c->salario_contrato === null ? null : (int) round((float) $c->salario_contrato), $datos['salario_contrato'], $pesos($c->salario_contrato), $pesos($datos['salario_contrato']));
        $anotar('estado', 'estado', $c->estado, $datos['estado'], $c->estado, $datos['estado']);
        if ($datos['fecha_terminacion_real']) {
            $anotar('fecha_terminacion_real', 'terminación', $c->fecha_terminacion_real?->format('Y-m-d'), $datos['fecha_terminacion_real'], $f($c->fecha_terminacion_real), $f($datos['fecha_terminacion_real']));
        }
        if ($datos['documento_url']) {
            $anotar('documento_url', 'documento', $c->documento_url, $datos['documento_url'], $c->documento_url ?: '—', 'nuevo enlace');
        }

        return [$cambios, $nuevos];
    }

    /** Causal del historial según lo que cambió (mismas causales del registro manual). */
    private function causal(array $cambios): string
    {
        $cargo = array_key_exists('cargo_id', $cambios);
        $salario = array_key_exists('salario_contrato', $cambios);

        return match (true) {
            $cargo && $salario => 'Cambio de cargo y salario',
            $cargo             => 'Cambio de cargo',
            $salario           => 'Cambio de salario',
            array_key_exists('fecha_vencimiento', $cambios) => 'Renovación',
            default            => 'Otra',
        };
    }

    /** Plantilla vacía: hoja Contratos (listas desplegables), hoja Listas (catálogos) e Instrucciones. */
    public function plantilla(): string
    {
        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet()->setTitle(self::HOJA);
        $encabezados = self::COLUMNAS;
        $encabezados[1] = 'nombre (referencia, no se importa)';
        $encabezados[4] = 'area (solo si el cargo se repite)';
        $hoja->fromArray($encabezados, null, 'A1');
        $hoja->getStyle('A1:L1')->getFont()->setBold(true);
        $hoja->getStyle('A1:L1')->getFill()->setFillType('solid')->getStartColor()->setRGB('8FD0EC');
        foreach (range('A', 'L') as $col) {
            $hoja->getColumnDimension($col)->setAutoSize(true);
        }
        $hoja->getStyle('A:A')->getNumberFormat()->setFormatCode('0');
        foreach (['F', 'G', 'J', 'K'] as $col) {
            $hoja->getStyle("{$col}:{$col}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        }
        $hoja->getStyle('H:H')->getNumberFormat()->setFormatCode('#,##0');
        $hoja->freezePane('A2');

        // Listas: catálogos vigentes para elegir sin errores de digitación
        $listas = $libro->createSheet()->setTitle('Listas');
        $listas->fromArray([['tipo_contrato', 'cargo', 'area del cargo', 'estado']], null, 'A1');
        $listas->getStyle('A1:D1')->getFont()->setBold(true);
        $tipos = TipoContrato::where('activo', true)->orderBy('nombre')->pluck('nombre')->values();
        $cargos = Cargo::with('area:id,nombre')->where('activo', true)->get()
            ->sortBy(fn ($c) => ($c->area->nombre ?? '') . ' ' . $c->nombre)->values();
        foreach ($tipos as $i => $t) {
            $listas->setCellValue('A' . ($i + 2), $t);
        }
        foreach ($cargos as $i => $c) {
            $listas->setCellValue('B' . ($i + 2), trim(preg_replace('/\s+/u', ' ', $c->nombre)));
            $listas->setCellValue('C' . ($i + 2), $c->area->nombre ?? '');
        }
        foreach (self::ESTADOS as $i => $e) {
            $listas->setCellValue('D' . ($i + 2), $e);
        }
        foreach (['A', 'B', 'C', 'D'] as $col) {
            $listas->getColumnDimension($col)->setAutoSize(true);
        }

        $desplegable = function (string $rango, string $origen) use ($hoja) {
            $v = new DataValidation();
            $v->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
                ->setShowErrorMessage(false)->setFormula1($origen);
            $hoja->setDataValidation($rango, $v);
        };
        $desplegable('C2:C1000', 'Listas!$A$2:$A$' . ($tipos->count() + 1));
        $desplegable('D2:D1000', 'Listas!$B$2:$B$' . ($cargos->count() + 1));
        $desplegable('I2:I1000', 'Listas!$D$2:$D$' . (count(self::ESTADOS) + 1));

        $inst = $libro->createSheet()->setTitle('Instrucciones');
        $lineas = [
            'PLANTILLA: CONTRATOS (sgrh_contratos)',
            'Una fila por contrato. Crea los contratos nuevos; si el contrato ya existe (mismo tipo y fecha de inicio, o el contrato activo del colaborador), la vista previa muestra qué cambia y pregunta si se actualiza.',
            'cod_ter: cédula del colaborador; debe existir ya en SGRH (Colaboradores → Importar colaboradores).',
            'nombre: solo de referencia para quien llena la plantilla; no se importa.',
            'tipo_contrato y cargo: elígelos de la lista desplegable (hoja Listas). Mayúsculas y tildes no importan.',
            'area: solo hace falta si el cargo existe en varias áreas (ej. Supernumerario).',
            'fecha_inicio / fecha_vencimiento: obligatorias salvo en contrato Indefinido. Formato dd/mm/aaaa.',
            'salario: valor mensual en pesos, sin decimales.',
            'estado: Activo (por defecto si se deja vacío), Vencido, Liquidado o Renovado. Un colaborador solo puede tener un contrato Activo.',
            'Un contrato Activo cuyo vencimiento ya pasó se registra como Vencido.',
            'fecha_terminacion_real: para contratos Liquidados (si falta se usa el vencimiento).',
            'fecha_creacion_contrato: fecha en que se firmó; si se deja vacía se usa la de inicio.',
            'documento_url: enlace al contrato en el gestor documental (opcional).',
            'Al importar un contrato Activo, el colaborador pasa a estado activo (y su usuario queda habilitado).',
        ];
        foreach ($lineas as $i => $linea) {
            $inst->setCellValue('A' . ($i + 1), $linea);
        }
        $inst->getStyle('A1')->getFont()->setBold(true);
        $inst->getColumnDimension('A')->setWidth(120);
        $libro->setActiveSheetIndex(0);

        $ruta = tempnam(sys_get_temp_dir(), 'plantilla_contratos_') . '.xlsx';
        (new Xlsx($libro))->save($ruta);

        return $ruta;
    }

    /** Palabra clave del nombre del cargo → área (en orden: la primera que aparezca gana). */
    private const AREA_POR_PALABRA = [
        'GESTION DOCUMENTAL'  => 'ARCHIVO',
        'SERVICIOS GENERALES' => 'AUXILIAR DE SERVICIOS GENERALES',
        'GESTION HUMANA'      => 'RRHH',
        'BENEFICIO'           => 'CREDITO HIPOTECARIO - EPS Y RETIROS',
        'SEGURO'              => 'SEGUROS',
        'EXEQUIAL'            => 'EXEQUIALES',
        'CARTERA'             => 'CARTERA',
        'RECAUDO'             => 'TESORERIA',
        'TESORERIA'           => 'TESORERIA',
        'CONTAB'              => 'CONTABILIDAD',
        'CREDITO'             => 'CREDITOS',
        'SISTEMAS'            => 'SISTEMAS',
        'SOPORTE'             => 'SISTEMAS',
        'RECEPCION'           => 'RECEPCION',
        'SUPERNUMERARIO'      => 'SUPERNUMERARIO',
        'COMERCIAL'           => 'LIBRERIA',
        'SEDE'                => 'LIBRERIA',
        'ADMINISTRATIV'       => 'GERENCIA',
        'ADMNISTRATIV'        => 'GERENCIA', // error de tipeo frecuente en los archivos
    ];

    private function areaDeducida(string $cargo, Collection $areas): ?object
    {
        $c = $this->clave($cargo);
        foreach (self::AREA_POR_PALABRA as $palabra => $nombreArea) {
            if (str_contains($c, $palabra)) {
                return $areas->first(fn ($a) => $this->clave($a->nombre) === $nombreArea);
            }
        }

        return null;
    }

    /** Clave para comparar cargos: sin tildes, puntuación, «de/del/la…» ni plurales. */
    private function claveCargo(string $s, bool $sinNumero = false): string
    {
        $palabras = preg_split('/\s+/', trim(preg_replace('/[^A-Z0-9 ]+/', ' ', $this->clave($s))));
        $palabras = array_values(array_filter($palabras, fn ($p) => $p !== '' && !in_array($p, ['DE', 'DEL', 'LA', 'LAS', 'EL', 'LOS'], true)));
        $palabras = array_map(fn ($p) => $p === 'AUX' ? 'AUXILIAR' : $p, $palabras);
        // «Asistente de Cartera 2», «Asistente Recaudo 01» → sin el número final
        while ($sinNumero && count($palabras) > 1 && ctype_digit(end($palabras))) {
            array_pop($palabras);
        }

        return implode(' ', array_map(fn ($p) => strlen($p) >= 4 && str_ends_with($p, 'S') ? substr($p, 0, -1) : $p, $palabras));
    }

    /** «ASISTENTE DE CARTERA» → «Asistente de Cartera». */
    private function nombreCargo(string $s): string
    {
        $t = mb_convert_case(mb_strtolower(trim(preg_replace('/\s+/u', ' ', $s))), MB_CASE_TITLE, 'UTF-8');

        return preg_replace_callback('/(?<=\s)(De|Del|La|Las|El|Los|Y|E|O)(?=\s)/u', fn ($m) => mb_strtolower($m[1]), $t);
    }

    private function clave(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', mb_strtoupper(Str::ascii($s))));
    }

    private function buscar(Collection $lista, string $texto): ?object
    {
        $c = $this->clave($texto);

        return $c === '' ? null : $lista->first(fn ($x) => $this->clave($x->nombre) === $c);
    }

    /** Número de serie de Excel o texto dd/mm/aaaa, dd-mm-aaaa, aaaa-mm-dd. */
    private function fecha($valor, string $campo, array &$r): ?Carbon
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }
        if (is_numeric($valor)) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $valor))->startOfDay();
        }
        $texto = trim((string) $valor);
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd/m/y', 'Y/m/d'] as $formato) {
            $d = \DateTime::createFromFormat('!' . $formato, $texto);
            if ($d && $d->format($formato) === $texto) {
                return Carbon::instance($d);
            }
        }
        $r['errores'][] = "{$campo} «{$texto}» no es una fecha válida (usa dd/mm/aaaa)";

        return null;
    }

    private function salario($valor): ?float
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }
        if (is_int($valor) || is_float($valor)) {
            return $valor >= 0 ? round((float) $valor) : null;
        }
        $digitos = preg_replace('/\D/', '', (string) $valor);

        return $digitos === '' ? null : (float) $digitos;
    }
}
