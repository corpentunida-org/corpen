<?php

namespace App\Services\Sgrh;

use App\Models\Sgrh\Cargo;
use App\Models\Sgrh\Contrato;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * SGRH · Cargos → Jefes inmediatos desde Excel. La cadena de aprobación de vacaciones (y de
 * permisos) sale de sgrh_cargos.jefe_inmediato_id / director_id (ver VacacionAprobadorResolver);
 * con el catálogo vacío todo cae a la bandeja de RRHH. La plantilla se descarga YA LLENA con los
 * cargos activos y sus jefes actuales, así RRHH solo completa o corrige.
 *
 * - Una fila por cargo (columna id_cargo; si viene vacía se busca por nombre).
 * - jefe_inmediato / director: nombre del cargo (o su id). Vacío = el cargo queda sin jefe.
 * - Cargos que no vienen en el archivo no se tocan.
 * - Se rechaza (y se avisa) un jefe que sea el mismo cargo, uno inexistente o ambiguo, y
 *   cualquier cambio que forme un ciclo (A jefe de B y B jefe de A).
 */
class ImportadorJefesCargos
{
    public const HOJA = 'Jefes';

    public const COLUMNAS = ['id_cargo', 'cargo', 'area', 'ocupantes', 'jefe_inmediato', 'director'];

    /** @var list<string> */
    private array $avisos = [];

