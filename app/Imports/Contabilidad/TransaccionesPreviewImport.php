<?php

namespace App\Imports\Contabilidad;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithColumnLimit;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Row;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class TransaccionesPreviewImport implements OnEachRow, WithColumnLimit, WithStartRow
{
    public array $records = [];

    private array $hashesSeen = [];

    public function onRow(Row $row): void
    {
        $row = $row->toArray(null, false, false, $this->endColumn());
        if (empty($row[0])) {
            return;
        }

        $idTransaccion = $row[0];
        $fechaRaw = $row[1] ?? null;
        $cedula = $row[2] ?? '';
        $monto = isset($row[3]) ? (float) $row[3] : 0;
        $oficina = $row[4] ?? null;
        $idCuenta = $row[5] ?? null;
        $estadoOriginal = $row[6] ?? 'Pendiente';
        $estado = match ($estadoOriginal) {
            'Pendiente de identificar' => 'Pendiente',
            'Identificado automáticamente' => 'Conciliado_Auto',
            'Identificado manualmente' => 'Conciliado_Manual',
            default => $estadoOriginal,
        };

        $fecha = is_numeric($fechaRaw)
            ? Date::excelToDateTimeObject($fechaRaw)
            : Carbon::parse($fechaRaw);

        $fechaFormateada = $fecha->format('YmdHis');
        $hash = "{$idCuenta}-{$fechaFormateada}-{$monto}-{$cedula}";

        $this->records[] = [
            'id_transaccion' => $idTransaccion,
            'fecha_movimiento' => $fecha->format('Y-m-d\TH:i:s'),
            'referencia_cedula' => $cedula,
            'valor_ingreso' => $monto,
            'referencia_oficina' => $oficina,
            'id_con_cuentas_bancaria' => $idCuenta,
            'estado_conciliacion' => $estado,
            'hash_transaccion' => $hash,
            'es_duplicado' => isset($this->hashesSeen[$hash]),
        ];

        $this->hashesSeen[$hash] = true;
    }

    public function startRow(): int
    {
        return 2;
    }

    public function endColumn(): string
    {
        return 'G';
    }
}
