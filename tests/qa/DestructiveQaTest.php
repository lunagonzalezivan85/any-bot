<?php

use App\Controllers\Chat;
use App\Libraries\CsvHandler;
use App\Libraries\TenantContext;
use App\Libraries\WaClient;
use App\Models\DirectoryModel;
use App\Models\FindingModel;
use App\Models\PlanModel;
use App\Models\ProspectModel;
use App\Models\SearchModel;
use App\Models\TagModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use App\Models\WaMessageModel;
use App\Models\WaTemplateModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * TSK-23: Destructive QA suite (IDOR/tenant isolation, plan limits, phone dedupe, RBAC, CSRF, offline WA).
 *
 * @internal
 */
final class DestructiveQaTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    /** @var array<string, mixed> */
    private array $alfaAdmin;

    /** @var array<string, mixed> */
    private array $alfaAgent;

    /** @var array<string, mixed> */
    private array $betaAdmin;

    /** @var list<int> */
    private array $cleanupProspects = [];

    /** @var list<int> */
    private array $cleanupFindings = [];

    /** @var list<int> */
    private array $cleanupSearches = [];

    /** @var list<int> */
    private array $cleanupTags = [];

    /** @var list<int> */
    private array $cleanupTemplates = [];

    /** @var list<int> */
    private array $cleanupDirectories = [];

    /** @var list<int> */
    private array $cleanupUsers = [];

    /** @var array<int, array<string, int>> */
    private array $restorePlans = [];

    protected function setUp(): void
    {
        parent::setUp();

        $users           = new UserModel();
        $this->alfaAdmin = $users->where('email', 'admin@alfa.local')->first();
        $this->alfaAgent = $users->where('email', 'agente@alfa.local')->first();
        $this->betaAdmin = $users->where('email', 'admin@beta.local')->first();

        $this->assertNotNull($this->alfaAdmin);
        $this->assertNotNull($this->alfaAgent);
        $this->assertNotNull($this->betaAdmin);
    }

    protected function tearDown(): void
    {
        Chat::setWaClient(null);

        foreach ($this->cleanupProspects as $id) {
            (new ProspectModel())->delete($id, true);
        }
        foreach ($this->cleanupFindings as $id) {
            (new FindingModel())->delete($id);
        }
        foreach ($this->cleanupSearches as $id) {
            (new SearchModel())->delete($id);
        }
        foreach ($this->cleanupTags as $id) {
            (new TagModel())->delete($id);
        }
        foreach ($this->cleanupTemplates as $id) {
            (new WaTemplateModel())->delete($id);
        }
        foreach ($this->cleanupDirectories as $id) {
            (new DirectoryModel())->delete($id);
        }
        foreach ($this->cleanupUsers as $id) {
            (new UserModel())->delete($id);
        }
        foreach ($this->restorePlans as $planId => $values) {
            (new PlanModel())->update($planId, $values);
        }

        $this->cleanupProspects   = [];
        $this->cleanupFindings    = [];
        $this->cleanupSearches    = [];
        $this->cleanupTags        = [];
        $this->cleanupTemplates   = [];
        $this->cleanupDirectories = [];
        $this->cleanupUsers       = [];
        $this->restorePlans       = [];

        TenantContext::clear();
        session()->destroy();
        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    private function sessionFor(array $user): array
    {
        return [
            'user_id'   => (int) $user['id'],
            'tenant_id' => $user['tenant_id'] !== null ? (int) $user['tenant_id'] : null,
            'rol'       => (string) $user['rol'],
            'nombre'    => (string) ($user['nombre'] ?? 'QA User'),
        ];
    }

    private function assertThrows404(callable $fn, string $label): void
    {
        $threw = false;
        try {
            $fn();
        } catch (PageNotFoundException) {
            $threw = true;
        }
        $this->assertTrue($threw, "Expected PageNotFoundException (404) for {$label}");
    }

    // ------------------------------------------------------------------
    // 1. Aislamiento multi-tenant estricto (IDOR)
    // ------------------------------------------------------------------

    public function testIdorBlockedAcrossProspectsFindingsTagsTemplatesDirectoriesAndChat(): void
    {
        $alfaTenantId = (int) $this->alfaAdmin['tenant_id'];
        $betaTenantId = (int) $this->betaAdmin['tenant_id'];
        $alfaSession  = $this->sessionFor($this->alfaAdmin);

        // Seed Tenant B resources
        $prospectB = (int) (new ProspectModel())->insert([
            'tenant_id' => $betaTenantId,
            'nombre'    => 'Secreto Beta Prospecto',
            'telefono'  => '+5215590001111',
            'etapa'     => 'Nuevo',
            'wa_valid'  => 1,
        ], true);
        $this->cleanupProspects[] = $prospectB;

        $searchB = (int) (new SearchModel())->insert([
            'tenant_id' => $betaTenantId,
            'user_id'   => (int) $this->betaAdmin['id'],
            'rubro'     => 'qa-idor',
            'zona'      => 'CDMX',
            'fuentes'   => json_encode(['google_maps']),
            'estado'    => 'done',
        ], true);
        $this->cleanupSearches[] = $searchB;

        $findingB = (int) (new FindingModel())->insert([
            'tenant_id'  => $betaTenantId,
            'search_id'  => $searchB,
            'nombre'     => 'Secreto Beta Hallazgo',
            'telefono'   => '+5215590002222',
            'fuente'     => 'google_maps',
            'convertido' => 0,
        ], true);
        $this->cleanupFindings[] = $findingB;

        $tagB = (int) (new TagModel())->insert([
            'tenant_id' => $betaTenantId,
            'nombre'    => 'Tag Secreto Beta',
            'color'     => 'danger',
        ], true);
        $this->cleanupTags[] = $tagB;

        $tplB = (int) (new WaTemplateModel())->insert([
            'tenant_id' => $betaTenantId,
            'nombre'    => 'Plantilla Secreta Beta',
            'cuerpo'    => 'Contenido confidencial Beta',
        ], true);
        $this->cleanupTemplates[] = $tplB;

        $dirB = (int) (new DirectoryModel())->insert([
            'tenant_id' => $betaTenantId,
            'nombre'    => 'Directorio Beta',
            'url_base'  => 'https://beta-dir.example.test',
            'pais'      => 'MX',
            'activo'    => 1,
        ], true);
        $this->cleanupDirectories[] = $dirB;

        // 1a. Prospecto IDOR (show, edit, update, delete, stage, note)
        $this->assertThrows404(
            fn () => $this->withSession($alfaSession)->get('/prospects/show/' . $prospectB),
            'GET /prospects/show/{B}'
        );
        $this->assertThrows404(
            fn () => $this->withSession($alfaSession)->get('/prospects/edit/' . $prospectB),
            'GET /prospects/edit/{B}'
        );
        $this->assertThrows404(
            fn () => $this->withSession($alfaSession)->post('/prospects/update/' . $prospectB, [
                csrf_token() => csrf_hash(),
                'nombre'     => 'Hackeado',
                'telefono'   => '+5215590001111',
                'etapa'      => 'Perdido',
            ]),
            'POST /prospects/update/{B}'
        );
        $this->assertThrows404(
            fn () => $this->withSession($alfaSession)->post('/prospects/delete/' . $prospectB, [
                csrf_token() => csrf_hash(),
            ]),
            'POST /prospects/delete/{B}'
        );
        $this->assertThrows404(
            fn () => $this->withSession($alfaSession)->post('/prospects/stage/' . $prospectB, [
                csrf_token() => csrf_hash(),
                'etapa'      => 'Ganado',
            ]),
            'POST /prospects/stage/{B}'
        );
        $this->assertThrows404(
            fn () => $this->withSession($alfaSession)->post('/prospects/note/' . $prospectB, [
                csrf_token() => csrf_hash(),
                'nota'       => 'Nota intrusa',
            ]),
            'POST /prospects/note/{B}'
        );

        $stillB = (new ProspectModel())->find($prospectB);
        $this->assertNotNull($stillB);
        $this->assertSame('Secreto Beta Prospecto', $stillB['nombre']);

        // 1b. Hallazgo IDOR (show + convert)
        $this->assertThrows404(
            fn () => $this->withSession($alfaSession)->get('/findings/' . $findingB),
            'GET /findings/{B}'
        );
        $convRes = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/findings/' . $findingB . '/convert', [
                csrf_token() => csrf_hash(),
            ]);
        $convRes->assertStatus(404);
        $this->assertSame(0, (int) (new FindingModel())->find($findingB)['convertido']);
        $this->assertNull((new ProspectModel())->forTenant($alfaTenantId)->where('finding_id', $findingB)->first());

        // 1c. Etiqueta IDOR (delete)
        $delTag = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/tags/' . $tagB . '/delete', [
                csrf_token() => csrf_hash(),
            ]);
        $delTag->assertStatus(404);
        $this->assertNotNull((new TagModel())->find($tagB));

        // 1d. Plantilla IDOR (update + delete)
        $updTpl = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/templates/' . $tplB, [
                csrf_token() => csrf_hash(),
                'nombre'     => 'Hack',
                'cuerpo'     => 'Hack',
            ]);
        $updTpl->assertStatus(404);
        $delTpl = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/templates/' . $tplB . '/delete', [
                csrf_token() => csrf_hash(),
            ]);
        $delTpl->assertStatus(404);
        $this->assertSame('Plantilla Secreta Beta', (new WaTemplateModel())->find($tplB)['nombre']);

        // 1e. Directorio IDOR (toggle)
        $togDir = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/directories/' . $dirB . '/toggle', [
                csrf_token() => csrf_hash(),
            ]);
        $togDir->assertStatus(404);
        $this->assertSame(1, (int) (new DirectoryModel())->find($dirB)['activo']);

        // 1f. Chat IDOR (view + send)
        $mockWa = $this->createMock(WaClient::class);
        $mockWa->method('getSession')->willReturn(['ok' => true, 'data' => ['estado' => 'connected'], 'error' => null, 'offline' => false]);
        $mockWa->method('getUnread')->willReturn(['ok' => true, 'data' => ['conversaciones_no_leidas' => 0], 'error' => null, 'offline' => false]);
        $mockWa->expects($this->never())->method('sendMessage');
        Chat::setWaClient($mockWa);

        $this->assertThrows404(
            fn () => $this->withSession($alfaSession)->get('/chat/prospect/' . $prospectB),
            'GET /chat/prospect/{B}'
        );

        $sendRes = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => ''])
            ->post('/chat/send', [
            csrf_token()  => csrf_hash(),
            'prospect_id' => $prospectB,
            'tipo'        => 'text',
            'body'        => 'Mensaje IDOR',
        ]);
        $sendRes->assertRedirectTo(site_url('chat'));
        $sendRes->assertSessionHas('error', 'Prospecto no encontrado.');
        $this->assertSame(0, (new WaMessageModel())->where('prospect_id', $prospectB)->countAllResults());
    }

    // ------------------------------------------------------------------
    // 2. Límites de plan (max_agentes, max_prospectos, max_busquedas_mes)
    // ------------------------------------------------------------------

    public function testPlanLimitsBlockAgentsProspectsAndMonthlySearches(): void
    {
        $tenantId  = (int) $this->alfaAdmin['tenant_id'];
        $tenant    = (new TenantModel())->find($tenantId);
        $planId    = (int) $tenant['plan_id'];
        $planModel = new PlanModel();
        $plan      = $planModel->find($planId);

        $this->restorePlans[$planId] = [
            'max_agentes'       => (int) $plan['max_agentes'],
            'max_prospectos'    => (int) $plan['max_prospectos'],
            'max_busquedas_mes' => (int) $plan['max_busquedas_mes'],
        ];

        $activeUsers     = (new UserModel())->forTenant($tenantId)->where('activo', 1)->countAllResults();
        $currentProspect = (new ProspectModel())->forTenant($tenantId)->countAllResults();
        $currentSearches = (new SearchModel())->forTenant($tenantId)
            ->where('created_at >=', date('Y-m-01 00:00:00'))
            ->countAllResults();

        $planModel->update($planId, [
            'max_agentes'       => $activeUsers,
            'max_prospectos'    => $currentProspect,
            'max_busquedas_mes' => $currentSearches,
        ]);

        $session = $this->sessionFor($this->alfaAdmin);

        // 2a. max_agentes
        $agentEmail = 'blocked.agent.' . uniqid() . '@alfa.local';
        $agentRes   = $this->withSession($session)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/agents', [
                csrf_token() => csrf_hash(),
                'nombre'     => 'Agente Excedido',
                'email'      => $agentEmail,
                'password'   => 'Secret123!',
            ]);
        $agentRes->assertStatus(403);
        $this->assertNull((new UserModel())->where('email', $agentEmail)->first());

        // 2b. max_prospectos
        $prospectPhone = '+5491188880001';
        $prospectRes   = $this->withSession($session)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/prospects/store', [
                csrf_token() => csrf_hash(),
                'nombre'     => 'Prospecto Excedido',
                'telefono'   => $prospectPhone,
                'etapa'      => 'Nuevo',
            ]);
        $prospectRes->assertStatus(403);
        $this->assertNull((new ProspectModel())->forTenant($tenantId)->where('telefono', $prospectPhone)->first());

        // 2c. max_busquedas_mes
        $searchRes = $this->withSession($session)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/search', [
                csrf_token() => csrf_hash(),
                'rubro'      => 'qa-limit-search',
                'zona'       => 'Buenos Aires',
                'fuentes'    => ['google_maps'],
            ]);
        $searchRes->assertStatus(403);
        $this->assertNull((new SearchModel())->forTenant($tenantId)->where('rubro', 'qa-limit-search')->first());
    }

    // ------------------------------------------------------------------
    // 3. Dedupe por teléfono (mismo tenant bloquea/enlaza; otro tenant permite)
    // ------------------------------------------------------------------

    public function testPhoneDedupeWithinSameTenantAndAllowedAcrossTenants(): void
    {
        $alfaTenantId = (int) $this->alfaAdmin['tenant_id'];
        $betaTenantId = (int) $this->betaAdmin['tenant_id'];

        $searchA = (int) (new SearchModel())->insert([
            'tenant_id' => $alfaTenantId,
            'user_id'   => (int) $this->alfaAdmin['id'],
            'rubro'     => 'qa-dedupe',
            'zona'      => 'Palermo',
            'fuentes'   => json_encode(['google_maps']),
            'estado'    => 'done',
        ], true);
        $this->cleanupSearches[] = $searchA;

        $searchB = (int) (new SearchModel())->insert([
            'tenant_id' => $betaTenantId,
            'user_id'   => (int) $this->betaAdmin['id'],
            'rubro'     => 'qa-dedupe',
            'zona'      => 'CDMX',
            'fuentes'   => json_encode(['google_maps']),
            'estado'    => 'done',
        ], true);
        $this->cleanupSearches[] = $searchB;

        $fModel = new FindingModel();
        $fA1    = (int) $fModel->insert([
            'tenant_id'  => $alfaTenantId,
            'search_id'  => $searchA,
            'nombre'     => 'Clinica Dedupe 1',
            'telefono'   => '+54 9 11 7777-8888',
            'fuente'     => 'google_maps',
            'convertido' => 0,
        ], true);
        $fA2 = (int) $fModel->insert([
            'tenant_id'  => $alfaTenantId,
            'search_id'  => $searchA,
            'nombre'     => 'Clinica Dedupe 2',
            'telefono'   => '5491177778888',
            'fuente'     => 'google_maps',
            'convertido' => 0,
        ], true);
        $fB1 = (int) $fModel->insert([
            'tenant_id'  => $betaTenantId,
            'search_id'  => $searchB,
            'nombre'     => 'Clinica Beta Mismo Tel',
            'telefono'   => '+5491177778888',
            'fuente'     => 'google_maps',
            'convertido' => 0,
        ], true);
        $this->cleanupFindings[] = $fA1;
        $this->cleanupFindings[] = $fA2;
        $this->cleanupFindings[] = $fB1;

        // Convert both findings in Tenant A -> only 1 prospect created
        $convA = $this->withSession($this->sessionFor($this->alfaAdmin))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/findings/convert', [
                csrf_token()  => csrf_hash(),
                'finding_ids' => [$fA1, $fA2],
            ]);
        $convA->assertStatus(200);
        $jsonA = json_decode($convA->getJSON(), true);
        $this->assertTrue($jsonA['ok']);
        $this->assertSame(1, $jsonA['data']['created']);
        $this->assertSame(1, $jsonA['data']['linked']);

        $alfaProspects = (new ProspectModel())->forTenant($alfaTenantId)
            ->where('telefono', '+5491177778888')
            ->findAll();
        $this->assertCount(1, $alfaProspects);
        $this->cleanupProspects[] = (int) $alfaProspects[0]['id'];

        // Convert same phone in Tenant B -> MUST succeed
        $convB = $this->withSession($this->sessionFor($this->betaAdmin))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/findings/' . $fB1 . '/convert', [
                csrf_token() => csrf_hash(),
            ]);
        $convB->assertStatus(200);
        $jsonB = json_decode($convB->getJSON(), true);
        $this->assertSame(1, $jsonB['data']['created']);

        $betaProspect = (new ProspectModel())->forTenant($betaTenantId)
            ->where('telefono', '+5491177778888')
            ->first();
        $this->assertNotNull($betaProspect);
        $this->cleanupProspects[] = (int) $betaProspect['id'];

        // CSV import dedupe within same tenant & allowed in Tenant B
        $csvPath = WRITEPATH . 'qa_dedupe_' . uniqid() . '.csv';
        file_put_contents(
            $csvPath,
            "nombre,telefono\nCSV Uno,+54 9 11 9999-0001\nCSV Dos,+5491199990001\n"
        );

        try {
            $handler = new CsvHandler();
            $resA    = $handler->importFromFile($csvPath, $alfaTenantId, (int) $this->alfaAdmin['id']);
            $this->assertSame(1, $resA['imported']);
            $this->assertSame(1, $resA['duplicates']);

            $resB = $handler->importFromFile($csvPath, $betaTenantId, (int) $this->betaAdmin['id']);
            $this->assertSame(1, $resB['imported']);
            $this->assertSame(1, $resB['duplicates']);

            foreach ([$alfaTenantId, $betaTenantId] as $tid) {
                $p = (new ProspectModel())->forTenant($tid)->where('telefono', '+5491199990001')->first();
                $this->assertNotNull($p);
                $this->cleanupProspects[] = (int) $p['id'];
            }
        } finally {
            @unlink($csvPath);
        }
    }

    // ------------------------------------------------------------------
    // 4. Seguridad / Roles / CSRF / Servicio WhatsApp offline
    // ------------------------------------------------------------------

    public function testRbacBlocksAgentAndTenantAdminFromRestrictedPanels(): void
    {
        $agentSession = $this->sessionFor($this->alfaAgent);
        $adminSession = $this->sessionFor($this->alfaAdmin);

        // Agente -> /config blocked (403 AJAX, redirect normal)
        $this->withSession($agentSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/config')
            ->assertStatus(403);

        $this->withSession($agentSession)
            ->withHeaders(['X-Requested-With' => ''])
            ->get('/config')
            ->assertRedirect();

        // Agente -> /superadmin blocked
        $this->withSession($agentSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/superadmin')
            ->assertStatus(403);

        // Tenant Admin -> /superadmin blocked
        $this->withSession($adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/superadmin')
            ->assertStatus(403);

        $this->withSession($adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/superadmin/plans')
            ->assertStatus(403);
    }

    public function testPostWithoutCsrfIsRejected(): void
    {
        $rejected = false;
        try {
            $res = $this->withSession($this->sessionFor($this->alfaAdmin))
                ->post('/config/tags', [
                    'nombre' => 'Sin CSRF',
                    'color'  => 'primary',
                ]);
            if ($res->response()->getStatusCode() === 403) {
                $rejected = true;
            }
        } catch (SecurityException) {
            $rejected = true;
        }

        $this->assertTrue($rejected, 'POST without CSRF token must be rejected.');
        $this->assertNull(
            (new TagModel())->forTenant((int) $this->alfaAdmin['tenant_id'])->where('nombre', 'Sin CSRF')->first()
        );
    }

    public function testChatReturns200WithWarningWhenWaServiceOffline(): void
    {
        $mock = $this->createMock(WaClient::class);
        $mock->method('getSession')->willReturn([
            'ok'      => false,
            'data'    => null,
            'error'   => 'Servicio de WhatsApp no disponible',
            'offline' => true,
        ]);
        $mock->method('getUnread')->willReturn([
            'ok'      => false,
            'data'    => null,
            'error'   => 'Servicio de WhatsApp no disponible',
            'offline' => true,
        ]);
        Chat::setWaClient($mock);

        $res = $this->withSession($this->sessionFor($this->alfaAdmin))->get('/chat');
        $res->assertStatus(200);
        $res->assertSee('Servicio de WhatsApp desconectado');
    }
}