    /**
     * @return array{error: ?string, filas: list<array>, cambios: int, iguales: int, avisos: list<string>}
     */
    public function analizar(string $ruta): array
    {
        $this->avisos = [];
        $vacio = fn (string $error) => ['error' => $error, 'filas' => [], 'cambios' => 0, 'iguales' => 0, 'avisos' => []];

        try {
            $libro = IOFactory::load($ruta);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('SGRH importar jefes: no se pudo leer el Excel', ['error' => $e->getMessage()]);
            return $vacio('No se pudo leer el archivo. Verifica que sea un Excel (.xlsx) válido.');
        }
        $hoja = $libro->getSheetByName(self::HOJA);
        if (!$hoja) {
            return $vacio('El archivo no tiene la hoja «' . self::HOJA . '». Usa la plantilla descargada desde esta pantalla.');
        }

        $filas = $hoja->toArray(null, true, false, false);
        $encabezados = array_map(fn ($h) => Str::snake(trim(preg_replace('/\(.*?\)/', '', (string) $h))), array_shift($filas) ?? []);
        foreach (['id_cargo', 'cargo', 'jefe_inmediato'] as $obligatoria) {
            if (!in_array($obligatoria, $encabezados, true)) {
                return $vacio("Falta la columna «{$obligatoria}». Usa la plantilla descargada desde esta pantalla.");
            }
        }

        $cargos = Cargo::with('area')->get()->keyBy('id');
        $activos = $cargos->where('activo', true);
        $porNombre = $activos->groupBy(fn (Cargo $c) => $this->clave($c->nombre));

        // Estado final del organigrama (lo que hay + lo del archivo), para detectar ciclos.
        $jefeFinal = $cargos->mapWithKeys(fn (Cargo $c) => [$c->id => $c->jefe_inmediato_id])->all();
        $plan = [];
        $vistos = [];

        foreach ($filas as $i => $fila) {
            $numFila = $i + 2;
            $f = array_combine($encabezados, array_pad(array_slice($fila, 0, count($encabezados)), count($encabezados), null));
            $nombreFila = trim((string) ($f['cargo'] ?? ''));
            $idTexto = trim((string) ($f['id_cargo'] ?? ''));
            if ($idTexto === '' && $nombreFila === '') {
                continue;
            }

            $cargo = $idTexto !== '' ? $cargos->get((int) $idTexto) : $this->buscar($nombreFila, $porNombre, $numFila, 'cargo');
            if (!$cargo) {
                if ($idTexto !== '') {
                    $this->aviso($numFila, $nombreFila, "no existe un cargo con id {$idTexto}: se omite");
                }
                continue;
            }
            if (isset($vistos[$cargo->id])) {
                $this->aviso($numFila, $cargo->nombre, "el cargo ya viene en la fila {$vistos[$cargo->id]}: se omite");
                continue;
            }
            $vistos[$cargo->id] = $numFila;

            $nuevo = ['jefe_inmediato_id' => $cargo->jefe_inmediato_id, 'director_id' => $cargo->director_id];
            foreach (['jefe_inmediato' => 'jefe_inmediato_id', 'director' => 'director_id'] as $col => $campo) {
                if (!array_key_exists($col, $f)) {
                    continue;   // columna ausente (p. ej. sin «director»): no se toca
                }
                $texto = trim((string) $f[$col]);
                if ($texto === '') {
                    $nuevo[$campo] = null;
                    continue;
                }
                $ref = ctype_digit($texto) ? $activos->get((int) $texto) : $this->buscar($texto, $porNombre, $numFila, $col, $cargo->nombre);
                if (!$ref) {
                    if (ctype_digit($texto)) {
                        $this->aviso($numFila, $cargo->nombre, "{$col}: no hay un cargo activo con id {$texto}; se deja como estaba");
                    }
                    continue;
                }
                if ($ref->id === $cargo->id) {
                    $this->aviso($numFila, $cargo->nombre, "{$col}: un cargo no puede ser su propio jefe; se deja como estaba");
                    continue;
                }
                $nuevo[$campo] = $ref->id;
            }

            $jefeFinal[$cargo->id] = $nuevo['jefe_inmediato_id'];
            $plan[] = ['fila' => $numFila, 'cargo' => $cargo, 'nuevo' => $nuevo];
        }

        // Ciclos: se revierte el cambio de jefe de las filas que cierran un ciclo.
        foreach ($plan as &$p) {
            $id = $p['cargo']->id;
            if ($this->formaCiclo($id, $jefeFinal)) {
                $this->aviso($p['fila'], $p['cargo']->nombre, 'el jefe indicado forma un ciclo (el jefe termina reportando a este cargo): se deja el jefe que tenía');
                $p['nuevo']['jefe_inmediato_id'] = $p['cargo']->jefe_inmediato_id;
                $jefeFinal[$id] = $p['cargo']->jefe_inmediato_id;
            }
        }
        unset($p);

        $ocupantes = $this->ocupantesPorCargo();
        $resultado = [];
        foreach ($plan as $p) {
            $c = $p['cargo'];
            $cambia = (int) $c->jefe_inmediato_id !== (int) $p['nuevo']['jefe_inmediato_id']
                || (int) $c->director_id !== (int) $p['nuevo']['director_id'];

            $jefeId = $p['nuevo']['jefe_inmediato_id'];
            if ($jefeId && empty($ocupantes[$jefeId]) && ($ocupantes[$c->id] ?? []) !== []) {
                $this->aviso($p['fila'], $c->nombre, 'el cargo jefe «' . $cargos[$jefeId]->nombre . '» no tiene ocupante con contrato activo: sus solicitudes irán a RRHH hasta que lo tenga');
            }
            if ($jefeId && count($ocupantes[$jefeId] ?? []) > 1) {
                $this->aviso($p['fila'], $c->nombre, 'el cargo jefe «' . $cargos[$jefeId]->nombre . '» tiene ' . count($ocupantes[$jefeId]) . ' ocupantes: aprobará el primero que encuentre el sistema (' . $ocupantes[$jefeId][0] . ')');
            }

            $resultado[] = [
                'fila'        => $p['fila'],
                'cargo_id'    => $c->id,
                'cargo'       => $c->nombre,
                'area'        => $c->area?->nombre,
                'ocupantes'   => $ocupantes[$c->id] ?? [],
                'accion'      => $cambia ? 'actualizar' : 'igual',
                'jefe_antes'  => $c->jefe_inmediato_id ? $cargos[$c->jefe_inmediato_id]?->nombre : null,
                'jefe_despues' => $jefeId ? $cargos[$jefeId]->nombre : null,
                'dir_antes'   => $c->director_id ? $cargos[$c->director_id]?->nombre : null,
                'dir_despues' => $p['nuevo']['director_id'] ? $cargos[$p['nuevo']['director_id']]->nombre : null,
                'nuevo'       => $p['nuevo'],
            ];
        }

        $enUsoSinJefe = collect($ocupantes)->keys()->filter(fn ($id) => !($jefeFinal[$id] ?? null) && isset($cargos[$id]))
            ->map(fn ($id) => $cargos[$id]->nombre)->sort()->values();

        return [
            'error'          => null,
            'filas'          => $resultado,
            'cambios'        => count(array_filter($resultado, fn ($r) => $r['accion'] === 'actualizar')),
            'iguales'        => count(array_filter($resultado, fn ($r) => $r['accion'] === 'igual')),
            'avisos'         => $this->avisos,
            'sin_jefe'       => $enUsoSinJefe->all(),
        ];
    }

