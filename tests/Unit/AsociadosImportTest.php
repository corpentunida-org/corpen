<?php

namespace Tests\Unit;

use App\Exports\Asociado\AsociadosExport;
use App\Imports\Asociado\AsociadosImport;
use App\Models\Asociado\MaeAsociado;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class AsociadosImportTest extends TestCase
{
    public function test_it_exports_ecm_flags_as_database_values(): void
    {
        $asociado = new MaeAsociado([
            'escaneado' => 1,
            'cargado_ecm' => 0,
            'validado_archivo' => 1,
        ]);
        $asociado->setRelation('distrito', null);
        $asociado->setRelation('ciudad', null);

        $export = new AsociadosExport();
        $row = $export->map($asociado);
        $headings = $export->headings();

        $this->assertSame(1, $row[array_search('Escaneado', $headings, true)]);
        $this->assertSame(0, $row[array_search('Cargado ECM', $headings, true)]);
        $this->assertSame(1, $row[array_search('Validado Archivo', $headings, true)]);
    }

    public function test_it_imports_numeric_ecm_flags_without_losing_zero_values(): void
    {
        $import = new AsociadosImport();
        $import->collection(new Collection([
            new Collection([
                'cedula' => '12345',
                'escaneado' => 1,
                'cargado_ecm' => 0,
                'validado_archivo' => 1,
            ]),
        ]));

        $row = $import->getRows()[0];

        $this->assertTrue($row['escaneado']);
        $this->assertFalse($row['cargado_ecm']);
        $this->assertTrue($row['validado_archivo']);
    }

    public function test_it_reports_progress_over_non_empty_excel_rows(): void
    {
        $updates = [];
        $import = new AsociadosImport(function (...$progress) use (&$updates): void {
            $updates[] = $progress;
        });
        $import->collection(new Collection([
            new Collection(['cedula' => '12345']),
            new Collection(['cedula' => '']),
        ]));

        $lastProgress = end($updates);

        $this->assertSame('leyendo', $lastProgress[0]);
        $this->assertSame(1, $lastProgress[1]);
        $this->assertSame(1, $lastProgress[2]);
        $this->assertSame(30, $lastProgress[3]);
    }

    public function test_it_maps_exported_headings_to_associate_fields(): void
    {
        $import = new AsociadosImport();
        $import->collection(new Collection([
            new Collection([
                'cedula' => '12345',
                'primer_nombre' => 'Ana',
                'segundo_nombre' => 'Maria',
                'primer_apellido' => 'Perez',
                'segundo_apellido' => 'Lopez',
                'codigo_distrito' => '01',
                'codigo_ciudad' => '101',
                'ubicacion_link_ecm' => 'https://example.test/expediente',
                'estado_consolidado' => 'Bueno',
            ]),
        ]));

        $row = $import->getRows()[0];

        $this->assertSame('Ana', $row['nombre1']);
        $this->assertSame('Maria', $row['nombre2']);
        $this->assertSame('Perez', $row['apellido1']);
        $this->assertSame('Lopez', $row['apellido2']);
        $this->assertSame('01', $row['distrito_actual']);
        $this->assertSame('101', $row['ciudad_distrito']);
        $this->assertSame('https://example.test/expediente', $row['ubicacion_ecm_link']);
        $this->assertSame('Bueno', $row['estado_conservacion']);
    }

    public function test_missing_name_columns_are_left_for_row_validation(): void
    {
        $import = new AsociadosImport();
        $import->collection(new Collection([
            new Collection(['cedula' => '12345']),
        ]));

        $row = $import->getRows()[0];

        $this->assertNull($row['nombre1']);
        $this->assertNull($row['apellido1']);
    }
}
