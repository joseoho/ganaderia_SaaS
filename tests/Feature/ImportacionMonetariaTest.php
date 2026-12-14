<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Inquilino;
use App\Models\Movimiento;
use App\Models\TasaCambio;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Las importaciones de dinero deben guardar la moneda y el monto en USD.
 *
 * Sin eso, la compra o la venta entra a la base pero no suma en el dashboard ni
 * en los informes, que trabajan en dolares.
 */
class ImportacionMonetariaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    private function csv(string $contenido): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('datos.csv', $contenido);
    }

    public function test_una_compra_importada_en_dolares_guarda_su_monto_usd(): void
    {
        $admin = $this->admin();

        $archivo = $this->csv("fecha;proveedor;descripcion;monto_total\n2026-12-05;Agroinsumos;Alimento;250\n");

        $this->actingAs($admin)->post('/importar/compras/upload', ['archivo' => $archivo])->assertOk();
        $this->actingAs($admin)->post('/importar/compras/preview', [
            'map' => ['fecha' => 'fecha', 'proveedor' => 'proveedor', 'descripcion' => 'descripcion', 'monto_total' => 'monto_total'],
        ])->assertOk();
        $this->actingAs($admin)->post('/importar/compras/import')->assertOk();

        $compra = Compra::firstOrFail();
        $this->assertSame('USD', $compra->moneda);
        $this->assertEquals(250, (float) $compra->monto_usd);
        $this->assertNotNull(Movimiento::where('origen', 'compra')->first());
    }

    public function test_una_venta_importada_en_bolivares_se_convierte(): void
    {
        $admin = $this->admin();
        TasaCambio::create(['moneda' => 'VES', 'fecha' => '2026-12-05', 'valor' => 40, 'fuente' => 'bcv']);

        $archivo = $this->csv("fecha;cliente;descripcion;monto_total;moneda\n2026-12-05;Lácteos;Leche;4000;Bs\n");

        $this->actingAs($admin)->post('/importar/ventas/upload', ['archivo' => $archivo])->assertOk();
        $this->actingAs($admin)->post('/importar/ventas/preview', [
            'map' => ['fecha' => 'fecha', 'cliente' => 'cliente', 'descripcion' => 'descripcion', 'monto_total' => 'monto_total', 'moneda' => 'moneda'],
        ])->assertOk();
        $this->actingAs($admin)->post('/importar/ventas/import')->assertOk();

        $venta = Venta::firstOrFail();
        $this->assertSame('VES', $venta->moneda);
        $this->assertEquals(40.0, (float) $venta->tasa);
        $this->assertEquals(100.0, (float) $venta->monto_usd);
    }
}
