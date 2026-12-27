<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tasa de cambio de una moneda contra el dólar, por fecha.
 *
 * `valor` es cuántas unidades de esa moneda equivalen a 1 USD. Se carga a mano o
 * desde la tasa BCV (fuente «bcv»); lo que manda es la fecha.
 */
class TasaCambio extends Model
{
    use Auditable;

    /** @var array<string, string> */
    public const FUENTES = [
        'bcv' => 'BCV',
        'manual' => 'Manual',
    ];

    protected $table = 'tasas_cambio';

    protected $fillable = ['moneda', 'fecha', 'valor', 'fuente'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'valor' => 'decimal:4',
        ];
    }
}
