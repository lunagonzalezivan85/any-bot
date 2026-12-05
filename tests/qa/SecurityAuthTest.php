<?php

use App\Libraries\LoginThrottle;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

/**
 * SEC-1 — Auth, sesiones, cookies, CSRF y cabeceras (docs/PLAN_SEGURIDAD_PARALELO.md).
 *
 * @internal
 */
final class SecurityAuthTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const AJAX = ['X-Requested-With' => 'XMLHttpRequest'];

    /** @var array<string, mixed> */
    private array $agente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->agente = (new UserModel())->where('email', 'agente@alfa.local')->first();
        LoginThrottle::clear($this->ip());
    }

    protected function tearDown(): void
    {
        LoginThrottle::clear($this->ip());
        (new UserModel())->update($this->agente['id'], ['activo' => 1]);
        session()->destroy();
        parent::tearDown();
    }

    public function testLoginBlocksAfterFiveFailuresAndSuccessResetsCounter(): void
    {
        // 4 fallos + login correcto → contador limpio.
        for ($i = 0; $i < LoginThrottle::MAX_FAILURES - 1; $i++) {
            $this->login('agente@alfa.local', 'Incorrecta1!');
        }
        $this->login('agente@alfa.local', 'Admin123!')->assertRedirectTo(site_url('dashboard'));
        $this->assertFalse(LoginThrottle::blocked($this->ip()));
        session()->destroy();

        // 5 fallos (mezclando email inexistente) → la contraseña correcta ya no entra.
        for ($i = 0; $i < LoginThrottle::MAX_FAILURES; $i++) {
            $this->login($i % 2 ? 'nadie@nowhere.test' : 'agente@alfa.local', 'Incorrecta1!');
        }
        $this->assertTrue(LoginThrottle::blocked($this->ip()));
        $this->login('agente@alfa.local', 'Admin123!')->assertRedirect();
        $this->assertNull(session()->get('user_id'));
        $this->assertStringContainsString('Demasiados intentos', (string) session()->getFlashdata('error'));
    }

    public function testUnknownEmailAndWrongPasswordGiveSameMessage(): void
    {
        $this->login('nadie@nowhere.test', 'Incorrecta1!');
        $unknown = session()->getFlashdata('error');
        $this->login('agente@alfa.local', 'Incorrecta1!');
        $this->assertSame($unknown, session()->getFlashdata('error'));
        $this->assertSame('Credenciales inválidas o usuario inactivo.', $unknown);
    }

    public function testDeactivatedOrTamperedSessionIsRevoked(): void
    {
        $session = $this->session();
        $this->withSession($session)->get('/dashboard')->assertStatus(200);

        // Rol o tenant alterados en la sesión → fuera.
        $this->withSession(['rol' => 'tenant_admin'] + $session)->withHeaders(self::AJAX)->get('/dashboard')->assertStatus(401);
        $this->withSession(['tenant_id' => (int) $session['tenant_id'] + 1] + $session)->withHeaders(self::AJAX)->get('/dashboard')->assertStatus(401);

        // Usuario desactivado por su admin → pierde la sesión en la siguiente petición.
        (new UserModel())->update($this->agente['id'], ['activo' => 0]);
        $this->withSession($session)->withHeaders([])->get('/dashboard')->assertRedirectTo(site_url('login'));
        $this->assertNull(session()->get('user_id'));
    }

    public function testLogoutOnlyByPostWithCsrf(): void
    {
        $this->expectNotToPerformAssertions();
        try {
            $this->withSession($this->session())->get('/logout');
            $this->fail('GET /logout no debe existir');
        } catch (PageNotFoundException) {
        }

        try {
            $status = $this->withSession($this->session())->post('/logout')->response()->getStatusCode();
            if ($status !== 403) {
                $this->fail('POST /logout sin CSRF debe rechazarse');
            }
        } catch (SecurityException) {
        }
    }

    public function testLogoutWithCsrfEndsSession(): void
    {
        $this->withSession($this->session())->post('/logout', [csrf_token() => csrf_hash()])->assertRedirectTo(site_url('login'));
        $this->assertNull(session()->get('user_id'));
    }

    public function testSecurityHeadersAndCookieFlags(): void
    {
        $res = $this->get('/login');
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('Referrer-Policy', 'same-origin');

        $cookie = config('Cookie');
        $this->assertTrue($cookie->httponly);
        $this->assertSame('Lax', $cookie->samesite);
        $this->assertSame(ENVIRONMENT === 'production', $cookie->secure);
        $this->assertTrue(config('Security')->regenerate);
    }

    public function testClientIpTrustsCloudflareHeaderOnlyFromTrustedProxies(): void
    {
        $this->assertSame('198.51.100.7', $this->ipFrom('127.0.0.1'), 'cloudflared en loopback');
        $this->assertSame('198.51.100.7', $this->ipFrom('172.70.1.2'), 'rango de Cloudflare');
        $this->assertSame('203.0.113.5', $this->ipFrom('203.0.113.5'), 'un cliente directo no puede falsear su IP');
    }

    private function login(string $email, string $password)
    {
        return $this->withSession([])->post('/login', [csrf_token() => csrf_hash(), 'email' => $email, 'password' => $password]);
    }

    /**
     * @return array<string, mixed>
     */
    private function session(): array
    {
        return [
            'user_id'   => (int) $this->agente['id'],
            'tenant_id' => (int) $this->agente['tenant_id'],
            'rol'       => $this->agente['rol'],
            'nombre'    => $this->agente['nombre'],
            'email'     => $this->agente['email'],
        ];
    }

    private function ip(): string
    {
        return Services::request()->getIPAddress();
    }

    private function ipFrom(string $remoteAddr): string
    {
        $server = $_SERVER;
        try {
            $_SERVER['REMOTE_ADDR']           = $remoteAddr;
            $_SERVER['HTTP_CF_CONNECTING_IP'] = '198.51.100.7';
            Services::resetSingle('superglobals');

            return Services::incomingrequest(null, false)->getIPAddress();
        } finally {
            $_SERVER = $server;
            Services::resetSingle('superglobals');
        }
    }
}
