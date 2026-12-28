<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Copias de seguridad
    |--------------------------------------------------------------------------
    |
    | Configuracion de los respaldos diarios. Ver docs/COPIA_DE_SEGURIDAD.md.
    |
    */

    // Carpeta donde se guardan los .zip (fuera de public/).
    'directorio' => env('RESPALDO_DIRECTORIO', storage_path('app/respaldos')),

    // Rutas a los binarios de MySQL/MariaDB. Si quedan vacias se buscan en
    // las ubicaciones conocidas (XAMPP/Laragon en Windows; /usr/bin en Linux).
    'mysqldump' => env('RESPALDO_MYSQLDUMP'),
    'mysql' => env('RESPALDO_MYSQL'),

    // Cuantas copias se conservan por periodo. La mas reciente se guarda
    // siempre, asi que un valor en cero no deja la finca sin respaldo.
    'retener' => [
        'diarios' => (int) env('RESPALDO_DIARIOS', 7),
        'semanales' => (int) env('RESPALDO_SEMANALES', 4),
        'mensuales' => (int) env('RESPALDO_MENSUALES', 6),
    ],

    // Tablas que no se respaldan: son efimeras y no sirven para restaurar.
    // Al no venir en la copia, una restauracion tampoco revive sesiones.
    'ignorar_tablas' => [
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'password_reset_tokens',
    ],

    // Si se define, se avisa por correo cuando un respaldo falla o envejece.
    'correo_aviso' => env('RESPALDO_CORREO_AVISO'),

    // Horas que pueden pasar sin un respaldo bueno antes de avisar.
    'max_horas_sin_respaldo' => (int) env('RESPALDO_MAX_HORAS', 26),

];
