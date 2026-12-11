<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Inquilino;
use App\Models\Pastoreo;
use App\Models\PastoreoAnimal;
use App\Models\User;
use App\Services\LiquidarPastoreo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 3: ganado por negocio («a partir pasto»).
 *
 * El dueño entrega animales, se ceban y al cerrar se reparte la ganancia. El
 * animal sale de la finca pero no se vende: queda «en pastoreo».
 */
class Fase3PastoreoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $inquilino = Inquilino::factory()->create();
        $inquilino->configurarModulos(['pastoreo' => true]);

        return User::factory()->create([
            'inquilino_id' => $inquilino->id,
            'rol' => 'administrador',
        ]);
    }

    private function animales(User $admin, int $cuantos = 2): array
    {
        $animales = [];
        for ($i = 1; $i <= $cuantos; $i++) {
            $animales[] = Animal::factory()->create([
                'inquilino_id' => $admin->inquilino_id,
                'codigo_interno' => 'PA-00'.$i,
                'estado' => 'activo',
            ]);
        }

        return $animales;
    }

    public function test_crea_el_negocio_y_deja_los_animales_en_pastoreo(): void
    {
        $admin = $this->admin();
        [$a1, $a2] = $this->animales($admin);

        $this->actingAs($admin)->post('/pastoreos', [
            'tercero' => 'Pedro Pérez',
            'fecha_inicio' => '2026-11-01',
            'modalidad' => 'porcentaje',
            'porcentaje_dueno' => 50,
            'elegidos' => [$a1->id, $a2->id],
            'pesos' => [$a1->id => 220, $a2->id => 240],
            'valores' => [$a1->id => 300, $a2->id => null],
        ])->assertRedirect(route('pastoreos.index'));

        $pastoreo = Pastoreo::firstOrFail();

        $this->assertSame('abierto', $pastoreo->estado);
        $this->assertSame(2, $pastoreo->animales()->count());
        $this->assertSame('en_pastoreo', $a1->fresh()->estado);
        $this->assertSame('en_pastoreo', $a2->fresh()->estado);
    }

    public function test_exige_peso_de_entrega_para_cada_animal(): void
    {
        $admin = $this->admin();
        [$a1] = $this->animales($admin, 1);

        $this->actingAs($admin)->post('/pastoreos', [
            'tercero' => 'Pedro Pérez',
            'fecha_inicio' => '2026-11-01',
            'modalidad' => 'porcentaje',
            'porcentaje_dueno' => 50,
            'elegidos' => [$a1->id],
            'pesos' => [$a1->id => ''],
        ])->assertSessionHasErrors('pesos');

        $this->assertSame(0, Pastoreo::count());
    }

    public function test_no_puede_entrar_un_animal_de_otra_finca(): void
    {
        $admin = $this->admin();
        $ajeno = Animal::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
        ]);

        $this->actingAs($admin)->post('/pastoreos', [
            'tercero' => 'X',
            'fecha_inicio' => '2026-11-01',
            'modalidad' => 'porcentaje',
            'porcentaje_dueno' => 50,
            'elegidos' => [$ajeno->id],
            'pesos' => [$ajeno->id => 200],
        ])->assertSessionHasErrors('elegidos.0');

        $this->assertSame(0, Pastoreo::count());
    }

    public function test_registra_la_salida_y_marca_el_estado_del_animal(): void
    {
        $admin = $this->admin();
        [$a1, $a2] = $this->animales($admin);

        $this->actingAs($admin)->post('/pastoreos', [
            'tercero' => 'Pedro',
            'fecha_inicio' => '2026-11-01',
            'modalidad' => 'porcentaje',
            'porcentaje_dueno' => 50,
            'elegidos' => [$a1->id, $a2->id],
            'pesos' => [$a1->id => 220, $a2->id => 240],
        ]);

        $fila = PastoreoAnimal::where('animal_id', $a1->id)->firstOrFail();

        $this->actingAs($admin)->post("/pastoreos/animales/{$fila->id}/salida", [
            'peso_final' => 310,
            'fecha_salida' => '2026-12-05',
            'resultado' => 'vendido',
        ])->assertRedirect();

        $fila->refresh();
        $this->assertEquals(310, (float) $fila->peso_final);
        $this->assertEquals(90, $fila->kilosGanados());
        $this->assertSame('vendido', $a1->fresh()->estado);
        // El otro sigue en pastoreo.
        $this->assertSame('en_pastoreo', $a2->fresh()->estado);
    }

    public function test_liquida_por_porcentaje(): void
    {
        $admin = $this->admin();
        $pastoreo = $this->negocio($admin, 'porcentaje', 50);
        $filas = $pastoreo->animales;

        $filas[0]->update(['peso_final' => 320, 'fecha_salida' => '2026-12-05']);
        $filas[1]->update(['peso_final' => 280, 'fecha_salida' => '2026-12-05']);
        $pastoreo->update(['precio_kilo_cierre' => 2.00]);

        $liq = app(LiquidarPastoreo::class)->calcular($pastoreo->fresh());

        // (320-220) + (280-240) = 140 kg ganados.
        $this->assertEquals(140.0, $liq['kilos_ganados']);
        // 140 × 2 = 280 de ganancia; dueño 50% = 140.
        $this->assertEquals(280.0, $liq['ganancia_valorizada']);
        $this->assertEquals(140.0, $liq['parte_dueno']);
        $this->assertEquals(140.0, $liq['parte_tercero']);
    }

    public function test_liquida_por_precio_de_kilo_al_cuidador(): void
    {
        $admin = $this->admin();
        $pastoreo = $this->negocio($admin, 'precio_kilo', 100, 1.00);
        $filas = $pastoreo->animales;

        $filas[0]->update(['peso_final' => 320, 'fecha_salida' => '2026-12-05']);
        $filas[1]->update(['peso_final' => 280, 'fecha_salida' => '2026-12-05']);
        $pastoreo->update(['precio_kilo_cierre' => 2.00]);

        $liq = app(LiquidarPastoreo::class)->calcular($pastoreo->fresh());

        // 140 kg × $1 al cuidador = 140; ganancia 280; dueño 140.
        $this->assertEquals(140.0, $liq['parte_tercero']);
        $this->assertEquals(140.0, $liq['parte_dueno']);
    }

    public function test_cerrar_guarda_el_precio_y_bloquea_agregar_animales(): void
    {
        $admin = $this->admin();
        $pastoreo = $this->negocio($admin, 'porcentaje', 50);

        $this->actingAs($admin)->post("/pastoreos/{$pastoreo->id}/cerrar", [
            'precio_kilo_cierre' => 1.8,
            'fecha_cierre' => '2026-12-06',
        ])->assertRedirect();

        $pastoreo->refresh();
        $this->assertSame('cerrado', $pastoreo->estado);
        $this->assertEquals(1.8, (float) $pastoreo->precio_kilo_cierre);

        $this->actingAs($admin)->post("/pastoreos/{$pastoreo->id}/animales", [
            'elegidos' => [999],
            'pesos' => [999 => 100],
        ])->assertSessionHas('warning');
    }

    public function test_eliminar_el_negocio_devuelve_los_animales_a_activo(): void
    {
        $admin = $this->admin();
        $pastoreo = $this->negocio($admin, 'porcentaje', 50);

        $animalId = $pastoreo->animales->first()->animal_id;

        $this->actingAs($admin)->delete("/pastoreos/{$pastoreo->id}")->assertRedirect(route('pastoreos.index'));

        $this->assertSame(0, Pastoreo::count());
        $this->assertSame('activo', Animal::find($animalId)?->estado);
    }

    public function test_el_modulo_apagado_responde_404(): void
    {
        $inquilino = Inquilino::factory()->create();
        $inquilino->configurarModulos(['pastoreo' => false]);
        $admin = User::factory()->create(['inquilino_id' => $inquilino->id, 'rol' => 'administrador']);

        $this->actingAs($admin)->get('/pastoreos')->assertNotFound();
    }

    public function test_no_se_mezclan_negocios_de_otra_finca(): void
    {
        $admin = $this->admin();
        $ajeno = Pastoreo::create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'tercero' => 'Ajeno',
            'fecha_inicio' => '2026-11-01',
            'modalidad' => 'porcentaje',
            'porcentaje_dueno' => 50,
            'estado' => 'abierto',
        ]);

        $this->actingAs($admin)->get("/pastoreos/{$ajeno->id}")->assertNotFound();
    }

    /** Crea un negocio con dos animales de 220 y 240 kg. */
    private function negocio(User $admin, string $modalidad, float $porcentaje, ?float $servicio = null): Pastoreo
    {
        [$a1, $a2] = $this->animales($admin);

        $this->actingAs($admin)->post('/pastoreos', [
            'tercero' => 'Pedro Pérez',
            'fecha_inicio' => '2026-11-01',
            'modalidad' => $modalidad,
            'porcentaje_dueno' => $porcentaje,
            'precio_kilo_servicio' => $servicio,
            'elegidos' => [$a1->id, $a2->id],
            'pesos' => [$a1->id => 220, $a2->id => 240],
        ])->assertRedirect();

        return Pastoreo::firstOrFail();
    }
}
