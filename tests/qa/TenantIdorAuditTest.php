<?php

use App\Libraries\CsvHandler;
use App\Libraries\TenantContext;
use App\Models\ProspectModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * SEC-2 — Barrido IDOR: TODAS las rutas con id numérico, ejecutadas por el admin de Alfa contra registros de Beta.
 * Ninguna puede leer (GET no responde 200) ni tocar (fila idéntica, sin actividades ni prospectos nuevos) datos ajenos.
 * Si alguien agrega una ruta con (:num) y no la mapea aquí, testEveryNumericRouteIsCovered falla.
 *
 * @internal
 */
final class TenantIdorAuditTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const MARKER = 'SEC2-BETA-SECRETO';
    private const PWN    = 'SEC2-PWN';

    /** Ruta → tabla del registro de Beta que recibe como id. */
    private const ROUTES = [
        'get chat/prospect/([0-9]+)'                 => 'prospects',
        'get prospects/show/([0-9]+)'                => 'prospects',
        'get prospects/edit/([0-9]+)'                => 'prospects',
        'get quotes/([0-9]+)'                        => 'quotes',
        'get tickets/([0-9]+)'                       => 'tickets',
        'get search/([0-9]+)/status'                 => 'searches',
        'get findings/([0-9]+)'                      => 'findings',
        'get superadmin/tenants/([0-9]+)/edit'       => 'tenants',
        'get superadmin/plans/([0-9]+)/edit'         => 'plans',
        'post agents/([0-9]+)'                       => 'ai_agents',
        'post agents/([0-9]+)/toggle'                => 'ai_agents',
        'post agents/([0-9]+)/delete'                => 'ai_agents',
        'post catalog/([0-9]+)'                      => 'products',
        'post catalog/([0-9]+)/toggle'               => 'products',
        'post catalog/([0-9]+)/delete'               => 'products',
        'post knowledge/([0-9]+)/approve'            => 'knowledge_docs',
        'post knowledge/([0-9]+)/delete'             => 'knowledge_docs',
        'post config/agents/([0-9]+)/toggle'         => 'users',
        'post config/tags/([0-9]+)/delete'           => 'tags',
        'post config/templates/([0-9]+)'             => 'wa_templates',
        'post config/templates/([0-9]+)/delete'      => 'wa_templates',
        'post config/directories/([0-9]+)/toggle'    => 'directories',
        'post prospects/update/([0-9]+)'             => 'prospects',
        'post prospects/delete/([0-9]+)'             => 'prospects',
        'post prospects/stage/([0-9]+)'              => 'prospects',
        'post prospects/assign/([0-9]+)'             => 'prospects',
        'post prospects/tags/([0-9]+)'               => 'prospects',
        'post prospects/note/([0-9]+)'               => 'prospects',
        'post quotes/([0-9]+)/estado'                => 'quotes',
        'post quotes/([0-9]+)/send'                  => 'quotes',
        'post tickets/([0-9]+)'                      => 'tickets',
        'post handoff/([0-9]+)/toggle'               => 'prospects',
        'post findings/([0-9]+)/convert'             => 'findings',
        'post superadmin/tenants/([0-9]+)/update'    => 'tenants',
        'post superadmin/tenants/([0-9]+)/toggle'    => 'tenants',
        'post superadmin/tenants/([0-9]+)/delete'    => 'tenants',
        'post superadmin/plans/([0-9]+)/update'      => 'plans',
        'post superadmin/plans/([0-9]+)/delete'      => 'plans',
    ];

    /** Campos plausibles para cualquier formulario: si un endpoint se dejara engañar, cambiaría la fila. */
    private const PAYLOAD = [
        'nombre' => self::PWN, 'asunto' => self::PWN, 'titulo' => self::PWN, 'cuerpo' => self::PWN, 'nota' => self::PWN,
        'detalle' => self::PWN, 'contenido' => self::PWN, 'system_prompt' => self::PWN, 'descripcion' => self::PWN,
        'estado' => 'resuelto', 'etapa' => 'Ganado', 'prioridad' => 'urgente', 'precio' => '1', 'moneda' => 'USD',
        'sku' => 'SEC2PWN', 'telefono' => '+5491100000000', 'email' => 'pwn@sec2.test', 'assigned_to' => '',
        'tag_ids' => [], 'model' => 'x', 'provider' => 'ollama', 'rol' => 'ventas', 'max_descuento_pct' => '0',
        'categoria' => 'saludo', 'url_base' => 'https://sec2.test', 'max_prospectos' => '1', 'plan_id' => '1',
    ];

    /** @var array<string, int> */
    private array $beta = [];

    private array $alfaAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alfaAdmin = (new UserModel())->where('email', 'admin@alfa.local')->first();
        $betaTenant      = db_connect()->table('tenants')->where('nombre', 'Agencia Demo Beta')->get()->getRowArray();
        $t               = (int) $betaTenant['id'];
        $now             = date('Y-m-d H:i:s');
        $ins             = static fn (string $table, array $row): int => (int) (db_connect()->table($table)->insert($row + ['created_at' => $now]) ? db_connect()->insertID() : 0);

        $this->beta = ['tenants' => $t, 'plans' => (int) $betaTenant['plan_id']];
        $betaUser   = (new UserModel())->where('email', 'admin@beta.local')->first();

        $this->beta['prospects']      = $ins('prospects', ['tenant_id' => $t, 'nombre' => self::MARKER, 'telefono' => '+5491177770000', 'etapa' => 'Nuevo']);
        $this->beta['quotes']         = $ins('quotes', ['tenant_id' => $t, 'prospect_id' => $this->beta['prospects'], 'items_json' => '[]', 'estado' => 'borrador']);
        $this->beta['tickets']        = $ins('tickets', ['tenant_id' => $t, 'prospect_id' => $this->beta['prospects'], 'asunto' => self::MARKER]);
        $this->beta['searches']       = $ins('searches', ['tenant_id' => $t, 'user_id' => (int) $betaUser['id'], 'rubro' => self::MARKER, 'zona' => 'x', 'fuentes' => '[]']);
        $this->beta['findings']       = $ins('findings', ['tenant_id' => $t, 'search_id' => $this->beta['searches'], 'nombre' => self::MARKER, 'fuente' => 'web']);
        $this->beta['ai_agents']      = $ins('ai_agents', ['tenant_id' => $t, 'nombre' => self::MARKER, 'model' => 'llama3.2', 'system_prompt' => self::MARKER]);
        $this->beta['products']       = $ins('products', ['tenant_id' => $t, 'nombre' => self::MARKER, 'sku' => 'SEC2-BETA']);
        $this->beta['knowledge_docs'] = $ins('knowledge_docs', ['tenant_id' => $t, 'titulo' => self::MARKER, 'estado' => 'borrador']);
        $this->beta['users']          = $ins('users', ['tenant_id' => $t, 'nombre' => self::MARKER, 'email' => 'sec2-agente@beta.test', 'password' => 'x', 'rol' => 'agente', 'activo' => 1]);
        $this->beta['tags']           = $ins('tags', ['tenant_id' => $t, 'nombre' => self::MARKER]);
        $this->beta['wa_templates']   = $ins('wa_templates', ['tenant_id' => $t, 'nombre' => self::MARKER, 'cuerpo' => self::MARKER]);
        $this->beta['directories']    = $ins('directories', ['tenant_id' => $t, 'nombre' => self::MARKER, 'url_base' => 'https://beta.test']);
    }

    protected function tearDown(): void
    {
        $db  = db_connect();
        $pid = $this->beta['prospects'] ?? 0;
        foreach (['activities', 'quotes', 'tickets', 'wa_messages', 'prospect_tag'] as $table) {
            $db->table($table)->where('prospect_id', $pid)->delete();
        }
        $db->table('findings')->where('nombre', self::MARKER)->delete();
        foreach (['prospects', 'searches', 'ai_agents', 'products', 'knowledge_docs', 'users', 'tags', 'wa_templates', 'directories'] as $table) {
            $db->table($table)->where('id', $this->beta[$table] ?? 0)->delete();
        }
        $db->table('prospects')->whereIn('nombre', [self::MARKER, self::PWN])->delete();
        TenantContext::clear();
        session()->destroy();
        parent::tearDown();
    }

    public function testEveryNumericRouteIsCovered(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();
        $missing = [];
        foreach (['get', 'post'] as $verb) {
            foreach (array_keys($routes->getRoutes($verb)) as $from) {
                if (str_contains($from, '([0-9]+)') && ! isset(self::ROUTES["{$verb} {$from}"])) {
                    $missing[] = "{$verb} {$from}";
                }
            }
        }
        $this->assertSame([], $missing, 'Rutas con id sin cobertura IDOR: agrégalas a ROUTES');
    }

    public function testForTenantFailsClosedWithoutTenant(): void
    {
        TenantContext::clear();
        $this->expectException(RuntimeException::class);
        (new ProspectModel())->forTenant()->findAll();
    }

    public function testCsvExportNeutralizesFormulas(): void
    {
        $alfa = (int) $this->alfaAdmin['tenant_id'];
        $id   = (int) (new ProspectModel())->insert(['tenant_id' => $alfa, 'nombre' => '=HYPERLINK("http://evil.test","SEC2")', 'telefono' => '+5491166660000', 'etapa' => 'Nuevo', 'notas' => '@SUM(1+1)']);
        try {
            $csv = (new CsvHandler())->exportToCsv($alfa, ['q' => 'SEC2']);
            $this->assertStringContainsString('"\'=HYPERLINK(""http://evil.test"",""SEC2"")"', $csv);
            $this->assertStringContainsString(",+5491166660000,", $csv, 'los teléfonos no se tocan');
            $this->assertStringContainsString(",'@SUM(1+1),", $csv);
        } finally {
            (new ProspectModel())->delete($id, true);
        }
    }

    public function testNoRouteReadsOrTouchesAnotherTenantsRecords(): void
    {
        $db      = db_connect();
        $session = [
            'user_id' => (int) $this->alfaAdmin['id'], 'tenant_id' => (int) $this->alfaAdmin['tenant_id'],
            'rol'     => 'tenant_admin', 'nombre' => $this->alfaAdmin['nombre'], 'email' => $this->alfaAdmin['email'],
        ];
        $row         = fn (string $table) => $db->table($table)->where('id', $this->beta[$table])->get()->getRowArray();
        $activities  = fn () => $db->table('activities')->where('prospect_id', $this->beta['prospects'])->countAllResults();
        $alfaLeaks   = fn () => $db->table('prospects')->where('tenant_id', $session['tenant_id'])->whereIn('nombre', [self::MARKER, self::PWN])->countAllResults();
        $leaks       = [];

        foreach (self::ROUTES as $key => $table) {
            [$verb, $from] = explode(' ', $key, 2);
            $url           = '/' . str_replace('([0-9]+)', (string) $this->beta[$table], $from);
            $before        = [$row($table), $activities(), $alfaLeaks()];

            try {
                $res = $verb === 'get'
                    ? $this->withSession($session)->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->get($url)
                    : $this->withSession($session)->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->post($url, [csrf_token() => csrf_hash()] + self::PAYLOAD);
                $status = $res->response()->getStatusCode();
                $body   = (string) $res->response()->getBody();
            } catch (PageNotFoundException) {
                $status = 404;
                $body   = '';
            }

            if ($verb === 'get' && ($status === 200 || str_contains($body, self::MARKER))) {
                $leaks[] = "{$key} → GET {$status}" . (str_contains($body, self::MARKER) ? ' con datos de Beta' : '');
            }
            if ($verb === 'post' && $status >= 200 && $status < 300 && (json_decode($body, true)['ok'] ?? false)) {
                $leaks[] = "{$key} → POST {$status} ok:true";
            }
            if ([$row($table), $activities(), $alfaLeaks()] !== $before) {
                $leaks[] = "{$key} → modificó datos de Beta";
            }
        }

        $this->assertSame([], $leaks, 'IDOR entre tenants');
    }
}
