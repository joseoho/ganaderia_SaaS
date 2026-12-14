<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Gastos;
use App\Models\Inquilino;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bloque "Dinero del mes" y "Ultimos movimientos" del panel.
 *
 * Los totales son del mes que corre (no de toda la vida), llevan la comparacion
 * con el mes anterior y los movimientos de compras, ventas y gastos salen juntos.
 */
class DashboardDineroDelMesTest extends TestCase
{
    use RefreshDatabase;

    private Inquilino $inquilino;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inquilino = Inquilino::factory()->create();
        $this->admin = User::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'rol' => 'administrador',
        ]);
    }

    private function compra(float $usd, string $fecha, string $proveedor = 'Agroinsumos'): void
    {
        Compra::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'fecha' => $fecha,
            'proveedor' => $proveedor,
            'monto_total' => $usd,
            'monto_usd' => $usd,
            'moneda' => 'USD',
            'tasa' => 1,
        ]);
    }

    public function test_dinero_del_mes_compara_con_el_mes_anterior(): void
    {
        $hoy = now()->toDateString();
        $mesPasado = now()->startOfMonth()->subMonth()->addDay()->toDateString();

        $this->compra(100, $hoy);
        $this->compra(50, $mesPasado);

        Venta::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'fecha' => $hoy,
            'monto_total' => 300,
            'monto_usd' => 300,
            'moneda' => 'USD',
            'tasa' => 1,
        ]);

        Gastos::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'fecha' => $hoy,
            'monto' => 80,
            'monto_usd' => 80,
            'moneda' => 'USD',
            'tasa' => 1,
        ]);

        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('Dinero del mes', $html);
        $this->assertStringContainsString('Balance Neto', $html);
        $this->assertStringContainsString('$120,00', $html);   // 300 - 100 - 80
        $this->assertStringContainsString('▲ 100,0 % vs mes anterior', $html); // compras 100 vs 50
        $this->assertStringContainsString('Últimos movimientos', $html);
    }

    public function test_los_movimientos_recientes_juntan_compra_venta_y_gasto(): void
    {
        $hoy = now()->toDateString();

        $this->compra(100, $hoy, 'Agroinsumos del Sur');
        Venta::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'fecha' => $hoy,
            'cliente' => 'Lácteos del Valle',
            'monto_total' => 300,
            'monto_usd' => 300,
            'moneda' => 'USD',
            'tasa' => 1,
        ]);
        Gastos::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'fecha' => $hoy,
            'categoria' => 'Combustible',
            'monto' => 80,
            'monto_usd' => 80,
            'moneda' => 'USD',
            'tasa' => 1,
        ]);

        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('>Compra<', $html);
        $this->assertStringContainsString('Agroinsumos del Sur', $html);
        $this->assertStringContainsString('>Venta<', $html);
        $this->assertStringContainsString('Lácteos del Valle', $html);
        $this->assertStringContainsString('>Gasto<', $html);
        $this->assertStringContainsString('Combustible', $html);
    }

    public function test_el_mes_no_cuenta_lo_del_mes_anterior(): void
    {
        $mesPasado = now()->startOfMonth()->subMonth()->addDay()->toDateString();
        $this->compra(777, $mesPasado, 'Proveedor Viejo');

        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        // La tarjeta de Compras del mes muestra cero; el movimiento viejo si sale
        // en la lista de ultimos movimientos, con su monto.
        $this->assertMatchesRegularExpression(
            '/kpi-etiqueta">Compras<\/div>\s*<div class="kpi-valor[^"]*">\$0,00<\/div>/',
            $html
        );
        $this->assertStringContainsString('777,00', $html);
    }

    public function test_el_usuario_sin_permiso_no_ve_dinero_ni_movimientos(): void
    {
        $usuario = User::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'rol' => 'usuario',
        ]);

        $html = $this->actingAs($usuario)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringNotContainsString('Dinero del mes', $html);
        $this->assertStringNotContainsString('Últimos movimientos', $html);
        $this->assertStringContainsString('El hato', $html);
    }
}
