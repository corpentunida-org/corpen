<?php

namespace App\Services\Sgrh;

use App\Models\Sgrh\Arl;
use App\Models\Sgrh\Empleado;
use App\Models\Sgrh\Eps;
use App\Models\Sgrh\FondoPension;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * SGRH · carga de colaboradores (sgrh_empleados) desde la plantilla de Excel (hoja
 * «Colaboradores», encabezados en la fila 1). Lo usan la pantalla «Importar colaboradores» y el
 * comando sgrh:importar-colaboradores, con las mismas reglas:
 *
 * - cod_ter (cédula) debe existir en MaeTerceros; si no, la fila se omite y se avisa.
 * - Colaborador nuevo: se crea con estado «inactivo» (pasa a activo al registrarle contrato).
 * - Colaborador existente: la plantilla manda en los campos que trae (vacío = se borra el dato);
 *   NO se tocan estado, fecha_retiro ni foto_perfil (el estado sincroniza el bloqueo de login).
 * - EPS / ARL / fondos se guardan con el nombre del catálogo del formulario (SANITAS → «EPS
 *   Sanitas»); lo que no esté en el catálogo se guarda tal cual y se avisa.
 * - «0» o valores sin «@» en correos se toman como vacíos; con varios correos en la celda se
 *   toma el corporativo. Un teléfono de emergencia con dos números pegados guarda el primero y
 *   anota el segundo en observaciones.
 */
class ImportadorColaboradores
{
    public const HOJA = 'Colaboradores';

    public const COLUMNAS = [
        'cod_ter', 'nombre', 'telefono_corporativo', 'celular_corporativo', 'ext_corporativo',
        'correo_corporativo', 'gmail_corporativo', 'eps', 'arl', 'fondo_pension', 'fondo_pension_2',
        'tipo_sangre', 'contacto_emergencia_nombre', 'contacto_emergencia_telefono', 'observaciones',
    ];

    private const CAMPOS = [
        'telefono_corporativo', 'celular_corporativo', 'ext_corporativo', 'correo_corporativo', 'gmail_corporativo',
        'eps', 'arl', 'fondo_pension', 'fondo_pension_2', 'tipo_sangre',
        'contacto_emergencia_nombre', 'contacto_emergencia_telefono', 'observaciones',
    ];

