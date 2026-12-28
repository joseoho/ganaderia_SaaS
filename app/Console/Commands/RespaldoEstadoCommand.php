<?php

namespace App\Console\Commands;

use App\Services\RespaldoBaseDatos;
use Illuminate\Console\Command;

class RespaldoEstadoCommand extends Command
{
    protected $signature = 'respaldo:estado';

    protected $description = 'Dice si hay un respaldo reciente; falla si no hay o si paso demasiado tiempo';

    public function handle(RespaldoBaseDatos $respaldo): int
    {
        $estado = $respaldo->estado();
        $limite = (int) config('respaldo.max_horas_sin_respaldo', 26);

        if ($estado === null) {
            $this->error('No hay ningun respaldo guardado en '.$respaldo->directorio().'.');

            return self::FAILURE;
        }

        $this->info('Ultimo respaldo: '.$estado['nombre'].' ('.$this->legible($estado['bytes']).', hace '.$estado['horas'].' h)');

        if ($estado['horas'] > $limite) {
            $this->error('El ultimo respaldo tiene '.$estado['horas'].' horas y el maximo permitido es '.$limite.' h.');

            return self::FAILURE;
        }

        $this->line('Estado: al dia.');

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
}
