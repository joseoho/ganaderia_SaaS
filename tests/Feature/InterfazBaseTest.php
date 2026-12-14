<?php

namespace Tests\Feature;

use App\Models\Inquilino;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * U1 del plan de interfaz: un solo armazón visual.
 *
 * Estas pruebas fijan las reglas para que la app no vuelva a mezclar diseños:
 * una hoja de estilos común, sin librerías cargadas que nadie usa, menú
 * agrupado con estado activo y componentes reutilizables.
 */
class InterfazBaseTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    public function test_el_panel_usa_una_sola_hoja_de_estilos_y_ya_no_carga_jquery(): void
    {
        $html = $this->actingAs($this->admin())->get('/dashboard')->getContent();

        $this->assertStringContainsString('css/app.css', $html);
        $this->assertStringNotContainsString('jquery', mb_strtolower($html));
        $this->assertStringNotContainsString('sweetalert', mb_strtolower($html));
    }

    public function test_el_menu_esta_agrupado_y_marca_donde_estas(): void
    {
        $admin = $this->admin();

        $dashboard = $this->actingAs($admin)->get('/dashboard')->getContent();
        $this->assertStringContainsString('nav-seccion', $dashboard);
        foreach (['Animales', 'Producción', 'Reproducción y sanidad', 'Administración'] as $seccion) {
            $this->assertStringContainsString($seccion, $dashboard);
        }

        // En el panel, el enlace «Panel» está activo.
        $this->assertMatchesRegularExpression('/nav-link active[^>]*href="[^"]*\/dashboard"/', $dashboard);

        // En animales, se marca Animales y no Panel.
        $animales = $this->actingAs($admin)->get('/animales')->getContent();
        $this->assertMatchesRegularExpression('/nav-link active[^>]*href="[^"]*\/animales"/', $animales);
    }

    public function test_un_usuario_sin_dinero_no_ve_el_grupo_de_dinero(): void
    {
        $admin = $this->admin();
        $usuario = User::factory()->create([
            'inquilino_id' => $admin->inquilino_id,
            'rol' => 'usuario',
        ]);

        $html = $this->actingAs($usuario)->get('/dashboard')->getContent();

        $this->assertStringNotContainsString('Ingresos y egresos', $html);
        $this->assertStringNotContainsString('Arrime de leche', $html);
    }

    public function test_los_componentes_se_renderizan_con_el_estilo_comun(): void
    {
        $html = view('components.page-header', ['titulo' => 'Animales', 'subtitulo' => '9 activos', 'slot' => ''])->render();
        $this->assertStringContainsString('page-header', $html);
        $this->assertStringContainsString('Animales', $html);

        $kpi = view('components.kpi', ['etiqueta' => 'Litros del mes', 'valor' => '3.415 L'])->render();
        $this->assertStringContainsString('kpi-card', $kpi);

        $vacio = view('components.empty', ['mensaje' => 'Sin registros'])->render();
        $this->assertStringContainsString('empty-state', $vacio);

        $badge = view('components.badge-estado', ['estado' => 'pendiente'])->render();
        $this->assertStringContainsString('Pendiente', $badge);
        $this->assertStringContainsString('bg-warning', $badge);
    }

    public function test_el_acceso_comparte_la_marca_con_el_panel(): void
    {
        $html = $this->get('/login')->getContent();

        $this->assertStringContainsString('Control Ganadero', $html);
        $this->assertStringContainsString('css/app.css', $html);
        $this->assertStringNotContainsString('__(\'Login\')', $html);
    }
}
