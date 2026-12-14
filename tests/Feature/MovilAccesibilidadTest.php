<?php

namespace Tests\Feature;

use App\Models\Inquilino;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * U5 del plan de interfaz: movil, impresion y acceso.
 *
 * Fija las piezas que hacen usable la app en el potrero y con teclado:
 * saltar al contenido, tablas que se vuelven fichas en pantalla angosta y
 * botones grandes cuando se toca con el dedo.
 */
class MovilAccesibilidadTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    public function test_el_panel_tiene_salto_al_contenido_y_minimo_para_lector(): void
    {
        $html = $this->actingAs($this->admin())->get('/dashboard')->getContent();

        $this->assertStringContainsString('saltar-contenido', $html);
        $this->assertStringContainsString('id="contenido"', $html);
        $this->assertStringContainsString('lang="es"', $html);
    }

    public function test_las_tablas_se_vuelven_fichas_en_movil(): void
    {
        $css = file_get_contents(public_path('css/app.css'));

        $this->assertStringContainsString('@media (max-width: 767.98px)', $css);
        $this->assertStringContainsString('attr(data-etiqueta)', $css);
        $this->assertStringContainsString('pointer: coarse', $css);

        // El script que copia el texto del encabezado a cada celda.
        $html = $this->actingAs($this->admin())->get('/animales')->getContent();
        $this->assertStringContainsString('data-etiqueta', $html);
    }

    public function test_hay_hoja_de_impresion_comun(): void
    {
        $css = file_get_contents(public_path('css/app.css'));

        $this->assertStringContainsString('@media print', $css);
        $this->assertStringContainsString('.app-sidebar', $css);
        $this->assertStringContainsString('.no-print', $css);
    }
}
