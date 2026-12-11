<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Inquilino;
use App\Models\ProduccionCarne;
use App\Models\User;
use App\Services\RecalcularPesajes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 3.1: la cadena de pesajes de carne.
 *
 * La ganancia diaria se calcula siempre igual: cada pesaje contra el anterior por
 * fecha. Antes, crear uno atrasado o borrar uno intermedio dejaba los posteriores
 * comparando contra el peso equivocado.
 */
class Fase31CarneTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    private function animal(User $admin): Animal
    {
        return Animal::factory()->create([
            'inquilino_id' => $admin->inquilino_id,
            'categoria' => 'maute',
        ]);
    }

    private function pesar(User $admin, Animal $animal, string $fecha, float $peso): void
    {
        $this->actingAs($admin)->post('/produccion', [
            'animal_id' => $animal->id,
            'fecha' => $fecha,
            'peso' => $peso,
            'tipo_pesaje' => 'mensual',
        ])->assertRedirect();
    }

    public function test_el_primer_pesaje_no_tiene_ganancia(): void
    {
        $admin = $this->admin();
        $animal = $this->animal($admin);

        $this->pesar($admin, $animal, '2026-11-01', 200);

        $pesaje = ProduccionCarne::firstOrFail();
        $this->assertNull($pesaje->peso_anterior);
        $this->assertNull($pesaje->ganancia_diaria);
    }

    public function test_calcula_la_ganancia_entre_pesajes(): void
    {
        $admin = $this->admin();
        $animal = $this->animal($admin);

        $this->pesar($admin, $animal, '2026-11-01', 200);
        $this->pesar($admin, $animal, '2026-11-11', 210);

        $segundo = ProduccionCarne::orderByDesc('fecha')->firstOrFail();
        $this->assertEquals(200, (float) $segundo->peso_anterior);
        $this->assertEquals(1.0, (float) $segundo->ganancia_diaria); // 10 kg / 10 días
    }

    public function test_un_pesaje_atrasado_se_ordena_por_fecha_y_recalcula_la_cadena(): void
    {
        $admin = $this->admin();
        $animal = $this->animal($admin);

        // Se cargan en desorden, como pasa al pasar el cuaderno al sistema.
        $this->pesar($admin, $animal, '2026-11-01', 200);
        $this->pesar($admin, $animal, '2026-11-21', 220);
        $this->pesar($admin, $animal, '2026-11-11', 208); // atrasado, va en medio

        $pesajes = ProduccionCarne::orderBy('fecha')->get();

        $this->assertNull($pesajes[0]->peso_anterior);
        // 208 - 200 = 8 kg en 10 días.
        $this->assertEquals(0.8, (float) $pesajes[1]->ganancia_diaria);
        // 220 - 208 = 12 kg en 10 días.
        $this->assertEquals(208, (float) $pesajes[2]->peso_anterior);
        $this->assertEquals(1.2, (float) $pesajes[2]->ganancia_diaria);
    }

    public function test_borrar_un_pesaje_intermedio_recalcula_el_siguiente(): void
    {
        $admin = $this->admin();
        $animal = $this->animal($admin);

        $this->pesar($admin, $animal, '2026-11-01', 200);
        $this->pesar($admin, $animal, '2026-11-11', 210);
        $this->pesar($admin, $animal, '2026-11-21', 230);

        $intermedio = ProduccionCarne::whereDate('fecha', '2026-11-11')->firstOrFail();
        $this->actingAs($admin)->delete("/produccion/{$intermedio->id}")->assertRedirect();

        $ultimo = ProduccionCarne::orderByDesc('fecha')->firstOrFail();
        $this->assertEquals(200, (float) $ultimo->peso_anterior);
        $this->assertEquals(1.5, (float) $ultimo->ganancia_diaria); // 30 kg / 20 días
    }

    public function test_corregir_un_peso_recalcula_los_posteriores(): void
    {
        $admin = $this->admin();
        $animal = $this->animal($admin);

        $this->pesar($admin, $animal, '2026-11-01', 200);
        $this->pesar($admin, $animal, '2026-11-11', 210);
        $this->pesar($admin, $animal, '2026-11-21', 230);

        $primero = ProduccionCarne::orderBy('fecha')->firstOrFail();
        $this->actingAs($admin)->put("/produccion/{$primero->id}", [
            'animal_id' => $animal->id,
            'fecha' => '2026-11-01',
            'peso' => 205,
            'tipo_pesaje' => 'mensual',
        ])->assertRedirect();

        $segundo = ProduccionCarne::whereDate('fecha', '2026-11-11')->firstOrFail();
        $this->assertEquals(205, (float) $segundo->peso_anterior);
        $this->assertEquals(0.5, (float) $segundo->ganancia_diaria); // 5 kg / 10 días
    }

    public function test_no_permite_dos_pesajes_del_mismo_animal_el_mismo_dia(): void
    {
        $admin = $this->admin();
        $animal = $this->animal($admin);

        $this->pesar($admin, $animal, '2026-11-01', 200);

        $this->actingAs($admin)->post('/produccion', [
            'animal_id' => $animal->id,
            'fecha' => '2026-11-01',
            'peso' => 205,
        ])->assertSessionHasErrors('fecha');

        $this->assertSame(1, ProduccionCarne::count());
    }

    public function test_rechaza_fecha_futura_y_peso_cero(): void
    {
        $admin = $this->admin();
        $animal = $this->animal($admin);

        $this->actingAs($admin)->post('/produccion', [
            'animal_id' => $animal->id,
            'fecha' => now()->addDay()->toDateString(),
            'peso' => 200,
        ])->assertSessionHasErrors('fecha');

        $this->actingAs($admin)->post('/produccion', [
            'animal_id' => $animal->id,
            'fecha' => '2026-11-01',
            'peso' => 0,
        ])->assertSessionHasErrors('peso');

        $this->assertSame(0, ProduccionCarne::count());
    }

    public function test_guarda_el_tipo_de_pesaje(): void
    {
        $admin = $this->admin();
        $animal = $this->animal($admin);

        $this->actingAs($admin)->post('/produccion', [
            'animal_id' => $animal->id,
            'fecha' => '2026-11-01',
            'peso' => 38,
            'tipo_pesaje' => 'nacimiento',
        ])->assertRedirect();

        $this->assertSame('nacimiento', ProduccionCarne::firstOrFail()->tipo_pesaje);
    }

    public function test_el_resumen_usa_kilos_ganados_y_no_la_suma_de_ganancias(): void
    {
        $admin = $this->admin();
        $animal = $this->animal($admin);

        $this->pesar($admin, $animal, '2026-11-01', 200);
        $this->pesar($admin, $animal, '2026-11-11', 210);
        $this->pesar($admin, $animal, '2026-11-21', 230);

        $resumen = app(RecalcularPesajes::class)->resumen(ProduccionCarne::all());

        $this->assertEquals(30.0, $resumen['kg_ganados']);      // 230 - 200
        $this->assertSame(20, $resumen['dias']);
        $this->assertEquals(1.5, $resumen['ganancia_diaria']);  // 30 / 20
    }

    public function test_el_detalle_del_pesaje_muestra_el_resumen_del_animal(): void
    {
        $admin = $this->admin();
        $animal = $this->animal($admin);

        $this->pesar($admin, $animal, '2026-11-01', 200);
        $this->pesar($admin, $animal, '2026-11-21', 230);

        $ultimo = ProduccionCarne::orderByDesc('fecha')->firstOrFail();

        $this->actingAs($admin)->get("/produccion/{$ultimo->id}")
            ->assertOk()
            ->assertSee('Total ganado')
            ->assertSee('30,00 kg')
            ->assertSee('Historial de pesajes');
    }

    public function test_la_ficha_del_animal_muestra_el_ultimo_peso(): void
    {
        $admin = $this->admin();
        $animal = $this->animal($admin);
        $animal->update(['peso_entrada' => 180]);

        $this->pesar($admin, $animal, '2026-11-01', 200);
        $this->pesar($admin, $animal, '2026-11-21', 230);

        $this->actingAs($admin)->get("/animales/{$animal->id}")
            ->assertOk()
            ->assertSee('Peso actual')
            ->assertSee('230,00 kg');
    }
}
