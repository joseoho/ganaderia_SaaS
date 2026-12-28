<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Avisos de vencimiento de la suscripcion, cada mañana.
Schedule::command('suscripciones:avisar')->dailyAt('08:00');

// Avisos de reproduccion: dejar de ordeñar, destete y partos proximos.
Schedule::command('avisos:reproduccion')->dailyAt('07:30');

// Resumen del dia por correo a los administradores (19:00).
Schedule::command('resumen:diario')->dailyAt('19:00');

// Respaldo diario de la base de datos (02:00) y control de que exista (02:30).
Schedule::command('respaldo:crear')->dailyAt('02:00');
Schedule::command('respaldo:estado')->dailyAt('02:30');
