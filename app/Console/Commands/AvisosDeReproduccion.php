<?php

namespace App\Console\Commands;

use App\Models\Notificacion;
use App\Models\Palpado;
use App\Models\Parto;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Avisos de reproducción: los dos que pidió el agrónomo.
 *
 *  1. Dejar de ordeñar: una vaca preñada que sigue en ordeño debe pasar a
 *     escotera a los 7 meses de preñez como máximo.
 *  2. Destete pendiente: el becerro lleva más días de los previstos sin destetar.
 *
 * También avisa de los partos que se vienen en los próximos días, para tener la
 * vaquera lista.
 *
 * Es idempotente: correrlo dos veces el mismo día no duplica avisos.
 */
class AvisosDeReproduccion extends Command
{
    protected $signature = 'avisos:reproduccion';

    protected $description = 'Avisa de dejar de ordeñar a los 7 meses de preñez, del destete pendiente y de los partos próximos';

    public function handle(): int
    {
        $creados = 0;
        $hoy = now()->startOfDay();

        // --- 1. Vaca preñada que ya debería estar en escotero ----------------
        $porDejarDeOrdenar = Palpado::query()
            ->where('resultado', 'prenada')
            ->whereNotNull('fecha_probable_parto')
            ->whereDate('fecha_probable_parto', '<=', $hoy->copy()->addDays(70)->toDateString())
            ->whereDate('fecha_probable_parto', '>=', $hoy->toDateString())
            ->with('animal:id,codigo_interno')
            ->get();

        foreach ($porDejarDeOrdenar as $palpado) {
            $codigo = $palpado->animal->codigo_interno ?? 'la vaca';

            $creados += $this->avisar(
                $palpado->inquilino_id,
                sprintf(
                    'A %s le quedan 7 meses o más de preñez: hay que dejar de ordeñarla y pasarla a escotero (parto previsto el %s).',
                    $codigo,
                    $palpado->fecha_probable_parto->format('d/m/Y')
                )
            );
        }

        // --- 2. Destete pendiente -------------------------------------------
        $porDestetar = Parto::query()
            ->whereNull('fecha_destete')
            ->whereDate('fecha', '<=', $hoy->copy()->subDays(Parto::DIAS_PARA_DESTETE)->toDateString())
            ->with('animal:id,codigo_interno')
            ->get();

        foreach ($porDestetar as $parto) {
            $creados += $this->avisar(
                $parto->inquilino_id,
                sprintf(
                    'El becerro de %s nació el %s y ya toca destetarlo.',
                    $parto->animal->codigo_interno ?? 'la vaca',
                    $parto->fecha->format('d/m/Y')
                )
            );
        }

        // --- 3. Partos próximos (15 días) -----------------------------------
        $proximos = Palpado::query()
            ->where('resultado', 'prenada')
            ->whereNotNull('fecha_probable_parto')
            ->whereBetween('fecha_probable_parto', [$hoy->toDateString(), $hoy->copy()->addDays(15)->toDateString()])
            ->with('animal:id,codigo_interno')
            ->get();

        foreach ($proximos as $palpado) {
            $creados += $this->avisar(
                $palpado->inquilino_id,
                sprintf(
                    'Parto previsto de %s el %s: ten lista la vaquera.',
                    $palpado->animal->codigo_interno ?? 'la vaca',
                    $palpado->fecha_probable_parto->format('d/m/Y')
                )
            );
        }

        $this->info('Avisos de reproducción creados: '.$creados);

        return self::SUCCESS;
    }

    private function avisar(int $inquilinoId, string $mensaje): int
    {
        $admins = User::query()
            ->where('inquilino_id', $inquilinoId)
            ->where('rol', 'administrador')
            ->get();

        $creados = 0;
        foreach ($admins as $admin) {
            $yaExiste = Notificacion::withoutTenantScope()
                ->where('inquilino_id', $inquilinoId)
                ->where('usuario_id', $admin->id)
                ->where('tipo', 'reproduccion')
                ->whereDate('fecha_envio', now()->toDateString())
                ->where('mensaje', $mensaje)
                ->exists();

            if ($yaExiste) {
                continue;
            }

            Notificacion::withoutTenantScope()->create([
                'inquilino_id' => $inquilinoId,
                'usuario_id' => $admin->id,
                'mensaje' => $mensaje,
                'tipo' => 'reproduccion',
                'fecha_envio' => now()->toDateString(),
                'estado' => 'pendiente',
            ]);

            $creados++;
        }

        return $creados;
    }
}
