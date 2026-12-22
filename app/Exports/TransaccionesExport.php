<?php

namespace App\Exports;

use App\Models\Contabilidad\ConExtractoTransaccion;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TransaccionesExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return ConExtractoTransaccion::select([
            'id_transaccion',
            'fecha_movimiento',
            'referencia_cedula',
            'valor_ingreso',
            'referencia_oficina',
            'id_con_cuentas_bancaria',
            'estado_conciliacion',
            'hash_transaccion',
            'created_at',
            'updated_at'
        ])->get()->map(function (ConExtractoTransaccion $transaccion) {
            $transaccion->estado_conciliacion = match ($transaccion->estado_conciliacion) {
                'Pendiente' => 'Pendiente de identificar',
                'Conciliado_Auto' => 'Identificado automáticamente',
                'Conciliado_Manual' => 'Identificado manualmente',
                default => $transaccion->estado_conciliacion,
            };

            return $transaccion;
        });
    }

    public function headings(): array
    {
        return [
            'id_transaccion',
            'fecha_movimiento',
            'referencia_cedula',
            'valor_ingreso',
            'referencia_oficina',
            'id_con_cuentas_bancaria',
            'Identificación de pagos',
            'hash_transaccion',
            'created_at',
            'updated_at'
        ];
    }
}