    /** @return array{actualizados: int} */
    public function ejecutar(array $resultado): array
    {
        $actualizados = 0;
        DB::transaction(function () use ($resultado, &$actualizados) {
            foreach ($resultado['filas'] as $r) {
                if ($r['accion'] !== 'actualizar') {
                    continue;
                }
                Cargo::whereKey($r['cargo_id'])->update($r['nuevo']);
                $actualizados++;
            }
        });

        return compact('actualizados');
    }

    /** Plantilla con los cargos activos y sus jefes actuales + hoja de referencia con ocupantes. */
    public function plantilla(): string
    {
        $cargos = Cargo::with('area', 'jefeInmediato', 'director')->where('activo', true)->get();
        $ocupantes = $this->ocupantesPorCargo();
        // Primero los cargos con personas (los que importan para aprobar), luego por área y nombre.
        $cargos = $cargos->sortBy([
            fn ($a, $b) => (empty($ocupantes[$a->id]) <=> empty($ocupantes[$b->id])),
            fn ($a, $b) => strcmp((string) $a->area?->nombre, (string) $b->area?->nombre),
            fn ($a, $b) => strcmp($a->nombre, $b->nombre),
        ])->values();

        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet()->setTitle(self::HOJA);
        $hoja->fromArray([
            'id_cargo', 'cargo', 'area (referencia)', 'ocupantes (referencia)', 'jefe_inmediato', 'director (opcional)',
        ], null, 'A1');
        $fila = 2;
        foreach ($cargos as $c) {
            $hoja->fromArray([
                $c->id, $c->nombre, $c->area?->nombre, implode(', ', $ocupantes[$c->id] ?? []) ?: '(sin ocupante)',
                $c->jefeInmediato?->nombre, $c->director?->nombre,
            ], null, "A{$fila}", true);
            $fila++;
        }
        $ultima = max(2, $fila - 1);
        $hoja->getStyle('A1:F1')->getFont()->setBold(true);
        $hoja->getStyle('A1:F1')->getFill()->setFillType('solid')->getStartColor()->setRGB('8FD0EC');
        $hoja->getStyle('E1:F1')->getFill()->getStartColor()->setRGB('FFE08A');
        foreach (['A' => 9, 'B' => 42, 'C' => 30, 'D' => 45, 'E' => 42, 'F' => 42] as $col => $ancho) {
            $hoja->getColumnDimension($col)->setWidth($ancho);
        }
        $hoja->freezePane('C2');

        // Hoja de referencia: lista de cargos activos (alimenta la lista desplegable).
        $ref = $libro->createSheet()->setTitle('Cargos');
        $ref->fromArray(['cargo', 'area', 'ocupantes'], null, 'A1');
        $porNombre = $cargos->sortBy('nombre')->values();
        foreach ($porNombre as $i => $c) {
            $ref->fromArray([$c->nombre, $c->area?->nombre, implode(', ', $ocupantes[$c->id] ?? [])], null, 'A' . ($i + 2), true);
        }
        $ref->getStyle('A1:C1')->getFont()->setBold(true);
        foreach (['A' => 42, 'B' => 30, 'C' => 50] as $col => $ancho) {
            $ref->getColumnDimension($col)->setWidth($ancho);
        }
        $fin = $porNombre->count() + 1;
        for ($r = 2; $r <= $ultima; $r++) {
            foreach (['E', 'F'] as $col) {
                $v = $hoja->getCell("{$col}{$r}")->getDataValidation();
                $v->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
                    ->setErrorStyle(DataValidation::STYLE_WARNING)->setShowErrorMessage(true)
                    ->setErrorTitle('Cargo no encontrado')->setError('Elige un cargo de la lista (hoja «Cargos»).')
                    ->setFormula1("Cargos!\$A\$2:\$A\${$fin}");
            }
        }

        $inst = $libro->createSheet()->setTitle('Instrucciones');
        $lineas = [
            'PLANTILLA: JEFE INMEDIATO POR CARGO',
            'Quién aprueba las vacaciones (y los permisos) de cada persona sale del jefe inmediato de SU CARGO.',
            'La hoja «Jefes» ya trae los cargos activos y los jefes que tienen hoy. Primero van los cargos con personas.',
            'jefe_inmediato: elige de la lista el CARGO del jefe (no el nombre de la persona). Vacío = sin jefe (aprueba RRHH).',
            'director (opcional): cargo que además puede aprobar a todo el equipo que cuelga de él.',
            'No cambies id_cargo ni cargo. Las columnas «referencia» no se importan.',
            'Puedes borrar filas: los cargos que no vengan en el archivo no se modifican.',
            'Antes de grabar verás una vista previa con los cambios y los avisos.',
        ];
        foreach ($lineas as $i => $linea) {
            $inst->setCellValue('A' . ($i + 1), $linea);
        }
        $inst->getStyle('A1')->getFont()->setBold(true);
        $inst->getColumnDimension('A')->setWidth(120);
        $libro->setActiveSheetIndex(0);

        $ruta = tempnam(sys_get_temp_dir(), 'plantilla_jefes_') . '.xlsx';
        (new Xlsx($libro))->save($ruta);

        return $ruta;
    }

