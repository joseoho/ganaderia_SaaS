<?php

namespace App\Console\Commands;

use App\Models\Inquilino;
use App\Models\User;
use App\Services\ResumenDiario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Manda el resumen del día por correo a los administradores de cada finca.
 *
 * Con MAIL_MAILER=log el mensaje queda en storage/logs/laravel.log (sirve para
 * probar); en produccion necesita SMTP. Es el «aviso por WhatsApp» sin depender
 * de la API de Meta: el correo llega y el resumen tambien se comparte a mano.
 */
class ResumenDiarioCommand extends Command
{
    protected $signature = 'resumen:diario {--finca= : Id de la ganadería (por defecto, todas)}';

    protected $description = 'Envía el resumen del día por correo a los administradores';

    public function handle(ResumenDiario $resumen): int
    {
        $consulta = Inquilino::query();

        if ($this->option('finca') !== null) {
            $consulta->whereKey((int) $this->option('finca'));
        }

        $enviados = 0;

        foreach ($consulta->get() as $inquilino) {
            $correos = User::query()
                ->where('inquilino_id', $inquilino->id)
                ->where('rol', 'administrador')
                ->where('activo', true)
                ->pluck('email')
                ->all();

            if ($correos === []) {
                continue;
            }

            $texto = $resumen->delDia()['texto'];

            try {
                Mail::raw($texto, function ($mensaje) use ($correos, $inquilino): void {
                    $mensaje->to($correos)->subject('Resumen del día · '.$inquilino->nombre);
                });
                $enviados++;
            } catch (\Throwable $e) {
                $this->warn('No se pudo enviar a '.$inquilino->nombre.': '.$e->getMessage());
            }
        }

        $this->info('Resúmenes enviados: '.$enviados);

        return self::SUCCESS;
    }
}
