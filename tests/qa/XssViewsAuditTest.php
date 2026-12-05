<?php

use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * SEC-3 — XSS en vistas: escaneo estático de todos los `<?= … ?>`, enlaces externos solo http(s) y CSP.
 *
 * @internal
 */
final class XssViewsAuditTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    /** Lo que puede ir en un `<?=` sin esc(): ya escapa, es un número/URL interna o es estructura de la vista. */
    private const SAFE = '/^(esc\(|nl2br\(esc\(|ui_(badge|date|url)\(|site_url\(|base_url\(|csrf_(field|hash|token)\(\)|\(int\)|\(float\)|number_format\(|count\(|date\(|view_cell\(|\$this->|json_encode\(.*JSON_HEX_TAG)/s';

    /** Variables locales revisadas a mano: se escapan al asignarse o son enteros/ids. */
    private const REVIEWED = [
        'agents/_agent_form.php'   => ['$prefix', '$num', '$val('],
        'agents/_product_form.php' => ['$prefix', '$val('],
        'tickets/_fields.php'      => ['$prefix'],
        'config/tags.php'          => ['$color'],
        'config/directories.php'   => ['$dir[\'selectores\'] ? \'<code>\' . esc('],
        'quotes/show.php'          => ['in_array($st, [\'aceptada\', \'pagada\'], true) ? \'onsubmit='],
    ];

    public function testEveryEchoIsEscapedOrReviewed(): void
    {
        $dir    = APPPATH . 'Views/';
        $unsafe = [];
        $files  = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($dir)));
            if (! str_ends_with($rel, '.php') || str_starts_with($rel, 'errors/') || $rel === 'welcome_message.php') {
                continue;
            }
            preg_match_all('/<\?=\s*(.*?)\s*;?\s*\?>/s', file_get_contents($file->getPathname()), $m);
            foreach ($m[1] as $expr) {
                $reviewed = array_filter(self::REVIEWED[$rel] ?? [], static fn ($ok) => str_starts_with($expr, $ok));
                if (! $this->safe($expr) && $reviewed === []) {
                    $unsafe[] = "{$rel}: <?= {$expr} ?>";
                }
            }
        }
        $this->assertSame([], $unsafe, 'Salida sin escapar en vistas: usa esc() / ui_url() o revísala');
    }

    /** Seguro si escapa/es interno, o es un ternario cuyas dos ramas son literales o seguras. */
    private function safe(string $expr): bool
    {
        if (preg_match(self::SAFE, $expr)) {
            return true;
        }
        $q = strpos($expr, ' ? ');
        $c = strrpos($expr, ' : ');
        if ($q === false || $c === false || $c < $q) {
            return false;
        }
        foreach ([substr($expr, $q + 3, $c - $q - 3), substr($expr, $c + 3)] as $branch) {
            if (! preg_match("/^'[^']*'$/", $branch) && ! preg_match(self::SAFE, $branch)) {
                return false;
            }
        }

        return true;
    }

    public function testExternalLinksGoThroughUiUrl(): void
    {
        $hits = [];
        foreach (glob(APPPATH . 'Views/{,*/,*/*/}*.php', GLOB_BRACE) as $file) {
            if (preg_match('/href="<\?=\s*esc\(/', file_get_contents($file))) {
                $hits[] = $file;
            }
        }
        $this->assertSame([], $hits, 'href con esc(): una URL "javascript:" sobrevive al escapado; usa ui_url()');
    }

    public function testUiUrlOnlyAllowsHttp(): void
    {
        helper('ui');
        foreach (['javascript:alert(1)', ' JaVaScRiPt:alert(1)', 'data:text/html,<script>', 'vbscript:x', '//evil.test', ''] as $bad) {
            $this->assertSame('#', ui_url($bad), $bad);
        }
        $this->assertSame('https://ok.test/?a=1&amp;b=&quot;x&quot;', ui_url('https://ok.test/?a=1&b="x"'));
        $this->assertSame('HTTP://ok.test', ui_url('HTTP://ok.test'));
    }

    public function testScrapedJavascriptLinksRenderInert(): void
    {
        $admin  = (new UserModel())->where('email', 'admin@alfa.local')->first();
        $tenant = (int) $admin['tenant_id'];
        $db     = db_connect();
        $db->table('searches')->insert(['tenant_id' => $tenant, 'user_id' => (int) $admin['id'], 'rubro' => 'SEC3', 'zona' => 'x', 'fuentes' => '[]', 'created_at' => date('Y-m-d H:i:s')]);
        $search = (int) $db->insertID();
        $db->table('findings')->insert([
            'tenant_id' => $tenant, 'search_id' => $search, 'nombre' => 'SEC3 <img src=x onerror=alert(1)>', 'fuente' => 'web',
            'web'       => 'javascript:alert(1)', 'fuente_url' => 'javascript:alert(2)', 'sociales' => json_encode(['facebook' => 'javascript:alert(3)']),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $finding = (int) $db->insertID();

        try {
            $session = ['user_id' => (int) $admin['id'], 'tenant_id' => $tenant, 'rol' => 'tenant_admin', 'nombre' => $admin['nombre'], 'email' => $admin['email']];
            foreach (["/findings/{$finding}", "/findings?search_id={$search}"] as $url) {
                $html = (string) $this->withSession($session)->get($url)->response()->getBody();
                $this->assertStringContainsString('SEC3 &lt;img', $html, $url);
                $this->assertStringNotContainsString('href="javascript:', $html, $url);
                $this->assertStringNotContainsString('<img src=x', $html, $url);
            }
        } finally {
            $db->table('findings')->where('id', $finding)->delete();
            $db->table('searches')->where('id', $search)->delete();
            session()->destroy();
        }
    }

    public function testCspHeaderOutsideDevelopment(): void
    {
        $this->assertTrue(config('App')->CSPEnabled, 'CSP activa en testing/producción');
        $response = $this->get('/login')->response();
        $response->getCSP()->finalize($response); // en producción lo hace Response::send()
        $csp = $response->getHeaderLine('Content-Security-Policy');
        foreach (["default-src 'self'", "script-src 'self' 'unsafe-inline'", "object-src 'none'", "base-uri 'self'", "form-action 'self'", "frame-ancestors 'self'", "connect-src 'self'"] as $directive) {
            $this->assertStringContainsString($directive, $csp);
        }
    }
}
