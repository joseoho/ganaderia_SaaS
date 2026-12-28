<?php

namespace Database\Factories;

use App\Models\Animal;
use App\Models\Inquilino;
use App\Models\Reproduccion;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reproduccion>
 */
class ReproduccionFactory extends Factory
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
            'animal_id' => Animal::factory(),
            'tipo' => fake()->randomElement(['monta', 'inseminacion', 'parto', 'destete']),
            'fecha' => fake()->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
            'toro' => 'TORO-'.fake()->numberBetween(1, 50),
            'resultado' => fake()->randomElement(['preñada', 'vacía', 'aborto']),
            'observaciones' => fake()->sentence(5),
        ];
    }
}
