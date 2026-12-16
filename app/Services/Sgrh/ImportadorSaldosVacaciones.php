<?php

namespace App\Services\Sgrh;

use App\Models\Sgrh\Empleado;
use App\Models\Sgrh\VacacionPolitica;
use App\Models\Sgrh\VacacionSaldoAjuste;
use App\Models\Sgrh\VacacionSolicitud;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * SGRH · Saldos de vacaciones → saldo inicial desde Excel.
 *
 * El saldo se calcula en vivo: días causados por antigüedad − días aprobados en la aplicación +
 * ajustes (VacacionSaldoCalculador). Las vacaciones tomadas ANTES de usar la aplicación no
 * están en ningún lado, así que el saldo sale inflado. Este importador fija, por persona, los
 * días que tenía pendientes a una FECHA DE CORTE según los registros de RRHH, creando un ajuste:
 *
 *     ajuste = días al corte − días causados al corte − ajustes que ya tenga
 *
 * Desde ahí el sistema sigue sumando lo que se cause después del corte y restando lo que se
 * apruebe en la aplicación (incluidas las colectivas ya registradas). Por eso el valor del
 * Excel NO debe descontar lo que ya está en la aplicación. Volver a importar es seguro: si el
 * valor no cambió, no crea nada (el ajuste ya existente se tiene en cuenta).
 */
class ImportadorSaldosVacaciones
{
    public const HOJA = 'Saldos';

    public const COLUMNAS = ['cod_ter', 'nombre', 'cargo', 'fecha_ingreso', 'dias_al_corte', 'observacion'];

    /** Diferencia mínima para crear un ajuste (evita ajustes de 0,001 por redondeo). */
    private const TOLERANCIA = 0.005;

    /** @var list<string> */
    private array $avisos = [];

    public function __construct(private VacacionSaldoCalculador $calculador)
    {
    }

