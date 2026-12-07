<?php

use App\Libraries\AgentsClient;
use App\Libraries\CatalogCsv;
use App\Libraries\KnowledgeBase;
use App\Libraries\TenantContext;
use App\Models\AiAgentModel;
use App\Models\KnowledgeDocModel;
use App\Models\PlanModel;
use App\Models\ProductModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * TSK-42 — Estudio de agentes IA, catálogo y conocimiento.
 *
 * @internal
 */
final class AgentsStudioTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const AJAX = ['X-Requested-With' => 'XMLHttpRequest'];

    /** @var array<string, mixed> */
    private array $alfa;

    /** @var array<string, mixed> */
    private array $beta;

    /** @var array<string, list<int>> */
    private array $created = ['agents' => [], 'products' => [], 'docs' => []];

    protected function setUp(): void
    {
        parent::setUp();
        $this->alfa = (new UserModel())->where('email', 'admin@alfa.local')->first();
        $this->beta = (new UserModel())->where('email', 'admin@beta.local')->first();
    }

    protected function tearDown(): void
    {
        foreach ($this->created['docs'] as $id) {
            (new KnowledgeDocModel())->delete($id);
        }
        foreach ($this->created['products'] as $id) {
            (new ProductModel())->delete($id);
        }
        foreach ($this->created['agents'] as $id) {
            (new AiAgentModel())->delete($id);
        }
        TenantContext::clear();
        session()->destroy();
        parent::tearDown();
    }

    public function testModuleRestrictedToTenantAdmin(): void
    {
        $this->get('/agents')->assertRedirect();

        $agente = ['user_id' => (int) (new UserModel())->where('email', 'agente@alfa.local')->first()['id'], 'tenant_id' => (int) $this->alfa['tenant_id'], 'rol' => 'agente', 'nombre' => 'Agente'];
        foreach (['/agents', '/agents/sandbox', '/catalog', '/knowledge'] as $url) {
            $this->withSession($agente)->withHeaders(self::AJAX)->get($url)->assertStatus(403);
        }

        $pages = ['/agents' => 'Agentes IA', '/agents/sandbox' => 'Sandbox de agentes IA', '/catalog' => 'Catálogo', '/knowledge' => 'Conocimiento'];
        foreach ($pages as $url => $text) {
            $res = $this->withSession($this->session($this->alfa))->get($url);
            $res->assertStatus(200);
            $res->assertSee($text);
        }
    }

    public function testAiAgentCrudPlanLimitValidationAndIsolation(): void
    {
        $tenantId  = (int) $this->alfa['tenant_id'];
        $planModel = new PlanModel();
        $plan      = $planModel->find((new TenantModel())->find($tenantId)['plan_id']);
        $current   = (new AiAgentModel())->forTenant($tenantId)->countAllResults();
        $planModel->update($plan['id'], ['max_ai_agents' => $current + 1]);

        try {
            $bad = $this->postAs($this->alfa, '/agents', $this->agentPayload(['max_descuento_pct' => '150']));
            $bad->assertStatus(422);

            $ok = $this->postAs($this->alfa, '/agents', $this->agentPayload());
            $ok->assertStatus(200);
            $id                         = (int) $this->json($ok)['data']['id'];
            $this->created['agents'][]  = $id;
            $agent                      = (new AiAgentModel())->find($id);
            $this->assertSame($tenantId, (int) $agent['tenant_id']);
            $this->assertSame(0, (int) $agent['activo'], 'nace pausado');
            $this->assertSame(['dias' => [1, 2, 3], 'desde' => '09:00', 'hasta' => '18:00'], json_decode($agent['horario_json'], true));

            $limit = $this->postAs($this->alfa, '/agents', $this->agentPayload(['nombre' => 'Otro']));
            $limit->assertStatus(403);
            $this->assertStringContainsString('Límite de agentes IA', (string) $this->json($limit)['error']);

            $this->postAs($this->alfa, '/agents/' . $id, $this->agentPayload(['nombre' => 'Sofía Pro', 'desde' => '', 'hasta' => '']))->assertStatus(200);
            $agent = (new AiAgentModel())->find($id);
            $this->assertSame('Sofía Pro', $agent['nombre']);
            $this->assertNull($agent['horario_json'], 'sin horario = 24/7');

            $this->postAs($this->alfa, '/agents/' . $id . '/toggle')->assertStatus(200);
            $this->assertSame(1, (int) (new AiAgentModel())->find($id)['activo']);

            foreach (['/agents/' . $id, '/agents/' . $id . '/toggle', '/agents/' . $id . '/delete'] as $url) {
                $this->postAs($this->beta, $url, $this->agentPayload())->assertStatus(404);
            }
            $this->assertSame('Sofía Pro', (new AiAgentModel())->find($id)['nombre']);

            $this->postAs($this->alfa, '/agents/' . $id . '/delete')->assertStatus(200);
            $this->assertNull((new AiAgentModel())->find($id));
        } finally {
            $planModel->update($plan['id'], ['max_ai_agents' => $plan['max_ai_agents']]);
        }
    }

    public function testCatalogCrudSkuUniquenessValidationAndIsolation(): void
    {
        $product = ['sku' => 'T42-' . uniqid(), 'nombre' => 'Plan Pro', 'precio' => '199.90', 'moneda' => 'USD', 'stock' => '', 'payment_url' => 'https://pago.example/pro'];

        $ok = $this->postAs($this->alfa, '/catalog', $product);
        $ok->assertStatus(200);
        $id                           = (int) $this->json($ok)['data']['id'];
        $this->created['products'][]  = $id;
        $row                          = (new ProductModel())->find($id);
        $this->assertSame('199.90', $row['precio']);
        $this->assertNull($row['stock']);

        $this->postAs($this->alfa, '/catalog', $product)->assertStatus(422);
        $this->postAs($this->alfa, '/catalog', ['moneda' => 'dolar', 'sku' => ''] + $product)->assertStatus(422);
        $this->postAs($this->alfa, '/catalog', ['payment_url' => 'javascript:alert(1)', 'sku' => ''] + $product)->assertStatus(422);

        $betaCopy = $this->postAs($this->beta, '/catalog', $product);
        $betaCopy->assertStatus(200);
        $this->created['products'][] = (int) $this->json($betaCopy)['data']['id'];

        foreach (['/catalog/' . $id, '/catalog/' . $id . '/toggle', '/catalog/' . $id . '/delete'] as $url) {
            $this->postAs($this->beta, $url, $product)->assertStatus(404);
        }

        $this->postAs($this->alfa, '/catalog/' . $id, ['precio' => '149'] + $product)->assertStatus(200);
        $this->assertSame('149.00', (new ProductModel())->find($id)['precio']);

        $this->postAs($this->alfa, '/catalog/' . $id . '/toggle')->assertStatus(200);
        $this->assertSame(0, (int) (new ProductModel())->find($id)['activo']);

        $this->postAs($this->alfa, '/catalog/' . $id . '/delete')->assertStatus(200);
        $this->assertNull((new ProductModel())->find($id));
    }

    public function testCatalogCsvImportUpsertsBySkuAndSkipsInvalidRows(): void
    {
        $tenantId = (int) $this->alfa['tenant_id'];
        $sku      = 'CSV-' . uniqid();
        $csv      = tempnam(sys_get_temp_dir(), 'cat');
        file_put_contents($csv, "\xEF\xBB\xBFSKU;Nombre;Precio;Moneda;Stock;Link\n{$sku};Instalación;1.500,50;ars;3;https://pago.example/x\n;Sin precio;;;;\n;;10;USD;;\nX;Precio malo;abc;USD;;\n");

        try {
            $first = (new CatalogCsv())->import($csv, $tenantId);
            $this->trackProducts($tenantId);
            $this->assertSame(['inserted' => 2, 'updated' => 0, 'skipped' => 2], $first);

            $row = (new ProductModel())->forTenant($tenantId)->where('sku', $sku)->first();
            $this->assertSame('1500.50', $row['precio']);
            $this->assertSame('ARS', $row['moneda']);
            $this->assertSame(3, (int) $row['stock']);

            file_put_contents($csv, "sku,nombre,precio\n{$sku},Instalación Plus,2000\n");
            $second = (new CatalogCsv())->import($csv, $tenantId);
            $this->assertSame(['inserted' => 0, 'updated' => 1, 'skipped' => 0], $second);
            $this->assertSame('Instalación Plus', (new ProductModel())->find($row['id'])['nombre']);

            $this->assertNull((new ProductModel())->forTenant((int) $this->beta['tenant_id'])->where('sku', $sku)->first());
        } finally {
            unlink($csv);
        }
    }

    public function testParsePriceHandlesLatamAndUsFormats(): void
    {
        $cases = [
            '1.500,50' => 1500.5, '1,500.50' => 1500.5, '$ 99' => 99.0, '' => 0.0, '12,5' => 12.5, '12.50' => 12.5,
            '1.500' => 1500.0, '2,990' => 2990.0, '1.000.000,99' => 1000000.99, 'abc' => null, '-5' => null,
        ];
        foreach ($cases as $raw => $expected) {
            $this->assertSame($expected, CatalogCsv::parsePrice((string) $raw), "precio '{$raw}'");
        }
    }

    public function testKnowledgeTextDraftApprovalAndIsolation(): void
    {
        $res = $this->postAs($this->alfa, '/knowledge', ['tipo' => 'faq', 'titulo' => '¿Hacen envíos?', 'contenido' => 'Sí, a todo el país.']);
        $res->assertStatus(200);
        $id                       = (int) $this->json($res)['data']['id'];
        $this->created['docs'][]  = $id;
        $this->assertFalse($this->json($res)['data']['indexed'], 'motor offline: se guarda sin indexar');
        $this->assertSame('activo', (new KnowledgeDocModel())->find($id)['estado']);

        $this->postAs($this->alfa, '/knowledge', ['tipo' => 'pdf', 'titulo' => 'X', 'contenido' => 'Y'])->assertStatus(422);

        $draft = (int) (new KnowledgeDocModel())->insert([
            'tenant_id' => (int) $this->alfa['tenant_id'], 'tipo' => 'faq', 'titulo' => 'Borrador',
            'contenido' => 'Pendiente', 'estado' => 'borrador',
        ]);
        $this->created['docs'][] = $draft;

        $this->postAs($this->beta, '/knowledge/' . $draft . '/approve')->assertStatus(404);
        $this->postAs($this->beta, '/knowledge/' . $draft . '/delete')->assertStatus(404);
        $this->assertSame('borrador', (new KnowledgeDocModel())->find($draft)['estado']);

        $this->postAs($this->alfa, '/knowledge/' . $draft . '/approve')->assertStatus(200);
        $this->assertSame('activo', (new KnowledgeDocModel())->find($draft)['estado']);

        $this->postAs($this->alfa, '/knowledge/' . $draft . '/delete')->assertStatus(200);
        $this->assertNull((new KnowledgeDocModel())->find($draft));
    }

    public function testEngineOfflineAndUrlValidationAreHandled(): void
    {
        $this->postAs($this->alfa, '/knowledge/extract', ['url' => 'ftp://intranet/archivo'])->assertStatus(422);

        $extract = $this->postAs($this->alfa, '/knowledge/extract', ['url' => 'https://example.com/servicios']);
        $extract->assertStatus(502);
        $this->assertStringContainsString('no está disponible', (string) $this->json($extract)['error']);

        $agentId                   = (int) (new AiAgentModel())->insert([
            'tenant_id' => (int) $this->alfa['tenant_id'], 'nombre' => 'Sandbox', 'model' => 'llama3.1', 'system_prompt' => 'Prueba de sandbox',
        ]);
        $this->created['agents'][] = $agentId;

        $sandbox = $this->postAs($this->alfa, '/agents/sandbox', ['ai_agent_id' => $agentId, 'prompt_test' => '¿Precio del plan?']);
        $sandbox->assertStatus(502);
        $this->assertFalse($this->json($sandbox)['ok']);

        $this->postAs($this->beta, '/agents/sandbox', ['ai_agent_id' => $agentId, 'prompt_test' => 'Hola'])->assertStatus(404);
    }

    public function testExtractFromUrlStoresOnlyValidDraftsForTheTenant(): void
    {
        $tenantId = (int) $this->alfa['tenant_id'];
        $sku      = 'WEB-' . uniqid();
        $client   = new class ($sku) extends AgentsClient {
            public function __construct(private string $sku)
            {
                parent::__construct('http://127.0.0.1:1', 'x');
            }

            public function extractUrl(int $tenantId, string $url): array
            {
                return ['ok' => true, 'error' => null, 'data' => [
                    'products_draft' => [
                        ['sku' => $this->sku, 'nombre' => 'Limpieza dental', 'precio' => '45', 'moneda' => 'usd'],
                        ['nombre' => '', 'precio' => '10'],
                        'basura',
                    ],
                    'faqs_draft' => [
                        ['pregunta' => '¿Atienden sábados?', 'respuesta' => 'Sí, de 9 a 13.'],
                        ['pregunta' => 'Sin respuesta'],
                    ],
                ]];
            }

            public function ingestDoc(int $tenantId, int $docId): array
            {
                return ['ok' => true, 'error' => null, 'data' => ['chunks_indexed' => 1]];
            }
        };

        $res = (new KnowledgeBase($client))->extractFromUrl($tenantId, 'https://clinica.example/servicios');
        $this->trackProducts($tenantId);
        $docs = (new KnowledgeDocModel())->forTenant($tenantId)->where('fuente_url', 'https://clinica.example/servicios')->findAll();
        $this->created['docs'] = array_merge($this->created['docs'], array_map('intval', array_column($docs, 'id')));

        $this->assertSame(['ok' => true, 'error' => null, 'products' => 1, 'faqs' => 1], $res);
        $product = (new ProductModel())->forTenant($tenantId)->where('sku', $sku)->first();
        $this->assertSame(0, (int) $product['activo'], 'producto extraído = borrador');
        $this->assertSame('USD', $product['moneda']);
        $this->assertCount(1, $docs);
        $this->assertSame('borrador', $docs[0]['estado']);

        $this->assertTrue((new KnowledgeBase($client))->approve($docs[0]), 'aprobar reindexa');
    }

    public function testLlmKeyManagerAndAgentSelectionIsolation(): void
    {
        $keyModel   = new \App\Models\LlmKeyModel();
        $agentModel = new AiAgentModel();
        $keyId      = null;
        $agentId    = null;

        try {
            $res = $this->postAs($this->alfa, '/agents/keys', [
                'nombre'   => 'OpenAI Test Key',
                'provider' => 'openai',
                'api_key'  => 'sk-test-1234567890abcdef',
            ]);
            $res->assertStatus(200);
            $json  = $this->json($res);
            $keyId = (int) ($json['data']['id'] ?? 0);
            $this->assertGreaterThan(0, $keyId);

            $stored = $keyModel->find($keyId);
            $this->assertSame('••••cdef', $stored['key_hint']);
            $this->assertNotSame('sk-test-1234567890abcdef', $stored['api_key_enc']);
            $this->assertSame('sk-test-1234567890abcdef', \App\Libraries\SecretVault::decrypt($stored['api_key_enc']));

            $page = $this->withSession($this->session($this->alfa))->get('/agents/keys');
            $page->assertStatus(200);
            $page->assertDontSee('sk-test-1234567890abcdef');
            $page->assertSee('••••cdef');

            // Tenant Beta cannot toggle or delete Tenant Alfa's key
            $crossToggle = $this->postAs($this->beta, "/agents/keys/{$keyId}/toggle");
            $crossToggle->assertStatus(404);

            // Tenant Beta cannot link Tenant Alfa's key to its own agent
            $agentRes = $this->postAs($this->beta, '/agents', $this->agentPayload([
                'nombre'     => 'Agente Beta Test',
                'llm_key_id' => (string) $keyId,
            ]));
            $agentRes->assertStatus(200);
            $agentId = (int) ($this->json($agentRes)['data']['id'] ?? 0);
            $this->assertNull($agentModel->find($agentId)['llm_key_id']);
        } finally {
            if ($agentId) {
                $agentModel->delete($agentId);
            }
            if ($keyId) {
                $keyModel->delete($keyId);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function session(array $user): array
    {
        TenantContext::set((int) $user['tenant_id'], (int) $user['id'], (string) $user['rol']);

        return ['user_id' => (int) $user['id'], 'tenant_id' => (int) $user['tenant_id'], 'rol' => (string) $user['rol'], 'nombre' => (string) $user['nombre']];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function postAs(array $user, string $url, array $data = []): \CodeIgniter\Test\TestResponse
    {
        return $this->withSession($this->session($user))->withHeaders(self::AJAX)->post($url, [csrf_token() => csrf_hash()] + $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(\CodeIgniter\Test\TestResponse $res): array
    {
        return json_decode($res->getJSON(), true);
    }

    /**
     * @param array<string, mixed> $override
     *
     * @return array<string, mixed>
     */
    private function agentPayload(array $override = []): array
    {
        return $override + [
            'nombre' => 'Sofía', 'rol' => 'ventas', 'objetivo' => 'Cerrar ventas', 'tono' => 'Cercano',
            'provider' => 'ollama', 'model' => 'llama3.1', 'system_prompt' => 'Eres la asesora comercial de Alfa.',
            'max_descuento_pct' => '10', 'dias' => ['1', '2', '3'], 'desde' => '09:00', 'hasta' => '18:00',
        ];
    }

    private function trackProducts(int $tenantId): void
    {
        $ids = array_map('intval', array_column((new ProductModel())->forTenant($tenantId)->select('id')->findAll(), 'id'));
        $this->created['products'] = array_values(array_unique(array_merge($this->created['products'], $ids)));
    }
}
