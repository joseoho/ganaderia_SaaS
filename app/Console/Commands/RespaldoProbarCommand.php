<?php

namespace App\Console\Commands;

use App\Services\RespaldoBaseDatos;
use Illuminate\Console\Command;
use Throwable;

class RespaldoProbarCommand extends Command
{
    protected $signature = 'respaldo:probar
        {--archivo= : Ruta de un respaldo concreto (por defecto, el ultimo)}
        {--base= : Nombre de la base temporal (tiene que terminar en _restauracion)}
        {--conservar : No borrar la base temporal al terminar}';

    protected $description = 'Restaura el ultimo respaldo en una base temporal y comprueba que quedo bien';

    public function handle(RespaldoBaseDatos $respaldo): int
    {
        $archivo = $this->option('archivo');
        if (! is_string($archivo) || $archivo === '') {
            $estado = $respaldo->estado();

            if ($estado === null) {
                $this->error('No hay respaldos para probar.');

                return self::FAILURE;
            }

            $archivo = $estado['archivo'];
        }

        $base = $this->option('base');
        if (! is_string($base) || $base === '') {
            $base = (string) config('database.connections.mysql.database').'_restauracion';
        }

        $conservar = (bool) $this->option('conservar');
        $this->info('Restaurando '.basename($archivo).' en la base temporal '.$base.' ...');

        try {
            $resultado = $respaldo->restaurar($archivo, $base, $conservar);
        } catch (Throwable $e) {
            $this->error('La prueba de restauracion fallo: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Restauracion verificada: '.$resultado['tablas'].' tablas en '.$resultado['base'].'.');

        foreach ($resultado['filas'] as $tabla => $filas) {
            $this->line('  '.$tabla.': '.$filas.' filas');
        }

        $this->line($conservar
            ? 'La base temporal se conservo (--conservar).'
            : 'La base temporal se borro al terminar.');

        return self::SUCCESS;
    }
}
