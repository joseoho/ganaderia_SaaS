<?php

namespace Database\Factories;

use App\Models\Inquilino;
use App\Models\Notificacion;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notificacion>
 */
class NotificacionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $contexto = app(TenantContext::class);

        return [
            // Se usa la ganaderia ACTIVA cuando la hay, para que los datos de
            // prueba de un registro y los de sus dependencias caigan en la
            // misma ganaderia. Sin contexto (comandos, pruebas sueltas) se crea
            // una, porque la columna es NOT NULL. El trait solo rellena
            // inquilino_id si viene vacio, asi que fijarlo aqui manda.
            'inquilino_id' => $contexto->has() ? $contexto->id() : Inquilino::factory(),
            'usuario_id' => User::factory(),
            'mensaje' => fake()->sentence(8),
            'tipo' => fake()->randomElement(['alerta', 'info', 'recordatorio']),
            'fecha_envio' => now()->toDateString(),
            'estado' => fake()->randomElement(['pendiente', 'leido']),
        ];
    }
}
