<?php

namespace Tests\Unit;

use App\Imports\Contabilidad\TransaccionesPreviewImport;
use Maatwebsite\Excel\Row;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

class TransaccionesPreviewImportTest extends TestCase
{
    public function test_it_marks_duplicate_hashes_while_reading_rows(): void
    {
        $import = new TransaccionesPreviewImport;
        $duplicate = [10, '2024-01-02 03:04:05', '00123', 25, 'Oficina', 4, 'Pendiente'];

        $import->onRow($this->makeRow($duplicate));
        $import->onRow($this->makeRow($duplicate));

        $this->assertFalse($import->records[0]['es_duplicado']);
        $this->assertTrue($import->records[1]['es_duplicado']);
        $this->assertSame('4-20240102030405-25-00123', $import->records[0]['hash_transaccion']);
        $this->assertSame('2024-01-02T03:04:05', $import->records[0]['fecha_movimiento']);
    }

    public function test_it_maps_identification_labels_back_to_internal_states(): void
    {
        $import = new TransaccionesPreviewImport;
        $expectedStates = [
            'Pendiente de identificar' => 'Pendiente',
            'Identificado automáticamente' => 'Conciliado_Auto',
            'Identificado manualmente' => 'Conciliado_Manual',
        ];

        foreach ($expectedStates as $label => $expectedState) {
            $import->onRow($this->makeRow([10, '2024-01-02 03:04:05', '00123', 25, 'Oficina', 4, $label]));

            $this->assertSame($expectedState, $import->records[array_key_last($import->records)]['estado_conciliacion']);
        }
    }

    private function makeRow(array $values): Row
    {
        $sheet = (new Spreadsheet)->getActiveSheet();
        $sheet->fromArray([$values], null, 'A1');

        return new class($sheet->getRowIterator(1, 1)->current(), $values) extends Row
        {
            public function __construct(
                \PhpOffice\PhpSpreadsheet\Worksheet\Row $row,
                private readonly array $values,
            ) {
                parent::__construct($row);
            }

            public function toArray($nullValue = null, $calculateFormulas = false, $formatData = true, ?string $endColumn = null): array
            {
                return $this->values;
            }
        };
    }
}
