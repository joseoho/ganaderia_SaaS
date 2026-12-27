<?php

namespace Tests\Feature;

use App\Models\Inquilino;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Cambiar la contrasena cierra las sesiones abiertas de esa persona.
 *
 * Dos caminos: el administrador la cambia desde Usuarios, y la persona la
 * recupera por correo. En ambos casos: sesiones de la base borradas, token de
 * "recordarme" rotado, y una sesion con el hash viejo se cierra aunque el
 * driver de sesiones no sea la base (lo hace el middleware auth.session).
 */
class SesionesAlCambiarContrasenaTest extends TestCase
{
    use RefreshDatabase;

    private Inquilino $inquilino;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inquilino = Inquilino::factory()->create();
    }

    private function persona(string $rol, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'inquilino_id' => $this->inquilino->id,
            'rol' => $rol,
        ], $extra));
    }

    private function filaSesion(string $id, User $usuario): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $usuario->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'prueba',
            'payload' => '',
            'last_activity' => now()->getTimestamp(),
        ]);
    }

    public function test_cambiar_la_contrasena_desde_usuarios_borra_las_sesiones_de_esa_persona(): void
    {
        config(['session.driver' => 'database', 'session.table' => 'sessions']);

        $admin = $this->persona('administrador', ['password' => Hash::make('jefe-2026')]);
        $objetivo = $this->persona('usuario', [
            'email' => 'objetivo@finca.test',
            'password' => Hash::make('vieja-2026'),
            'remember_token' => 'token-viejo',
        ]);

        $this->filaSesion('sesion-vieja-del-objetivo', $objetivo);

        $this->actingAs($admin)
            ->put(route('usuarios.update', $objetivo), [
                'name' => $objetivo->name,
                'email' => $objetivo->email,
                'rol' => 'usuario',
                'password' => 'nueva-2026',
                'password_confirmation' => 'nueva-2026',
            ])
            ->assertRedirect(route('usuarios.index'));

        $objetivo->refresh();

        $this->assertTrue(Hash::check('nueva-2026', $objetivo->password));
        $this->assertNotSame('token-viejo', $objetivo->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-vieja-del-objetivo']);
    }

    public function test_una_sesion_con_el_hash_viejo_se_cierra_en_la_siguiente_peticion(): void
    {
        $usuario = $this->persona('usuario', ['email' => 'hash@finca.test']);

        // Entra y queda su huella de contrasena en la sesion (middleware auth.session).
        $this->actingAs($usuario)->get('/dashboard')->assertOk();

        // Le cambian la contrasena por fuera de esta sesion.
        $usuario->password = 'otra-clave-2026';
        $usuario->save();

        $respuesta = $this->get('/dashboard');

        $respuesta->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_recuperar_la_contrasena_por_correo_cierra_las_sesiones_abiertas(): void
    {
        config(['session.driver' => 'database', 'session.table' => 'sessions']);

        $usuario = $this->persona('usuario', [
            'email' => 'recupera@finca.test',
            'password' => Hash::make('olvidada-2026'),
            'remember_token' => 'token-viejo',
        ]);

        $this->filaSesion('sesion-vieja-por-correo', $usuario);

        $token = Password::createToken($usuario);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'recupera@finca.test',
            'password' => 'recuperada-2026',
            'password_confirmation' => 'recuperada-2026',
        ])->assertRedirect();

        $usuario->refresh();

        $this->assertTrue(Hash::check('recuperada-2026', $usuario->password));
        $this->assertNotSame('token-viejo', $usuario->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-vieja-por-correo']);
    }
}
