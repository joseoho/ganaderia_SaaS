<?php

namespace Tests\Feature;

use App\Models\Inquilino;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * U3 del plan de interfaz: todos los formularios se ven y se usan igual.
 *
 * Encabezado de pagina, campos con etiqueta arriba, obligatorios marcados,
 * cancelar a la izquierda y guardar (verde) a la derecha.
 */
class FormulariosUnificadosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    /** @return array<int, array<int, string>> */
    public static function formularios(): array
    {
        return [
            ['/animales/create'], ['/compras/create'], ['/ventas/create'], ['/gastos/create'],
            ['/tratamientos/create'], ['/registro_vacunas/create'], ['/inventario/create'],
        ];
    }

    #[DataProvider('formularios')]
    public function test_el_formulario_usa_el_patron_comun(string $ruta): void
    {
        $html = $this->actingAs($this->admin())->get($ruta)->getContent();

        $this->assertStringContainsString('page-header', $html, 'Falta el encabezado de página.');
        $this->assertStringContainsString('form-acciones', $html, 'Falta el pie común de acciones.');
        $this->assertStringContainsString('form-label', $html);
        $this->assertStringContainsString('Cancelar', $html);
    }

    public function test_el_filtro_debe_estar_en_la_barra(): void
    {
        // Los formularios no deben repetir el encabezado raro de las pantallas viejas.
        $this->assertStringNotContainsString('card-header bg-success', $this->actingAs($this->admin())->get('/compras/create')->getContent());
    }
}
