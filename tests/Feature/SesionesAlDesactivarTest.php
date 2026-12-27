<?php

namespace Tests\Feature;

use App\Models\Inquilino;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Desactivar a una persona tiene que cortar lo que ya tenia abierto.
 *
 * Antes, desactivarla solo le impedia volver a entrar: la sesion abierta seguia
 * sirviendo hasta que expirara. Ahora se cierra en la siguiente peticion
 * (middleware usuario-activo) y, si las sesiones viven en la base, se borran
 * al desactivar junto con el token de "recordarme".
 */
class SesionesAlDesactivarTest extends TestCase
{
    use RefreshDatabase;

    private Inquilino $inquilino;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inquilino = Inquilino::factory()->create();
    }

    private function persona(string $rol = 'usuario', array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'inquilino_id' => $this->inquilino->id,
            'rol' => $rol,
        ], $extra));
    }

    public function test_un_usuario_desactivado_pierde_la_sesion_abierta_en_la_siguiente_peticion(): void
    {
        $usuario = $this->persona();

        $this->actingAs($usuario)->get('/dashboard')->assertOk();

        // Lo desactivan mientras tiene la sesion abierta.
        $usuario->activo = false;
        $usuario->save();

        $respuesta = $this->get('/dashboard');

        $respuesta->assertRedirect(route('login'));
        $respuesta->assertSessionHasErrors('email');
        $this->assertStringContainsString('desactivada', (string) session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_un_usuario_desactivado_tampoco_entra_por_el_menu_de_administracion(): void
    {
        $usuario = $this->persona('administrador');

        $this->actingAs($usuario)->get('/usuarios')->assertOk();

        $usuario->activo = false;
        $usuario->save();

        $this->get('/usuarios')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_un_usuario_activo_sigue_entrando_normal(): void
    {
        $usuario = $this->persona();

        $this->actingAs($usuario)->get('/dashboard')->assertOk();
        $this->actingAs($usuario)->get('/animales')->assertOk();
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_desactivar_desde_el_panel_borra_sus_sesiones_y_su_recordarme(): void
    {
        config(['session.driver' => 'database', 'session.table' => 'sessions']);

        $admin = $this->persona('administrador', ['password' => Hash::make('jefe-2026')]);
        $objetivo = $this->persona('usuario', [
            'email' => 'objetivo@finca.test',
            'password' => Hash::make('persona-2026'),
        ]);
        $tokenAnterior = $objetivo->remember_token;

        DB::table('sessions')->insert([
            'id' => 'sesion-del-objetivo',
            'user_id' => $objetivo->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'prueba',
            'payload' => '',
            'last_activity' => now()->getTimestamp(),
        ]);

        $this->actingAs($admin)
            ->patch(route('usuarios.estado', $objetivo))
            ->assertRedirect();

        $objetivo->refresh();

        $this->assertFalse($objetivo->estaActivo());
        $this->assertNotSame($tokenAnterior, $objetivo->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-del-objetivo']);

        // Y ya no puede volver a iniciar sesion.
        $this->post('/logout');
        $this->post('/login', ['email' => 'objetivo@finca.test', 'password' => 'persona-2026'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_el_usuario_desactivado_no_puede_iniciar_sesion(): void
    {
        $this->persona('usuario', [
            'email' => 'fuera@finca.test',
            'password' => Hash::make('clave-2026'),
            'activo' => false,
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'fuera@finca.test',
            'password' => 'clave-2026',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
