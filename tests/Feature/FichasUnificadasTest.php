<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Compra;
use App\Models\Gastos;
use App\Models\InventarioInsumo;
use App\Models\Potrero;
use App\Models\Tratamiento;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * U4 del plan de interfaz: las fichas comparten encabezado.
 *
 * Cada pantalla de detalle arranca con el mismo encabezado de pagina (titulo,
 * subtitulo y acciones), en lugar de un <h1> o un card-header distinto por modulo.
 */
class FichasUnificadasTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->usuario = User::query()->where('email', 'admin@ganaderia.test')->firstOrFail();
    }

    /** @return array<int, array{0: class-string, 1: string}> */
    public static function fichas(): array
    {
        return [
            'animales' => [Animal::class, '/animales/%d'],
            'potreros' => [Potrero::class, '/potreros/%d'],
            'compras' => [Compra::class, '/compras/%d'],
            'ventas' => [Venta::class, '/ventas/%d'],
            'gastos' => [Gastos::class, '/gastos/%d'],
            'tratamientos' => [Tratamiento::class, '/tratamientos/%d'],
            'inventario' => [InventarioInsumo::class, '/inventario/%d'],
        ];
    }

    /** @param class-string $modelo */
    #[DataProvider('fichas')]
    public function test_la_ficha_usa_el_encabezado_comun(string $modelo, string $ruta): void
    {
        $registro = $modelo::withoutTenantScope()
            ->where('inquilino_id', $this->usuario->inquilino_id)
            ->first();

        if ($registro === null) {
            $this->markTestSkipped('Sin registros de este modulo.');
        }

        $html = $this->actingAs($this->usuario)->get(sprintf($ruta, $registro->id))->getContent();

        $this->assertStringContainsString('page-header', $html, 'La ficha no usa el encabezado común.');
        $this->assertStringContainsString('Volver', $html, 'La ficha no tiene forma de volver al listado.');
    }

    public function test_la_ficha_de_dinero_muestra_la_moneda_y_su_equivalente(): void
    {
        $compra = Compra::withoutTenantScope()
            ->where('inquilino_id', $this->usuario->inquilino_id)
            ->firstOrFail();

        $html = $this->actingAs($this->usuario)->get('/compras/'.$compra->id)->getContent();

        $this->assertStringContainsString('monto-triple', $html);
        $this->assertStringContainsString('USD', $html);
    }
}
