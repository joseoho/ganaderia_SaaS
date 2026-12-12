<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Gastos;
use App\Models\Inquilino;
use App\Models\Movimiento;
use App\Models\TasaCambio;
use App\Models\User;
use App\Support\Moneda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fases 4 y 5: multimoneda y libro único.
 *
 * Un movimiento en bolívares se valoriza con la tasa de SU fecha; y compras,
 * ventas y gastos aparecen solos en el libro de ingresos y egresos.
 */
class Fase45MonedaYLibroTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    public function test_la_tasa_se_carga_y_se_usa_por_fecha(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/tasas', [
            'moneda' => 'VES', 'fecha' => '2026-12-01', 'valor' => 40, 'fuente' => 'bcv',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/tasas', [
            'moneda' => 'VES', 'fecha' => '2026-12-10', 'valor' => 50, 'fuente' => 'bcv',
        ])->assertRedirect();

        $this->assertSame(40.0, Moneda::tasa('VES', '2026-12-01'));
        $this->assertSame(50.0, Moneda::tasa('VES', '2026-12-10'));
        // Un día sin tasa usa la última anterior.
        $this->assertSame(40.0, Moneda::tasa('VES', '2026-12-05'));
    }

    public function test_una_compra_en_bolivares_guarda_su_monto_en_dolares(): void
    {
        $admin = $this->admin();

        TasaCambio::create(['moneda' => 'VES', 'fecha' => '2026-12-05', 'valor' => 40, 'fuente' => 'bcv']);

        $this->actingAs($admin)->post('/compras', [
            'fecha' => '2026-12-05',
            'proveedor' => 'Agroinsumos',
            'descripcion' => 'Alimento',
            'monto' => 4000,
            'moneda' => 'VES',
        ])->assertRedirect();

        $compra = Compra::firstOrFail();

        $this->assertSame('VES', $compra->moneda);
        $this->assertEquals(40.0, (float) $compra->tasa);
        $this->assertEquals(100.0, (float) $compra->monto_usd);
    }

    public function test_el_movimiento_a_mano_exige_tasa_si_la_moneda_no_es_usd(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/movimientos', [
            'tipo' => 'egreso', 'categoria' => 'Nómina', 'fecha' => '2026-12-05',
            'moneda' => 'VES', 'monto' => 4000,
        ])->assertSessionHasErrors('moneda');

        $this->assertSame(0, Movimiento::count());
    }

    public function test_el_movimiento_a_mano_se_guarda_en_dolares(): void
    {
        $admin = $this->admin();
        TasaCambio::create(['moneda' => 'VES', 'fecha' => '2026-12-05', 'valor' => 40, 'fuente' => 'bcv']);

        $this->actingAs($admin)->post('/movimientos', [
            'tipo' => 'ingreso', 'categoria' => 'Otro ingreso', 'fecha' => '2026-12-05',
            'moneda' => 'VES', 'monto' => 4000, 'contraparte' => 'Préstamo',
        ])->assertRedirect();

        $mov = Movimiento::firstOrFail();
        $this->assertEquals(100.0, (float) $mov->monto_usd);
        $this->assertSame('manual', $mov->origen);
    }

    public function test_una_compra_entra_sola_al_libro_como_egreso(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/compras', [
            'fecha' => '2026-12-05', 'proveedor' => 'Agroinsumos', 'descripcion' => 'Alimento',
            'monto' => 250, 'moneda' => 'USD',
        ])->assertRedirect();

        $mov = Movimiento::where('origen', 'compra')->firstOrFail();
        $this->assertSame('egreso', $mov->tipo);
        $this->assertSame('Agroinsumos', $mov->contraparte);
        $this->assertEquals(250.0, (float) $mov->monto_usd);
    }

    public function test_una_venta_entra_como_ingreso_y_borrarla_lo_saca(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/ventas', [
            'fecha' => '2026-12-05', 'cliente' => 'Lácteos', 'descripcion' => 'Leche',
            'monto_total' => 500, 'moneda' => 'USD',
        ])->assertRedirect();

        $mov = Movimiento::where('origen', 'venta')->firstOrFail();
        $this->assertSame('ingreso', $mov->tipo);
        $this->assertEquals(500.0, (float) $mov->monto_usd);

        $this->actingAs($admin)->delete('/ventas/'.$mov->origen_id)->assertRedirect();

        $this->assertSame(0, Movimiento::where('origen', 'venta')->count());
    }

    public function test_un_gasto_entra_como_egreso_con_su_categoria(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/gastos', [
            'categoria' => 'Nómina', 'monto' => 300, 'fecha' => '2026-12-05',
            'descripcion' => 'Pago del mes', 'moneda' => 'USD',
        ])->assertRedirect();

        $mov = Movimiento::where('origen', 'gasto')->firstOrFail();
        $this->assertSame('egreso', $mov->tipo);
        $this->assertSame('Nómina', $mov->categoria);
    }

    public function test_el_libro_muestra_totales_y_solo_borra_los_manuales(): void
    {
        $admin = $this->admin();

        Movimiento::create([
            'inquilino_id' => $admin->inquilino_id, 'tipo' => 'ingreso', 'categoria' => 'Venta',
            'fecha' => '2026-12-05', 'moneda' => 'USD', 'tasa' => 1, 'monto' => 100, 'monto_usd' => 100,
            'origen' => 'venta', 'origen_id' => 99,
        ]);
        Movimiento::create([
            'inquilino_id' => $admin->inquilino_id, 'tipo' => 'egreso', 'categoria' => 'Gasto',
            'fecha' => '2026-12-05', 'moneda' => 'USD', 'tasa' => 1, 'monto' => 40, 'monto_usd' => 40,
            'origen' => 'gasto', 'origen_id' => 98,
        ]);

        $respuesta = $this->actingAs($admin)->get('/movimientos');

        $respuesta->assertOk();
        $respuesta->assertSee('Ingresos');
        $respuesta->assertSee('100,00');
        $respuesta->assertSee('40,00');

        // Un movimiento con origen no se borra desde el libro.
        $noManual = Movimiento::where('origen', 'venta')->firstOrFail();
        $this->actingAs($admin)->delete('/movimientos/'.$noManual->id)->assertSessionHas('warning');
        $this->assertDatabaseHas('movimientos', ['id' => $noManual->id]);
    }

    public function test_un_usuario_sin_dinero_no_ve_el_libro(): void
    {
        $admin = $this->admin();
        $usuario = User::factory()->create([
            'inquilino_id' => $admin->inquilino_id,
            'rol' => 'usuario',
        ]);

        $this->actingAs($usuario)->get('/movimientos')->assertForbidden();
    }

    public function test_el_dashboard_suma_en_dolares_mezclando_monedas(): void
    {
        $admin = $this->admin();
        TasaCambio::create(['moneda' => 'VES', 'fecha' => '2026-12-05', 'valor' => 40, 'fuente' => 'bcv']);

        Compra::create([
            'inquilino_id' => $admin->inquilino_id, 'fecha' => '2026-12-05', 'proveedor' => 'A',
            'descripcion' => 'x', 'monto_total' => 4000, 'moneda' => 'VES', 'tasa' => 40, 'monto_usd' => 100,
        ]);
        Compra::create([
            'inquilino_id' => $admin->inquilino_id, 'fecha' => '2026-12-05', 'proveedor' => 'B',
            'descripcion' => 'y', 'monto_total' => 50, 'moneda' => 'USD', 'tasa' => 1, 'monto_usd' => 50,
        ]);

        $respuesta = $this->actingAs($admin)->get('/dashboard');

        $respuesta->assertOk();
        // 100 + 50 = 150, no 4050.
        $respuesta->assertSee('150,00');
    }
}
