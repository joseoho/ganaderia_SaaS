<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Limpieza de respaldos viejos.
 *
 * Se conservan las copias mas recientes de cada periodo: las ultimas N de cada
 * dia, las ultimas N de cada semana ISO y las ultimas N de cada mes. La copia
 * mas nueva se guarda siempre aunque los limites sean cero.
 */
final class RetencionDeRespaldos
{
    /**
     * @return array<int, string> nombres de los archivos borrados
     */
    public static function depurar(string $directorio, int $diarios, int $semanales, int $mensuales): array
    {
        $directorio = rtrim($directorio, '/\\');
        $archivos = glob($directorio.DIRECTORY_SEPARATOR.'respaldo_*.zip') ?: [];

        $porFecha = [];
        foreach ($archivos as $ruta) {
            $fecha = self::fechaDe($ruta);

            if ($fecha !== null) {
                $porFecha[$ruta] = $fecha;
            }
        }

        // Mas reciente primero.
        uasort($porFecha, fn (CarbonImmutable $a, CarbonImmutable $b): int => $b <=> $a);

        $conservar = [];
        $primero = array_key_first($porFecha);
        if ($primero !== null) {
            $conservar[$primero] = true;
        }

        $periodos = [
            [$diarios, fn (CarbonImmutable $f): string => $f->format('Y-m-d')],
            [$semanales, fn (CarbonImmutable $f): string => $f->format('o-W')],
            [$mensuales, fn (CarbonImmutable $f): string => $f->format('Y-m')],
        ];

        foreach ($periodos as [$limite, $clave]) {
            if ($limite <= 0) {
                continue;
            }

            $grupos = [];
            foreach ($porFecha as $ruta => $fecha) {
                $grupo = $clave($fecha);

                if (isset($grupos[$grupo]) || count($grupos) >= $limite) {
                    continue;
                }

                $grupos[$grupo] = true;
                $conservar[$ruta] = true;
            }
        }

        $eliminados = [];
        foreach (array_keys($porFecha) as $ruta) {
            if (isset($conservar[$ruta])) {
                continue;
            }

            if (@unlink($ruta)) {
                $eliminados[] = basename($ruta);
            }
        }

        return $eliminados;
    }

    /**
     * Fecha que lleva el nombre de un respaldo (respaldo_YYYY-MM-DD_HHMMSS.zip).
     */
    public static function fechaDe(string $ruta): ?CarbonImmutable
    {
        if (! preg_match('/respaldo_(\d{4})-(\d{2})-(\d{2})_(\d{2})(\d{2})(\d{2})\.zip$/', basename($ruta), $partes)) {
            return null;
        }

        $fecha = CarbonImmutable::createFromFormat(
            'Y-m-d H:i:s',
            "{$partes[1]}-{$partes[2]}-{$partes[3]} {$partes[4]}:{$partes[5]}:{$partes[6]}",
            config('app.timezone')
        );

        return $fecha ?: null;
    }
}
