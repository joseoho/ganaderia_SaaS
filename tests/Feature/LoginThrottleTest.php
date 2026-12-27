<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Limite de intentos en el inicio de sesion.
 *
 * El trait AuthenticatesUsers de Laravel UI ya trae ThrottlesLogins (5 fallos
 * por minuto por correo + IP). Estas pruebas lo dejan fijado: si alguien cambia
 * el limite, el mensaje o el reinicio tras entrar bien, aqui se cae.
 */
class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = User::factory()->create([
            'email' => 'dueno@finca.test',
            'password' => Hash::make('secreto-123'),
            'rol' => 'administrador',
        ]);

        RateLimiter::clear($this->llave('dueno@finca.test'));
    }

    private function llave(string $email): string
    {
        return Str::transliterate(Str::lower($email).'|127.0.0.1');
    }

    private function intentar(string $email, string $password)
    {
        return $this->from('/login')->post('/login', [
            'email' => $email,
            'password' => $password,
        ]);
    }

    public function test_cinco_fallos_bloquean_el_sexto_intento(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->intentar('dueno@finca.test', 'mala')->assertSessionHasErrors('email');
        }

        $this->assertGuest();

        $sexto = $this->intentar('dueno@finca.test', 'mala');
        $sexto->assertSessionHasErrors('email');

        $mensaje = session('errors')->first('email');
        $this->assertStringContainsString('Demasiados intentos fallidos', (string) $mensaje);
        $this->assertGuest();
    }

    public function test_el_bloqueo_se_libera_al_pasar_el_minuto(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->intentar('dueno@finca.test', 'mala');
        }

        $this->travel(61)->seconds();

        $this->intentar('dueno@finca.test', 'secreto-123')->assertRedirect();
        $this->assertAuthenticatedAs($this->usuario);
    }

    public function test_un_inicio_correcto_limpia_los_intentos(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->intentar('dueno@finca.test', 'mala');
        }

        $this->intentar('dueno@finca.test', 'secreto-123')->assertRedirect();

        $this->assertAuthenticatedAs($this->usuario);
        $this->assertSame(0, RateLimiter::attempts($this->llave('dueno@finca.test')));
    }

    public function test_otro_correo_no_queda_bloqueado(): void
    {
        User::factory()->create([
            'email' => 'otro@finca.test',
            'password' => Hash::make('otra-clave-456'),
            'rol' => 'administrador',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->intentar('dueno@finca.test', 'mala');
        }

        $this->intentar('otro@finca.test', 'otra-clave-456')->assertRedirect();
        $this->assertAuthenticated();
    }
}
