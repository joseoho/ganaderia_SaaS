<?php

namespace Tests\Feature;

use App\Models\Inquilino;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * U2 del plan de interfaz: las listas se ven igual en toda la app.
 *
 * Estas pruebas fijan el patrón: encabezado de página, barra de filtros, tabla
 * con scroll y estado vacío. Si alguien vuelve a armar una lista con tarjetas o
 * tablas sin scroll, esto falla.
 */
class ListadosUnificadosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    /** @return array<int, string> */
    public static function listados(): array
    {
        // La segunda columna dice si la lista lleva filtros (potreros y usuarios son cortos).
        return [
            ['/animales', true], ['/compras', true], ['/ventas', true], ['/gastos', true],
            ['/tratamientos', true], ['/registro_vacunas', true], ['/inventario', true],
            ['/potreros', false],
        ];
    }

    #[DataProvider('listados')]
    public function test_el_listado_usa_el_patron_comun(string $ruta, bool $conFiltros): void
    {
        $html = $this->actingAs($this->admin())->get($ruta)->getContent();

        $this->assertStringContainsString('page-header', $html, 'Falta el encabezado de página.');

        if ($conFiltros) {
            $this->assertStringContainsString('filtros-barra', $html, 'Falta la barra de filtros.');
        }
        $this->assertStringContainsString('table-app', $html, 'La tabla no usa el estilo común.');
        $this->assertStringContainsString('table-responsive', $html, 'La tabla no scrollea en móvil.');
        $this->assertStringContainsString('empty-state', $html, 'Falta el estado vacío uniforme.');
    }

    public function test_las_fechas_de_las_listas_son_legibles(): void
    {
        $html = $this->actingAs($this->admin())->get('/animales')->getContent();

        // No debe haber fechas ISO sueltas en la tabla de animales.
        $this->assertDoesNotMatchRegularExpression('/<td class="text-nowrap">\d{4}-\d{2}-\d{2}<\/td>/', $html);
    }

    public function test_la_paginacion_conserva_los_filtros(): void
    {
        $admin = $this->admin();

        $respuesta = $this->actingAs($admin)->get('/compras?search=Agro');

        $respuesta->assertOk();
        $this->assertStringContainsString('Agro', $respuesta->getContent());
    }
}