    /**
     * @return array{error: ?string, corte: string, filas: list<array>, ajustes: int, iguales: int, avisos: list<string>}
     */
    public function analizar(string $ruta, Carbon $corte): array
    {
        $this->avisos = [];
        $vacio = fn (string $error) => ['error' => $error, 'corte' => $corte->toDateString(), 'filas' => [], 'ajustes' => 0, 'iguales' => 0, 'avisos' => []];

        $politica = VacacionPolitica::vigente();
        if (!$politica) {
            return $vacio('No hay una política de vacaciones vigente. Créala en Políticas de vacaciones antes de importar saldos.');
        }

        try {
            $libro = IOFactory::load($ruta);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('SGRH importar saldos: no se pudo leer el Excel', ['error' => $e->getMessage()]);
            return $vacio('No se pudo leer el archivo. Verifica que sea un Excel (.xlsx) válido.');
        }
        $hoja = $libro->getSheetByName(self::HOJA);
        if (!$hoja) {
            return $vacio('El archivo no tiene la hoja «' . self::HOJA . '». Usa la plantilla descargada desde esta pantalla.');
        }

        $filas = $hoja->toArray(null, true, false, false);
        $encabezados = array_map(fn ($h) => Str::snake(trim(preg_replace('/\(.*?\)/', '', (string) $h))), array_shift($filas) ?? []);
        foreach (['cod_ter', 'dias_al_corte'] as $obligatoria) {
            if (!in_array($obligatoria, $encabezados, true)) {
                return $vacio("Falta la columna «{$obligatoria}». Usa la plantilla descargada desde esta pantalla.");
            }
        }

        $plan = [];
        $vistos = [];
        foreach ($filas as $i => $fila) {
            $numFila = $i + 2;
            $f = array_combine($encabezados, array_pad(array_slice($fila, 0, count($encabezados)), count($encabezados), null));
            $codTer = preg_replace('/\D/', '', (string) ($f['cod_ter'] ?? ''));
            if ($codTer === '') {
                continue;
            }
            $nombre = trim((string) ($f['nombre'] ?? ''));
            $valorTexto = trim(str_replace(',', '.', (string) ($f['dias_al_corte'] ?? '')));
            if ($valorTexto === '') {
                continue;   // sin dato: esa persona no se toca
            }
            if (isset($vistos[$codTer])) {
                $this->aviso($numFila, $nombre, "cédula repetida (ya viene en la fila {$vistos[$codTer]}): se omite");
                continue;
            }
            $vistos[$codTer] = $numFila;

            if (!is_numeric($valorTexto)) {
                $this->aviso($numFila, $nombre, "dias_al_corte «{$valorTexto}» no es un número: se omite");
                continue;
            }
            $valor = round((float) $valorTexto, 2);
            if ($valor < -60 || $valor > 400) {
                $this->aviso($numFila, $nombre, "dias_al_corte {$valor} está fuera de rango (−60 a 400): se omite");
                continue;
            }

            $empleado = Empleado::with('tercero', 'contratoActivo.cargo')->where('cod_ter', $codTer)->first();
            if (!$empleado) {
                $this->aviso($numFila, $nombre, 'no hay un colaborador con esa cédula: se omite');
                continue;
            }
            $nombre = $empleado->nombre_apellidos ?: $nombre;
            if ($empleado->estado !== 'activo') {
                $this->aviso($numFila, $nombre, "el colaborador está {$empleado->estado}: se omite");
                continue;
            }
            $ingreso = $empleado->fecha_ingreso;
            if (!$ingreso) {
                $this->aviso($numFila, $nombre, 'no tiene fecha de ingreso (contrato activo sin fecha de inicio): se omite');
                continue;
            }
            if (Carbon::parse($ingreso)->gt($corte)) {
                $this->aviso($numFila, $nombre, 'ingresó después de la fecha de corte: se omite (su saldo ya arranca en cero)');
                continue;
            }

            $causadosCorte = (float) $this->calculador->diasCausadosAl($empleado, $corte, $politica);
            $ajustesPrevios = $this->calculador->diasAjustados($empleado);
            $saldoHoy = (float) $this->calculador->saldoActual($empleado, $politica);
            $ajuste = round($valor - $causadosCorte - $ajustesPrevios, 2);
            $enApp = (float) VacacionSolicitud::where('empleado_id', $empleado->id)->aprobadas()->sum('dias_habiles');

            if ($valor > 60) {
                $this->aviso($numFila, $nombre, "{$valor} días pendientes al corte es un saldo alto: verifica el dato");
            }
            if (abs($ajuste) > 999) {
                $this->aviso($numFila, $nombre, "el ajuste resultante ({$ajuste}) excede lo que admite el sistema: se omite");
                continue;
            }

            $plan[] = [
                'fila'          => $numFila,
                'empleado_id'   => $empleado->id,
                'cod_ter'       => $codTer,
                'nombre'        => $nombre,
                'cargo'         => $empleado->contratoActivo?->cargo?->nombre,
                'ingreso'       => Carbon::parse($ingreso)->toDateString(),
                'valor'         => $valor,
                'causados_corte' => $causadosCorte,
                'ajustes_previos' => $ajustesPrevios,
                'en_app'        => $enApp,
                'saldo_hoy'     => $saldoHoy,
                'ajuste'        => $ajuste,
                'saldo_queda'   => round($saldoHoy + $ajuste, 2),
                'observacion'   => trim((string) ($f['observacion'] ?? '')) ?: null,
                'accion'        => abs($ajuste) < self::TOLERANCIA ? 'igual' : 'ajustar',
            ];
        }

        return [
            'error'   => null,
            'corte'   => $corte->toDateString(),
            'filas'   => $plan,
            'ajustes' => count(array_filter($plan, fn ($p) => $p['accion'] === 'ajustar')),
            'iguales' => count(array_filter($plan, fn ($p) => $p['accion'] === 'igual')),
            'avisos'  => $this->avisos,
        ];
    }

