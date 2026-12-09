<?php

namespace Tests\Feature;

use App\Models\EntregaLeche;
use App\Models\Inquilino;
use App\Models\ProduccionTanque;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 2C: arrime de leche. Litros entregados, precio por litro y lo que falta
 * por cobrar; al marcar pagada se registra la venta una sola vez.
 */
class Fase2CArrimeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    private function entrega(User $admin, array $extra = []): array
    {
        return array_merge([
            'fecha' => '2026-12-05',
            'cliente' => 'Lácteos del Sur',
            'litros' => 500,
            'precio_litro' => 0.45,
            'moneda' => 'USD',
            'estado' => 'pendiente',
        ], $extra);
    }

    public function test_registra_la_entrega_y_calcula_el_monto(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/leche/arrime', $this->entrega($admin))->assertRedirect();

        $entrega = EntregaLeche::firstOrFail();

        $this->assertEquals(225.0, (float) $entrega->monto_total);
        $this->assertSame('Lácteos del Sur', $entrega->cliente);
    }

    public function test_una_entrega_pagada_genera_su_venta_una_sola_vez(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/leche/arrime', $this->entrega($admin, [
            'estado' => 'pagado',
            'fecha_pago' => '2026-12-06',
        ]))->assertRedirect();

        $entrega = EntregaLeche::firstOrFail();

        $this->assertTrue($entrega->estaPagada());
        $this->assertNotNull($entrega->venta_id);
        $this->assertSame(1, Venta::count());
        $this->assertEquals(225.0, (float) Venta::firstOrFail()->monto_total);
        $this->assertSame('litros', Venta::firstOrFail()->unidad);

        // Volver a cobrarla no duplica la venta.
        $this->actingAs($admin)
            ->post("/leche/arrime/{$entrega->id}/cobrar", ['fecha_pago' => '2026-12-07'])
            ->assertSessionHas('warning');

        $this->assertSame(1, Venta::count());
    }

    public function test_un_pago_pendiente_no_genera_venta_hasta_cobrarlo(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/leche/arrime', $this->entrega($admin));
        $this->assertSame(0, Venta::count());

        $entrega = EntregaLeche::firstOrFail();

        $this->actingAs($admin)
            ->post("/leche/arrime/{$entrega->id}/cobrar", ['fecha_pago' => '2026-12-07'])
            ->assertRedirect();

        $this->assertSame(1, Venta::count());
        $this->assertTrue($entrega->fresh()->estaPagada());
    }

    public function test_el_panel_muestra_lo_pendiente_de_cobro(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/leche/arrime', $this->entrega($admin)); // 225 pendiente
        $this->actingAs($admin)->post('/leche/arrime', $this->entrega($admin, [
            'litros' => 200, 'precio_litro' => 0.5, 'estado' => 'pagado', 'fecha_pago' => '2026-12-06',
        ])); // 100 pagado

        $respuesta = $this->actingAs($admin)->get('/leche/arrime');

        $respuesta->assertOk();
        $respuesta->assertSee('Pendiente de cobro');
        $respuesta->assertSee('225,00');
    }

    public function test_no_dice_cuanto_le_deben_a_quien_no_ve_dinero(): void
    {
        $admin = $this->admin();
        $usuario = User::factory()->create([
            'inquilino_id' => $admin->inquilino_id,
            'rol' => 'usuario',
        ]);

        $this->actingAs($usuario)->get('/leche/arrime')->assertForbidden();
    }

    public function test_no_se_cobra_ni_se_borra_una_entrega_de_otra_finca(): void
    {
        $admin = $this->admin();
        $ajena = EntregaLeche::create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'fecha' => '2026-12-05',
            'cliente' => 'Otra',
            'litros' => 100,
            'precio_litro' => 0.5,
            'moneda' => 'USD',
            'monto_total' => 50,
            'estado' => 'pendiente',
        ]);

        $this->actingAs($admin)
            ->post("/leche/arrime/{$ajena->id}/cobrar", ['fecha_pago' => '2026-12-07'])
            ->assertNotFound();

        $this->actingAs($admin)->delete("/leche/arrime/{$ajena->id}")->assertNotFound();

        $this->assertDatabaseHas('entregas_leche', ['id' => $ajena->id]);
    }

    public function test_el_balance_compara_entregado_contra_lo_que_dio_el_tanque(): void
    {
        $admin = $this->admin();

        ProduccionTanque::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => now()->toDateString(),
            'turno' => 'manana',
            'litros' => 600,
            'vacas_ordenadas' => 50,
            'litros_autoconsumo' => 20,
        ]);

        $this->actingAs($admin)->post('/leche/arrime', $this->entrega($admin, [
            'fecha' => now()->toDateString(),
        ]));

        $respuesta = $this->actingAs($admin)->get('/leche/arrime');

        $respuesta->assertOk();
        $respuesta->assertSee('Balance del mes');
        // 580 disponibles - 500 entregados = 80 L por registrar.
        $respuesta->assertSee('Faltan 80 L');
    }
}
