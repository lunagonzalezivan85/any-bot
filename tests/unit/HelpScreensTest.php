<?php

use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Botón "?" de ayuda: toda pantalla (GET que devuelve HTML) tiene su explicación en Config\Help.
 *
 * @internal
 */
final class HelpScreensTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    /** GET que no son pantallas: JSON, descargas, login y la demo del template. */
    private const NOT_SCREENS = [
        '/', 'login', 'demo', 'search/*/status', 'chat/session/status', 'chat/unread',
        'notifications/unread', 'prospects/export',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        helper('ui');
    }

    public function testEveryScreenHasHelp(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();
        $missing = [];
        $checked = [];

        foreach (array_keys($routes->getRoutes('GET')) as $pattern) {
            $path = preg_replace('#\(\[0-9\]\+\)|\(:num\)|\(\\\\d\+\)#', '*', (string) $pattern);
            if (in_array($path, self::NOT_SCREENS, true) || str_starts_with($path, '_') || str_contains($path, '(')) {
                continue;
            }
            $checked[] = $path;
            $help      = ui_help(str_replace('*', '1', $path));
            if ($help === null || $help['titulo'] === '' || $help['para_que'] === '' || $help['pasos'] === []) {
                $missing[] = $path;
            }
        }

        $this->assertGreaterThan(25, count($checked), 'No se leyeron las rutas: ' . implode(', ', $checked));
        $this->assertSame([], $missing, 'Pantallas sin ayuda en app/Config/Help.php');
    }

    public function testLookupUsesMostSpecificEntry(): void
    {
        $this->assertSame('Ficha del prospecto', ui_help('prospects/show/42')['titulo']);
        $this->assertSame('Detalle de la cotización', ui_help('quotes/7')['titulo']);
        $this->assertSame('Nueva cotización', ui_help('quotes/new')['titulo']);
        $this->assertSame('Editar tenant', ui_help('/superadmin/tenants/3/edit')['titulo']);
        $this->assertSame('Conversación de WhatsApp', ui_help('chat/prospect/5')['titulo']);
        $this->assertSame('API Keys de IA', ui_help('agents/keys')['titulo']);
        $this->assertNull(ui_help('login'));
    }

    public function testButtonAndModalRenderOnScreens(): void
    {
        $user    = (new UserModel())->where('email', 'admin@alfa.local')->first();
        $session = ['user_id' => (int) $user['id'], 'tenant_id' => (int) $user['tenant_id'], 'rol' => $user['rol'], 'nombre' => $user['nombre']];

        $res = $this->withSession($session)->get('/search');
        $res->assertStatus(200);
        $res->assertSee('data-bs-target="#arm-help-modal"', null);
        $res->assertSee('Buscador de negocios');
        $res->assertSee('¿Para qué sirve?');
    }
}