    /** @return array<int, list<string>> cargo_id => nombres de quienes lo ocupan con contrato Activo */
    private function ocupantesPorCargo(): array
    {
        return Contrato::with('empleado.tercero')->where('estado', 'Activo')->whereNotNull('cargo_id')->get()
            ->groupBy('cargo_id')
            ->map(fn (Collection $cs) => $cs->map(fn ($c) => $c->empleado?->nombre_apellidos ?: ('Colaborador ' . $c->empleado_id))->values()->all())
            ->all();
    }

    private function buscar(string $texto, Collection $porNombre, int $fila, string $col, ?string $cargo = null): ?Cargo
    {
        $encontrados = $porNombre->get($this->clave($texto), collect());
        if ($encontrados->count() === 1) {
            return $encontrados->first();
        }
        $etiqueta = $cargo ?? $texto;
        if ($encontrados->isEmpty()) {
            $this->aviso($fila, $etiqueta, "{$col}: no hay un cargo activo llamado «{$texto}»; " . ($cargo ? 'se deja como estaba' : 'se omite'));
        } else {
            $this->aviso($fila, $etiqueta, "{$col}: hay {$encontrados->count()} cargos activos llamados «{$texto}» (ids " . $encontrados->pluck('id')->implode(', ') . '); escribe el id; ' . ($cargo ? 'se deja como estaba' : 'se omite'));
        }

        return null;
    }

    /** Sube por la cadena de jefes desde $id; si vuelve a $id hay ciclo. */
    private function formaCiclo(int $id, array $jefeDe): bool
    {
        $actual = $jefeDe[$id] ?? null;
        for ($n = 0; $actual && $n < 50; $n++) {
            if ((int) $actual === $id) {
                return true;
            }
            $actual = $jefeDe[$actual] ?? null;
        }

        return false;
    }

    private function clave(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', mb_strtolower(Str::ascii($s))));
    }

    private function aviso(int $fila, string $nombre, string $texto): void
    {
        $this->avisos[] = "Fila {$fila} · " . ($nombre ?: 'sin nombre') . ": {$texto}";
    }
}
