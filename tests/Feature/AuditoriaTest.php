<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Auditoria;
use App\Models\Compra;
use App\Models\Inquilino;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Bitacora de cambios: quien creo, cambio o borro cada registro.
 *
 * Se llena sola desde el trait Auditable. Solo la ve el administrador de la
 * finca (permiso auditoria.ver) y cada finca ve unicamente su historia.
 */
class AuditoriaTest extends TestCase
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

    public function test_crear_actualizar_y_eliminar_quedan_en_la_bitacora(): void
    {
        $this->actingAs($this->admin);

        $compra = Compra::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'proveedor' => 'Proveedor Auditado',
            'monto_total' => 100,
            'monto_usd' => 100,
            'moneda' => 'USD',
            'tasa' => 1,
        ]);

        $creado = Auditoria::query()
            ->where('modelo', 'Compra')
            ->where('modelo_id', $compra->id)
            ->where('accion', 'creado')
            ->first();

        $this->assertNotNull($creado);
        $this->assertSame($this->admin->id, $creado->usuario_id);
        $this->assertSame($this->admin->name, $creado->usuario_nombre);
        $this->assertSame('Proveedor Auditado', $creado->descripcion);
        $this->assertSame($this->inquilino->id, $creado->inquilino_id);

        $compra->update(['monto_total' => 250]);

        $actualizado = Auditoria::query()
            ->where('modelo', 'Compra')
            ->where('modelo_id', $compra->id)
            ->where('accion', 'actualizado')
            ->first();

        $this->assertNotNull($actualizado);
        $this->assertArrayHasKey('monto_total', $actualizado->cambios);
        $this->assertSame(100.0, (float) $actualizado->cambios['monto_total']['antes']);
        $this->assertSame(250.0, (float) $actualizado->cambios['monto_total']['despues']);

        $compra->delete();

        $this->assertDatabaseHas('auditorias', [
            'modelo' => 'Compra',
            'modelo_id' => $compra->id,
            'accion' => 'eliminado',
            'inquilino_id' => $this->inquilino->id,
        ]);
    }

    public function test_la_contrasena_no_se_guarda_en_la_bitacora(): void
    {
        $usuario = User::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'rol' => 'usuario',
            'password' => Hash::make('secreta-2026'),
        ]);

        $creado = Auditoria::query()
            ->where('modelo', 'User')
            ->where('modelo_id', $usuario->id)
            ->where('accion', 'creado')
            ->firstOrFail();

        $jsonCreado = (string) json_encode($creado->cambios);
        $this->assertStringNotContainsString((string) $usuario->password, $jsonCreado);
        $this->assertStringNotContainsString('secreta-2026', $jsonCreado);
        $this->assertSame('[oculta]', $creado->cambios['password']);

        $usuario->update(['password' => 'otra-clave-2026']);

        $cambio = Auditoria::query()
            ->where('modelo', 'User')
            ->where('modelo_id', $usuario->id)
            ->where('accion', 'actualizado')
            ->orderByDesc('id')
            ->firstOrFail();

        $this->assertSame('[cambiada]', $cambio->cambios['password']['despues']);
        $this->assertStringNotContainsString((string) $usuario->password, (string) json_encode($cambio->cambios));
    }

    public function test_el_administrador_ve_la_bitacora_y_su_enlace_en_el_menu(): void
    {
        $this->actingAs($this->admin);

        Compra::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'proveedor' => 'Proveedor Visible',
            'monto_total' => 100,
            'monto_usd' => 100,
            'moneda' => 'USD',
            'tasa' => 1,
        ]);

        $html = $this->actingAs($this->admin)->get('/auditoria')->assertOk()->getContent();

        $this->assertStringContainsString('Proveedor Visible', $html);
        $this->assertStringContainsString(route('auditoria.index'), $html);

        $panel = $this->actingAs($this->admin)->get('/dashboard')->getContent();
        $this->assertStringContainsString(route('auditoria.index'), $panel);
    }

    public function test_el_usuario_de_campo_no_tiene_acceso_a_la_bitacora(): void
    {
        $usuario = User::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'rol' => 'usuario',
        ]);

        $this->actingAs($usuario)->get('/auditoria')->assertForbidden();

        $panel = $this->actingAs($usuario)->get('/dashboard')->assertOk()->getContent();
        $this->assertStringNotContainsString(route('auditoria.index'), $panel);
    }

    public function test_cada_finca_ve_solo_su_propia_bitacora(): void
    {
        $otra = Inquilino::factory()->create();
        $ajeno = User::factory()->create([
            'inquilino_id' => $otra->id,
            'rol' => 'administrador',
        ]);

        $this->actingAs($ajeno);
        Compra::factory()->create([
            'inquilino_id' => $otra->id,
            'proveedor' => 'Secreto Ajeno',
            'monto_total' => 100,
            'monto_usd' => 100,
            'moneda' => 'USD',
            'tasa' => 1,
        ]);

        $html = $this->actingAs($this->admin)->get('/auditoria')->assertOk()->getContent();

        $this->assertStringNotContainsString('Secreto Ajeno', $html);
    }

    public function test_filtra_por_accion_y_por_modulo(): void
    {
        $this->actingAs($this->admin);

        Compra::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'proveedor' => 'Compra Filtro',
            'monto_total' => 100,
            'monto_usd' => 100,
            'moneda' => 'USD',
            'tasa' => 1,
        ]);

        $animal = Animal::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'codigo_interno' => 'AUD-001',
            'estado' => 'activo',
        ]);
        $animal->delete();

        $html = $this->actingAs($this->admin)
            ->get('/auditoria?accion=eliminado&modelo=Animal')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('AUD-001', $html);
        $this->assertStringNotContainsString('Compra Filtro', $html);
    }
}
