<?php

namespace App\Exports\Rsv;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/** Una hoja del informe de ocupación: encabezado azul corporativo y columnas de % con formato. */
class OcupacionHoja implements FromArray, WithTitle, ShouldAutoSize, WithEvents
{
    /**
     * @param string[] $colsPct  letras de columna con porcentaje (valor 0..1)
     * @param bool $calor        colorea las celdas de % de claro a oscuro (calendario)
     */
    public function __construct(
        private string $titulo,
        private array $cabecera,
        private array $filas,
        private array $colsPct = [],
        private ?string $encabezado = null,
        private bool $calor = false,
    ) {
    }

    public function title(): string
    {
        return $this->titulo;
    }

    public function array(): array
    {
        $out = [];
        if ($this->encabezado) {
            $out[] = [$this->encabezado];
        }
        if ($this->cabecera) {
            $out[] = $this->cabecera;
        }
        return array_merge($out, $this->filas);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $e) {
                $hoja = $e->sheet->getDelegate();
                $ultimaFila = $hoja->getHighestRow();
                $ultimaCol = $hoja->getHighestColumn();
                if ($this->encabezado) {
                    $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('09165D');
                }
                $filaCab = $this->encabezado ? 2 : 1;
                if ($this->cabecera) {
                    $estilo = $hoja->getStyle("A{$filaCab}:{$ultimaCol}{$filaCab}");
                    $estilo->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                    $estilo->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('09165D');
                    $hoja->freezePane('A' . ($filaCab + 1));
                }
                foreach ($this->colsPct as $col) {
                    $hoja->getStyle("{$col}1:{$col}{$ultimaFila}")->getNumberFormat()->setFormatCode('0.0%');
                }
                if ($this->calor) {
                    // Rampa secuencial de un solo tono (azul), de claro a oscuro
                    $rampa = ['CCE3FD', 'B6D5F8', '9DC8F7', '84B9F3', '6AABF1', '519CED', '338CED', '257DE0', '2370CD', '1B64BE', '1757AC'];
                    for ($r = $filaCab + 1; $r <= $ultimaFila; $r++) {
                        foreach ($this->colsPct as $col) {
                            $v = $hoja->getCell("{$col}{$r}")->getValue();
                            if ($v === null || $v === '') {
                                continue;
                            }
                            $i = (int) min(count($rampa) - 1, floor((float) $v * (count($rampa) - 1) + 0.0001));
                            $c = $hoja->getStyle("{$col}{$r}");
                            $c->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($rampa[$i]);
                            if ($i >= 6) {
                                $c->getFont()->getColor()->setRGB('FFFFFF');
                            }
                        }
                    }
                }
            },
        ];
    }
}
