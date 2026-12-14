<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Exportador genérico: encabezados + filas ya armadas.
 *
 * Sirve para todas las pantallas (compras, ventas, gastos, movimientos, leche,
 * carne, animales) sin una clase por cada una.
 */
class TablaExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * @param  array<int, string>  $encabezados
     * @param  array<int, array<int, mixed>>  $filas
     */
    public function __construct(
        private readonly array $encabezados,
        private readonly array $filas,
        private readonly string $titulo,
    ) {}

    /** @return array<int, array<int, mixed>> */
    public function array(): array
    {
        return $this->filas;
    }

    /** @return array<int, string> */
    public function headings(): array
    {
        return $this->encabezados;
    }

    public function title(): string
    {
        // Excel limita el nombre de la hoja a 31 caracteres y sin : \ / * ? [ ]
        return mb_substr(preg_replace('/[:\\\\\\/\\*\\?\\[\\]]/', ' ', $this->titulo) ?? $this->titulo, 0, 31);
    }
}
