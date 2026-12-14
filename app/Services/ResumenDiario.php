<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\EntregaLeche;
use App\Models\Parto;
use App\Models\ProduccionTanque;
use App\Support\Formato;
use App\Support\Moneda;

/**
 * Resumen del día para el dueño, en texto plano.
 *
 * Es lo que se comparte por WhatsApp o se manda por correo: producción, dinero
 * pendiente y lo que hay que atender. Sin gráficos ni tecnicismos.
 */
class ResumenDiario
{
    /** @return array{texto: string, lineas: array<int, string>} */
    public function delDia(?int $fecha = null): array
    {
        $hoy = now()->toDateString();

        $litros = (float) ProduccionTanque::query()
            ->whereDate('fecha', $hoy)
            ->sum('litros');

        $vacas = (int) ProduccionTanque::query()
            ->whereDate('fecha', $hoy)
            ->sum('vacas_ordenadas');

        $pendiente = (float) EntregaLeche::query()
            ->where('estado', EntregaLeche::PENDIENTE)
            ->sum('monto_usd');

        $animales = Animal::query()->where('estado', 'activo')->count();

        $partos = Parto::query()
            ->whereNull('fecha_destete')
            ->whereDate('fecha', '<=', now()->subDays(Parto::DIAS_PARA_DESTETE)->toDateString())
            ->count();

        $lineas = [
            'Resumen de la finca · '.Formato::fechaHumana($hoy),
            'Ordeño de hoy: '.number_format($litros, 0, ',', '.').' L'.
                ($vacas > 0 ? ' ('.number_format($vacas, 0, ',', '.').' vacas, '.number_format($litros / max(1, $vacas), 2, ',', '.').' L por vaca)' : ''),
            'Leche pendiente de cobro: '.Moneda::simbolo('USD').number_format($pendiente, 2, ',', '.').' USD',
            'Animales activos: '.number_format($animales, 0, ',', '.'),
            $partos > 0
                ? 'Destetes pendientes: '.$partos
                : 'Sin destetes pendientes',
        ];

        return [
            'texto' => implode("\n", $lineas),
            'lineas' => $lineas,
        ];
    }
}
