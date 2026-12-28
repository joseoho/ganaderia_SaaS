<?php

namespace App\Console\Commands;

use App\Services\RespaldoBaseDatos;
use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RespaldoCrearCommand extends Command
{
    protected $signature = 'respaldo:crear';

    protected $description = 'Crea la copia de seguridad diaria de la base de datos (.env y storage/app incluidos)';

    public function handle(RespaldoBaseDatos $respaldo): int
    {
        try {
            $resultado = $respaldo->crear();
        } catch (Throwable $e) {
            $this->error('El respaldo fallo: '.$e->getMessage());
            Log::error('Respaldo fallo: '.$e->getMessage());
            $this->avisar('El respaldo de la base de datos fallo.', $e->getMessage());

            return self::FAILURE;
        }

        $this->info('Respaldo creado: '.$resultado['archivo']);
        $this->line('  Tamano: '.$this->legible($resultado['bytes'])
            .' | Tablas: '.$resultado['tablas']
            .' | Tiempo: '.$resultado['duracion'].' s');
        $this->line('  Commit: '.($resultado['commit'] ?? 'desconocido'));

        if ($resultado['eliminados'] !== []) {
            $this->line('  Eliminados por retencion: '.count($resultado['eliminados']));
        }

        return self::SUCCESS;
    }

    private function legible(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    }

    private function avisar(string $asunto, string $detalle): void
    {
        $destino = config('respaldo.correo_aviso');

        if (! is_string($destino) || $destino === '') {
            return;
        }

        try {
            Mail::raw(
                $asunto."\n\n".$detalle."\n\n".(string) config('app.url'),
                function (Message $mensaje) use ($destino, $asunto): void {
                    $mensaje->to($destino)->subject($asunto.' - '.(string) config('app.name'));
                }
            );
        } catch (Throwable $e) {
            Log::warning('No se pudo enviar el aviso de respaldo: '.$e->getMessage());
        }
    }
}
