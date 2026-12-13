<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\EntregaLeche;
use App\Models\Gastos;
use App\Models\Inquilino;
use App\Models\Movimiento;
use App\Models\TasaCambio;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Los tres huecos de la parte monetaria: el arrime sin tasa, las ediciones que
 * no recalculaban y las tasas cargadas después del registro.
 */
class MontosMonetariosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    private function crearAdminConTasa(string $moneda, string $fecha, float $valor): User
    {
        TasaCambio::create(['moneda' => $moneda, 'fecha' => $fecha, 'valor' => $valor, 'fuente' => 'bcv']);

        return $this->admin();
    }

    public function test_el_arrime_guarda_tasa_y_monto_en_dolares(): void
    {
        $admin = $this->crearAdminConTasa('VES', '2026-12-05', 40);

        $this->actingAs($admin)->post('/leche/arrime', [
            'fecha' => '2026-12-05',
            'cliente' => 'Lácteos',
            'litros' => 1000,
            'precio_litro' => 16,      // 16.000 Bs en total
            'moneda' => 'VES',
            'estado' => 'pendiente',
        ])->assertRedirect();

        $entrega = EntregaLeche::firstOrFail();

        $this->assertSame('VES', $entrega->moneda);
        $this->assertEquals(40.0, (float) $entrega->tasa);
        $this->assertEquals(400.0, (float) $entrega->monto_usd); // 16.000 / 40
    }

    public function test_editar_una_compra_recalcula_el_monto_en_dolares(): void
    {
        $admin = $this->crearAdminConTasa('VES', '2026-12-05', 40);

        $compra = Compra::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => '2026-12-05',
            'proveedor' => 'Agroinsumos',
            'descripcion' => 'Alimento',
            'monto_total' => 4000,
            'moneda' => 'VES',
            'tasa' => 40,
            'monto_usd' => 100,
        ]);

        $this->actingAs($admin)->put("/compras/{$compra->id}", [
            'fecha' => '2026-12-05',
            'proveedor' => 'Agroinsumos',
            'descripcion' => 'Alimento corregido',
            'monto_total' => 8000,
            'moneda' => 'VES',
        ])->assertRedirect();

        $compra->refresh();
        $this->assertEquals(8000, (float) $compra->monto_total);
        $this->assertEquals(200.0, (float) $compra->monto_usd);
    }

    public function test_editar_una_venta_recalcula_con_la_nueva_fecha_y_moneda(): void
    {
        $admin = $this->crearAdminConTasa('VES', '2026-12-01', 40);
        TasaCambio::create(['moneda' => 'VES', 'fecha' => '2026-12-10', 'valor' => 50, 'fuente' => 'bcv']);

        $venta = Venta::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => '2026-12-01',
            'cliente' => 'Lácteos',
            'descripcion' => 'Leche',
            'monto_total' => 4000,
            'moneda' => 'VES',
            'tasa' => 40,
            'monto_usd' => 100,
        ]);

        $this->actingAs($admin)->put("/ventas/{$venta->id}", [
            'fecha' => '2026-12-10',
            'cliente' => 'Lácteos',
            'descripcion' => 'Leche',
            'monto_total' => 5000,
            'moneda' => 'VES',
        ])->assertRedirect();

        $venta->refresh();
        // 5.000 Bs a la tasa del 10/12 (50) = 100 USD.
        $this->assertEquals(50.0, (float) $venta->tasa);
        $this->assertEquals(100.0, (float) $venta->monto_usd);
    }

    public function test_editar_un_gasto_recalcula_el_monto_en_dolares(): void
    {
        $admin = $this->crearAdminConTasa('VES', '2026-12-05', 40);

        $gasto = Gastos::create([
            'inquilino_id' => $admin->inquilino_id,
            'categoria' => 'Nómina',
            'monto' => 4000,
            'fecha' => '2026-12-05',
            'descripcion' => 'Pago',
            'moneda' => 'VES',
            'tasa' => 40,
            'monto_usd' => 100,
        ]);

        $this->actingAs($admin)->put("/gastos/{$gasto->id}", [
            'categoria' => 'Nómina',
            'monto' => 6000,
            'fecha' => '2026-12-05',
            'descripcion' => 'Pago',
            'moneda' => 'VES',
        ])->assertRedirect();

        $this->assertEquals(150.0, (float) $gasto->fresh()->monto_usd);
    }

    public function test_cargar_la_tasa_completa_los_registros_que_estaban_sin_dolares(): void
    {
        $admin = $this->admin();

        // Se registra primero, sin tasa: queda sin monto en USD.
        $compra = Compra::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => '2026-12-05',
            'proveedor' => 'Agroinsumos',
            'descripcion' => 'Alimento',
            'monto_total' => 4000,
            'moneda' => 'VES',
            'tasa' => null,
            'monto_usd' => null,
        ]);

        $this->assertNull($compra->fresh()->monto_usd);

        // Ahora el dueño carga la tasa de ese día.
        $this->actingAs($admin)->post('/tasas', [
            'moneda' => 'VES', 'fecha' => '2026-12-05', 'valor' => 40, 'fuente' => 'bcv',
        ])->assertRedirect();

        $compra->refresh();
        $this->assertEquals(40.0, (float) $compra->tasa);
        $this->assertEquals(100.0, (float) $compra->monto_usd);

        // Y el libro único se actualizó solo.
        $mov = Movimiento::where('origen', 'compra')->where('origen_id', $compra->id)->firstOrFail();
        $this->assertEquals(100.0, (float) $mov->monto_usd);
    }

    public function test_el_comando_completa_los_montos_pendientes(): void
    {
        $admin = $this->admin();
        TasaCambio::create(['moneda' => 'COP', 'fecha' => '2026-12-05', 'valor' => 4000, 'fuente' => 'manual']);

        Compra::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => '2026-12-05',
            'proveedor' => 'X',
            'descripcion' => 'y',
            'monto_total' => 400000,
            'moneda' => 'COP',
            'tasa' => null,
            'monto_usd' => null,
        ]);

        Artisan::call('montos:recalcular');

        $this->assertEquals(100.0, (float) Compra::firstOrFail()->monto_usd);
    }

    public function test_el_comando_con_todo_recalcula_aunque_ya_tenga_monto(): void
    {
        $admin = $this->admin();
        TasaCambio::create(['moneda' => 'VES', 'fecha' => '2026-12-05', 'valor' => 40, 'fuente' => 'bcv']);

        $compra = Compra::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => '2026-12-05',
            'proveedor' => 'X',
            'descripcion' => 'y',
            'monto_total' => 4000,
            'moneda' => 'VES',
            'tasa' => 20,
            'monto_usd' => 200, // dato viejo y equivocado
        ]);

        Artisan::call('montos:recalcular', ['--todo' => true]);

        $this->assertEquals(100.0, (float) $compra->fresh()->monto_usd);
    }
}
