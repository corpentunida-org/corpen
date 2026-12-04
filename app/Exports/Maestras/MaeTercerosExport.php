<?php

namespace App\Exports\Maestras;

use App\Models\Maestras\MaeTerceros;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class MaeTercerosExport implements FromQuery, WithHeadings, WithMapping
{
    private array $columnas;

    public function __construct()
    {
        $this->columnas = Schema::getColumnListing((new MaeTerceros)->getTable());
    }

    public function query()
    {
        return DB::table((new MaeTerceros)->getTable())
            ->select($this->columnas)
            ->orderBy('cod_ter');
    }

    public function headings(): array
    {
        return $this->columnas;
    }

    public function map($tercero): array
    {
        return array_map(
            fn (string $columna) => $tercero->{$columna},
            $this->columnas
        );
    }
}
