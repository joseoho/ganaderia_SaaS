<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Compra;
use App\Models\Inquilino;
use App\Models\ProduccionTanque;
use App\Models\User;
use App\Services\ResumenDiario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Fase 7: campo. Exportación a Excel, resumen del día con WhatsApp y PWA.
 */
class Fase7CampoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    public function test_exporta_las_compras_a_excel(): void
    {
        $admin = $this->admin();

        Compra::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => '2026-12-05',
            'proveedor' => 'Agroinsumos',
            'descripcion' => 'Alimento',
            'monto_total' => 250,
            'moneda' => 'USD',
            'tasa' => 1,
            'monto_usd' => 250,
        ]);

        $respuesta = $this->actingAs($admin)->get('/exportar/compras');

        $respuesta->assertOk();
        $respuesta->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_un_usuario_sin_dinero_no_exporta_compras(): void
    {
        $admin = $this->admin();
        $usuario = User::factory()->create([
            'inquilino_id' => $admin->inquilino_id,
            'rol' => 'usuario',
        ]);

        $this->actingAs($usuario)->get('/exportar/compras')->assertForbidden();
    }

    public function test_exporta_animales_y_leche(): void
    {
        $admin = $this->admin();
        Animal::factory()->create(['inquilino_id' => $admin->inquilino_id]);

        ProduccionTanque::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => now()->toDateString(),
            'turno' => 'manana',
            'litros' => 600,
            'vacas_ordenadas' => 50,
        ]);

        $this->actingAs($admin)->get('/exportar/animales')->assertOk();
        $this->actingAs($admin)->get('/exportar/leche-tanque')->assertOk();
    }

    public function test_un_tipo_desconocido_da_404(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/exportar/loquesea')->assertNotFound();
    }

    public function test_el_resumen_del_dia_sumalos_datos_y_ofrece_whatsapp(): void
    {
        $admin = $this->admin();

        ProduccionTanque::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => now()->toDateString(),
            'turno' => 'manana',
            'litros' => 640,
            'vacas_ordenadas' => 58,
        ]);
        Animal::factory()->create(['inquilino_id' => $admin->inquilino_id, 'estado' => 'activo']);

        $respuesta = $this->actingAs($admin)->get('/resumen');

        $respuesta->assertOk();
        $respuesta->assertSee('Resumen de la finca');
        $respuesta->assertSee('640 L');
        $respuesta->assertSee('https://wa.me/?text=', false);
    }

    public function test_el_resumen_en_texto_trae_lo_esencial(): void
    {
        $admin = $this->admin();

        ProduccionTanque::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => now()->toDateString(),
            'turno' => 'manana',
            'litros' => 500,
            'vacas_ordenadas' => 50,
        ]);

        $this->actingAs($admin);

        $resumen = app(ResumenDiario::class)->delDia();

        $this->assertStringContainsString('500 L', $resumen['texto']);
        $this->assertStringContainsString('10,00', $resumen['texto']); // 500/50
        $this->assertStringContainsString('pendiente de cobro', $resumen['texto']);
    }

    public function test_el_comando_manda_el_resumen_por_correo(): void
    {
        Mail::fake();

        $admin = $this->admin();
        ProduccionTanque::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => now()->toDateString(),
            'turno' => 'manana',
            'litros' => 300,
            'vacas_ordenadas' => 30,
        ]);

        $this->artisan('resumen:diario')
            ->expectsOutputToContain('Resúmenes enviados: 1')
            ->assertSuccessful();
    }

    public function test_la_app_es_instalable_y_tiene_pagina_sin_conexion(): void
    {
        $admin = $this->admin();

        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));

        $respuesta = $this->actingAs($admin)->get('/dashboard');

        $respuesta->assertOk();
        $respuesta->assertSee('manifest.webmanifest', false);
        $respuesta->assertSee('serviceWorker', false);
    }
}