    private const TIPOS_SANGRE = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];

    /** @var list<string> */
    private array $avisos = [];

    /**
     * Lee el archivo y arma el plan sin grabar nada.
     *
     * @return array{error: ?string, filas: list<array>, nuevos: int, actualizados: int, iguales: int, avisos: list<string>}
     */
    public function analizar(string $ruta): array
    {
        $this->avisos = [];
        $vacio = fn (string $error) => ['error' => $error, 'filas' => [], 'nuevos' => 0, 'actualizados' => 0, 'iguales' => 0, 'avisos' => []];

        try {
            $libro = IOFactory::load($ruta);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('SGRH importar colaboradores: no se pudo leer el Excel', ['ruta' => $ruta, 'error' => $e->getMessage()]);
            return $vacio('No se pudo leer el archivo. Verifica que sea un Excel (.xlsx) válido.');
        }

        $hoja = $libro->getSheetByName(self::HOJA);
        if (!$hoja) {
            return $vacio('El archivo no tiene la hoja «' . self::HOJA . '». Usa la plantilla descargada desde esta pantalla.');
        }

        $filas = $hoja->toArray(null, true, false, false);
        $encabezados = array_map(fn ($h) => Str::snake(trim((string) $h)), array_shift($filas) ?? []);
        if (($encabezados[0] ?? null) !== 'cod_ter') {
            return $vacio('La primera columna de la hoja debe ser «cod_ter» (cédula).');
        }
        $encabezados[1] = $encabezados[1] ?: 'nombre';

        $catalogos = [
            'eps'           => Eps::where('activo', true)->pluck('nombre'),
            'arl'           => Arl::where('activo', true)->pluck('nombre'),
            'fondo_pension' => FondoPension::where('activo', true)->pluck('nombre'),
        ];
        $catalogos['fondo_pension_2'] = $catalogos['fondo_pension'];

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
            if (isset($vistos[$codTer])) {
                $this->aviso($numFila, $nombre, "cédula repetida (ya viene en la fila {$vistos[$codTer]}): se omite");
                continue;
            }
            $vistos[$codTer] = $numFila;

            if (!DB::table('MaeTerceros')->where('cod_ter', $codTer)->exists()) {
                $this->aviso($numFila, $nombre, 'la cédula no existe en Maestra de Terceros: se omite (cárgala primero allí)');
                continue;
            }

            $datos = $this->limpiar($f, $catalogos, $numFila, $nombre);
            $existente = Empleado::where('cod_ter', $codTer)->first();

            // Un correo corporativo enlaza la cuenta de usuario: no puede quedar en dos colaboradores.
            if ($datos['correo_corporativo']) {
                $otro = Empleado::where('correo_corporativo', $datos['correo_corporativo'])->where('cod_ter', '!=', $codTer)->value('cod_ter');
                if ($otro) {
                    $this->aviso($numFila, $nombre, "el correo {$datos['correo_corporativo']} ya es de otro colaborador (cédula {$otro}): no se asigna");
                    $datos['correo_corporativo'] = $existente?->correo_corporativo;
                }
            }

            $cambios = [];
            foreach ($datos as $campo => $valor) {
                $antes = $existente?->$campo;
                if (!$existente || (string) $antes !== (string) $valor) {
                    $cambios[$campo] = ['antes' => $antes, 'despues' => $valor];
                }
            }

            $plan[] = [
                'fila'      => $numFila,
                'cod_ter'   => $codTer,
                'nombre'    => $nombre,
                'accion'    => !$existente ? 'nuevo' : ($cambios ? 'actualizar' : 'igual'),
                'datos'     => $datos,
                'cambios'   => $existente ? $cambios : [],
            ];
        }

        $contar = fn (string $accion) => count(array_filter($plan, fn ($p) => $p['accion'] === $accion));

        return [
            'error'        => null,
            'filas'        => $plan,
            'nuevos'       => $contar('nuevo'),
            'actualizados' => $contar('actualizar'),
            'iguales'      => $contar('igual'),
            'avisos'       => $this->avisos,
        ];
    }

    /**
     * Graba el plan de analizar(), todo o nada.
     *
     * @return array{creados: int, actualizados: int}
     */
    public function ejecutar(array $resultado): array
    {
        $creados = 0;
        $actualizados = 0;

        DB::transaction(function () use ($resultado, &$creados, &$actualizados) {
            foreach ($resultado['filas'] as $p) {
                if ($p['accion'] === 'nuevo') {
                    Empleado::create(['cod_ter' => $p['cod_ter'], 'estado' => 'inactivo'] + $p['datos']);
                    $creados++;
                } elseif ($p['accion'] === 'actualizar') {
                    // Sin estado: así no se dispara el bloqueo/desbloqueo del usuario.
                    Empleado::where('cod_ter', $p['cod_ter'])->firstOrFail()
                        ->update(array_map(fn ($c) => $c['despues'], $p['cambios']));
                    $actualizados++;
                }
            }
        });

        return compact('creados', 'actualizados');
    }

    /** Plantilla vacía (hoja Colaboradores con encabezados + hoja Instrucciones). */
    public function plantilla(): string
    {
        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet()->setTitle(self::HOJA);
        $encabezados = self::COLUMNAS;
        $encabezados[1] = 'nombre (referencia, no se importa)';
        $hoja->fromArray($encabezados, null, 'A1');
        $hoja->getStyle('A1:O1')->getFont()->setBold(true);
        $hoja->getStyle('A1:O1')->getFill()->setFillType('solid')->getStartColor()->setRGB('8FD0EC');
        foreach (range('A', 'O') as $col) {
            $hoja->getColumnDimension($col)->setAutoSize(true);
        }
        $hoja->getStyle('A:A')->getNumberFormat()->setFormatCode('0');
        $hoja->freezePane('A2');

        $inst = $libro->createSheet()->setTitle('Instrucciones');
        $lineas = [
            'PLANTILLA: COLABORADORES (sgrh_empleados)',
            'Una fila por colaborador. cod_ter = cédula, debe existir YA en Maestra de Terceros.',
            'cod_ter: cédula del colaborador (obligatorio, sin puntos ni espacios).',
            'nombre: solo de referencia para quien llena la plantilla; no se importa.',
            'telefono_corporativo / celular_corporativo / ext_corporativo: datos de contacto de la oficina.',
            'correo_corporativo: correo institucional (@corpentunida.org.co).',
            'gmail_corporativo: cuenta de Gmail corporativa, si aplica.',
            'eps / arl / fondo_pension / fondo_pension_2: nombre de la entidad (ej. SURA, COLPENSIONES, PROTECCION).',
            'tipo_sangre: O+, O-, A+, A-, B+, B-, AB+ o AB-.',
            'contacto_emergencia_nombre / contacto_emergencia_telefono: a quién llamar en caso de emergencia.',
            'observaciones: texto libre, opcional.',
            'Si el colaborador ya existe, la plantilla REEMPLAZA sus datos (una celda vacía borra el dato).',
            'NO se incluyen estado ni fecha_retiro: el colaborador nuevo queda «inactivo» hasta registrarle contrato.',
        ];
        foreach ($lineas as $i => $linea) {
            $inst->setCellValue('A' . ($i + 1), $linea);
        }
        $inst->getStyle('A1')->getFont()->setBold(true);
        $inst->getColumnDimension('A')->setWidth(110);
        $libro->setActiveSheetIndex(0);

        $ruta = tempnam(sys_get_temp_dir(), 'plantilla_colab_') . '.xlsx';
        (new Xlsx($libro))->save($ruta);

        return $ruta;
    }

    /** @param array<string,Collection> $catalogos */
    private function limpiar(array $f, array $catalogos, int $numFila, string $nombre): array
    {
        $texto = fn ($v) => ($t = trim(preg_replace('/\s+/u', ' ', (string) $v))) === '' || $t === '0' ? null : $t;
        $correo = function ($v, $campo) use ($texto, $numFila, $nombre) {
            $t = $texto($v);
            if ($t === null) {
                return null;
            }
            $t = mb_strtolower($t);
            $validos = array_values(array_filter(preg_split('/[\s\/;,]+/', $t), fn ($c) => filter_var($c, FILTER_VALIDATE_EMAIL)));
            if (!$validos) {
                $this->aviso($numFila, $nombre, "{$campo} «{$t}» no es un correo válido: queda vacío");
                return null;
            }
            if (count($validos) > 1) {
                $elegido = collect($validos)->first(fn ($c) => str_ends_with($c, '@corpentunida.org.co')) ?? $validos[0];
                $this->aviso($numFila, $nombre, "{$campo} trae varios correos: se guarda {$elegido} y se descartan los demás");
                return $elegido;
            }
            return $validos[0];
        };

        $datos = [];
        foreach (self::CAMPOS as $campo) {
            $datos[$campo] = $texto($f[$campo] ?? null);
        }

        $datos['correo_corporativo'] = $correo($f['correo_corporativo'] ?? null, 'correo_corporativo');
        $datos['gmail_corporativo'] = $correo($f['gmail_corporativo'] ?? null, 'gmail_corporativo');
        $datos['celular_corporativo'] = $datos['celular_corporativo'] ? (preg_replace('/\D/', '', $datos['celular_corporativo']) ?: null) : null;

        foreach ($catalogos as $campo => $lista) {
            if ($datos[$campo] !== null) {
                $enCatalogo = $this->enCatalogo($datos[$campo], $lista);
                if ($enCatalogo === null) {
                    $this->aviso($numFila, $nombre, "{$campo} «{$datos[$campo]}» no está en el catálogo: se guarda tal cual (aparecerá como «Otra»)");
                }
                $datos[$campo] = $enCatalogo ?? $datos[$campo];
            }
        }

        if ($datos['tipo_sangre'] !== null) {
            $ts = strtoupper(str_replace(' ', '', $datos['tipo_sangre']));
            if (!in_array($ts, self::TIPOS_SANGRE, true)) {
                $this->aviso($numFila, $nombre, "tipo_sangre «{$datos['tipo_sangre']}» no es válido: queda vacío");
                $ts = null;
            }
            $datos['tipo_sangre'] = $ts;
        }

        // Teléfono de emergencia: solo dígitos; dos números pegados → el segundo va a observaciones.
        if ($datos['contacto_emergencia_telefono'] !== null) {
            $tel = preg_replace('/\D/', '', $datos['contacto_emergencia_telefono']);
            if (strlen($tel) === 20) {
                [$uno, $dos] = str_split($tel, 10);
                $tel = $uno;
                $nota = "Otro teléfono de emergencia: {$dos}";
                $datos['observaciones'] = $datos['observaciones'] ? $datos['observaciones'] . ' · ' . $nota : $nota;
                $this->aviso($numFila, $nombre, "teléfono de emergencia con dos números: se guarda {$uno} y {$dos} va a observaciones");
            } elseif (strlen($tel) > 20) {
                $this->aviso($numFila, $nombre, "teléfono de emergencia demasiado largo ({$tel}): queda vacío");
                $tel = '';
            }
            $datos['contacto_emergencia_telefono'] = $tel ?: null;
        }

        if ($datos['ext_corporativo'] !== null && mb_strlen($datos['ext_corporativo']) > 20) {
            $this->aviso($numFila, $nombre, "extensión demasiado larga «{$datos['ext_corporativo']}»: queda vacía");
            $datos['ext_corporativo'] = null;
        }
        return $datos;
    }

    /** Busca el nombre del catálogo que corresponde (SANITAS → «EPS Sanitas», PROTECCION → «Protección»). */
    private function enCatalogo(string $valor, Collection $lista): ?string
    {
        $clave = fn (string $s) => trim(preg_replace(
            ['/\(.*?\)/u', '/\b(EPS|ARL|SEGUROS|COMPANIA DE|DE SEGUROS)\b/u', '/\s+/u'],
            ['', '', ' '],
            mb_strtoupper(Str::ascii($s))
        ));
        $buscado = $clave($valor);

        return $lista->first(fn ($n) => $clave($n) === $buscado)
            ?? $lista->first(fn ($n) => $buscado !== '' && str_contains($clave($n), $buscado));
    }

    private function aviso(int $fila, string $nombre, string $texto): void
    {
        $this->avisos[] = "Fila {$fila} · " . ($nombre ?: 'sin nombre') . ": {$texto}";
    }
}
