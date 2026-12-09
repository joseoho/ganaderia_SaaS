<?php

namespace Tests\Feature;

use App\Models\Inquilino;
use App\Models\ProduccionTanque;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 2A: la leche medida en el tanque, una fila por turno.
 *
 * La finca mide el tanque a diario y pesa por vaca solo 2-4 veces al mes; el
 * registro diario por animal no se usa. Por eso el dato primario es el tanque.
 */
class Fase2ALecheTanqueTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    public function test_se_anotan_los_dos_turnos_del_dia(): void
    {
        $admin = $this->admin();
        $hoy = now()->toDateString();

        $this->actingAs($admin)->post('/leche/tanque', [
            'fecha' => $hoy, 'turno' => 'manana', 'litros' => 640, 'vacas_ordenadas' => 58,
        ])->assertRedirect();

        $this->actingAs($admin)->post('/leche/tanque', [
            'fecha' => $hoy, 'turno' => 'tarde', 'litros' => 520, 'vacas_ordenadas' => 58,
        ])->assertRedirect();

        $this->assertSame(2, ProduccionTanque::count());
        $this->assertEquals(1160, (float) ProduccionTanque::sum('litros'));
    }

    public function test_volver_a_guardar_el_mismo_turno_corrige_y_no_duplica(): void
    {
        $admin = $this->admin();
        $hoy = now()->toDateString();

        $this->actingAs($admin)->post('/leche/tanque', [
            'fecha' => $hoy, 'turno' => 'manana', 'litros' => 640, 'vacas_ordenadas' => 58,
        ]);

        $this->actingAs($admin)->post('/leche/tanque', [
            'fecha' => $hoy, 'turno' => 'manana', 'litros' => 655, 'vacas_ordenadas' => 59,
        ])->assertSessionHas('success');

        $this->assertSame(1, ProduccionTanque::count());
        $this->assertEquals(655, (float) ProduccionTanque::first()->litros);
    }

    public function test_calcula_litros_por_vaca_y_lo_que_queda_para_vender(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/leche/tanque', [
            'fecha' => '2026-12-01',
            'turno' => 'manana',
            'litros' => 580,
            'vacas_ordenadas' => 50,
            'litros_autoconsumo' => 30,
        ])->assertRedirect();

        $registro = ProduccionTanque::firstOrFail();

        $this->assertEquals(11.6, $registro->litrosPorVaca());
        $this->assertEquals(550.0, $registro->litrosDisponibles());
    }

    public function test_el_autoconsumo_no_puede_superar_los_litros(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/leche/tanque', [
            'fecha' => '2026-12-01',
            'turno' => 'manana',
            'litros' => 100,
            'litros_autoconsumo' => 150,
        ])->assertSessionHasErrors('litros_autoconsumo');

        $this->assertSame(0, ProduccionTanque::count());
    }

    public function test_la_pantalla_muestra_los_turnos_y_los_indicadores(): void
    {
        $admin = $this->admin();

        ProduccionTanque::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => now()->toDateString(),
            'turno' => 'manana',
            'litros' => 300,
            'vacas_ordenadas' => 30,
        ]);

        $this->actingAs($admin)->get('/leche/tanque')
            ->assertOk()
            ->assertSee('Mañana')
            ->assertSee('Tarde')
            ->assertSee('Litros por vaca (mes)')
            ->assertSee('300');
    }

    public function test_no_se_mezclan_los_registros_de_otra_finca(): void
    {
        $admin = $this->admin();
        $ajeno = ProduccionTanque::create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'fecha' => now()->toDateString(),
            'turno' => 'manana',
            'litros' => 999,
        ]);

        $this->actingAs($admin)->delete("/leche/tanque/{$ajeno->id}")->assertNotFound();
        $this->assertDatabaseHas('produccion_tanque', ['id' => $ajeno->id]);

        $this->actingAs($admin)->get('/leche/tanque')->assertDontSee('999');
    }

    public function test_un_usuario_sin_permiso_de_dinero_puede_anotar_el_ordeno(): void
    {
        $admin = $this->admin();
        $usuario = User::factory()->create([
            'inquilino_id' => $admin->inquilino_id,
            'rol' => 'usuario',
        ]);

        $this->actingAs($usuario)->get('/leche/tanque')->assertOk();
        $this->actingAs($usuario)->post('/leche/tanque', [
            'fecha' => now()->toDateString(), 'turno' => 'manana', 'litros' => 100,
        ])->assertRedirect();

        $this->assertSame(1, ProduccionTanque::count());
    }

    public function test_el_filtro_por_fecha_muestra_el_dia_consultado(): void
    {
        $admin = $this->admin();

        ProduccionTanque::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => '2026-12-07',
            'turno' => 'manana',
            'litros' => 630,
            'vacas_ordenadas' => 58,
        ]);
        ProduccionTanque::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => now()->toDateString(),
            'turno' => 'manana',
            'litros' => 640,
            'vacas_ordenadas' => 58,
        ]);

        $respuesta = $this->actingAs($admin)->get('/leche/tanque?fecha=2026-12-07');

        $respuesta->assertOk();
        // El titulo y las tarjetas hablan del dia consultado, no de hoy.
        $respuesta->assertSee('Ordeño del 07/12/2026');
        $respuesta->assertSee('Litros del día');
        // Y el boton para volver a hoy aparece.
        $respuesta->assertSee('Hoy');
    }

    public function test_una_fecha_invalida_o_futura_cae_en_hoy_sin_romper(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/leche/tanque?fecha=no-es-una-fecha')
            ->assertOk()
            ->assertSee('Ordeño del '.now()->format('d/m/Y'));

        $this->actingAs($admin)->get('/leche/tanque?fecha=2099-01-01')
            ->assertOk()
            ->assertSee('Ordeño del '.now()->format('d/m/Y'));
    }
}