    /** @return array{ajustes: int} */
    public function ejecutar(array $resultado, int $userId): array
    {
        $corte = Carbon::parse($resultado['corte'])->format('d/m/Y');
        $ajustes = 0;
        DB::transaction(function () use ($resultado, $userId, $corte, &$ajustes) {
            foreach ($resultado['filas'] as $p) {
                if ($p['accion'] !== 'ajustar') {
                    continue;
                }
                $motivo = "SALDO INICIAL AL CORTE {$corte}: " . rtrim(rtrim(number_format($p['valor'], 2, ',', ''), '0'), ',') . ' DÍAS (IMPORTACIÓN)';
                if ($p['observacion']) {
                    $motivo .= ' · ' . $p['observacion'];
                }
                VacacionSaldoAjuste::create([
                    'empleado_id' => $p['empleado_id'],
                    'dias'        => $p['ajuste'],
                    'motivo'      => mb_strtoupper(mb_substr($motivo, 0, 255), 'UTF-8'),
                    'user_id'     => $userId,
                ]);
                $ajustes++;
            }
        });

        return compact('ajustes');
    }

    /** Plantilla con los colaboradores activos (cédula, nombre, cargo, ingreso) para llenar dias_al_corte. */
    public function plantilla(Carbon $corte): string
    {
        $empleados = Empleado::with('tercero', 'contratoActivo.cargo')->where('estado', 'activo')->get()
            ->sortBy(fn (Empleado $e) => mb_strtolower(Str::ascii((string) $e->nombre_apellidos)))->values();

        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet()->setTitle(self::HOJA);
        $hoja->fromArray([
            'cod_ter', 'nombre (referencia)', 'cargo (referencia)', 'fecha_ingreso (referencia)',
            'dias_al_corte', 'observacion (opcional)',
        ], null, 'A1');
        foreach ($empleados as $i => $e) {
            $ingreso = $e->fecha_ingreso ? Carbon::parse($e->fecha_ingreso)->format('Y-m-d') : '';
            $hoja->fromArray([$e->cod_ter, $e->nombre_apellidos, $e->contratoActivo?->cargo?->nombre, $ingreso, null, null], null, 'A' . ($i + 2), true);
        }
        $hoja->getStyle('A1:F1')->getFont()->setBold(true);
        $hoja->getStyle('A1:F1')->getFill()->setFillType('solid')->getStartColor()->setRGB('8FD0EC');
        $hoja->getStyle('E1')->getFill()->getStartColor()->setRGB('FFE08A');
        $hoja->getStyle('A:A')->getNumberFormat()->setFormatCode('0');
        foreach (['A' => 14, 'B' => 40, 'C' => 38, 'D' => 18, 'E' => 16, 'F' => 40] as $col => $ancho) {
            $hoja->getColumnDimension($col)->setWidth($ancho);
        }
        $hoja->freezePane('C2');

        $inst = $libro->createSheet()->setTitle('Instrucciones');
        $lineas = [
            'PLANTILLA: SALDO INICIAL DE VACACIONES',
            'Fecha de corte elegida al descargar: ' . $corte->format('d/m/Y') . ' (en la pantalla de importación se vuelve a elegir; usa la misma).',
            'dias_al_corte: días hábiles de vacaciones que la persona tenía PENDIENTES POR DISFRUTAR a la fecha de corte, según los registros de RRHH/nómina.',
            'NO descuentes lo que ya está registrado en la aplicación (por ejemplo las vacaciones colectivas de diciembre de 2026): el sistema lo resta solo.',
            'Se permiten decimales (7,5) y negativos si la persona debe días por un adelanto.',
            'Deja vacío dias_al_corte para no tocar a esa persona.',
            'Después del corte el sistema sigue sumando los días que se causen y restando las vacaciones aprobadas en la aplicación.',
            'Puedes volver a importar para corregir: solo se crea la diferencia.',
        ];
        foreach ($lineas as $i => $linea) {
            $inst->setCellValue('A' . ($i + 1), $linea);
        }
        $inst->getStyle('A1')->getFont()->setBold(true);
        $inst->getColumnDimension('A')->setWidth(130);
        $libro->setActiveSheetIndex(0);

        $ruta = tempnam(sys_get_temp_dir(), 'plantilla_saldos_') . '.xlsx';
        (new Xlsx($libro))->save($ruta);

        return $ruta;
    }

    private function aviso(int $fila, string $nombre, string $texto): void
    {
        $this->avisos[] = "Fila {$fila} · " . ($nombre ?: 'sin nombre') . ": {$texto}";
    }
}
