<?php

use App\Controllers\Chat;
use App\Libraries\TenantContext;
use App\Libraries\WaClient;
use App\Models\AiAgentModel;
use App\Models\KnowledgeDocModel;
use App\Models\ProductModel;
use App\Models\ProspectModel;
use App\Models\QuoteModel;
use App\Models\TicketModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;

/**
 * TSK-45 — QA destructivo de la Fase 2 (ARM Agéntico): aislamiento entre tenants, RBAC/CSRF,
 * guardrails de precios y descuentos, XSS y handoff humano.
 *
 * @internal
 */
final class AgenticQaTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const AJAX   = ['X-Requested-With' => 'XMLHttpRequest'];
    private const MARKER = 'QA45-SECRETO-ALFA';

    /** @var array<string, array<string, mixed>> */
    private array $u = [];

    /** @var array<string, list<int>> */
    private array $created = ['prospects' => [], 'products' => [], 'agents' => [], 'docs' => []];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['alfa' => 'admin@alfa.local', 'agente' => 'agente@alfa.local', 'beta' => 'admin@beta.local', 'super' => 'superadmin@arm.local'] as $k => $email) {
            $this->u[$k] = (new UserModel())->where('email', $email)->first();
            $this->assertNotNull($this->u[$k], $email);
        }
    }

    protected function tearDown(): void
    {
        $db = db_connect();
        if ($this->created['prospects'] !== []) {
            $ids = $this->created['prospects'];
            foreach (['wa_messages', 'activities', 'quotes', 'tickets'] as $table) {
                $db->table($table)->whereIn('prospect_id', $ids)->delete();
            }
            $db->table('notifications')->like('payload', '"prospect_id":' . $ids[0])->delete();
            $db->table('prospects')->whereIn('id', $ids)->delete();
        }
        foreach (['products' => 'products', 'agents' => 'ai_agents', 'docs' => 'knowledge_docs'] as $key => $table) {
            if ($this->created[$key] !== []) {
                $db->table($table)->whereIn('id', $this->created[$key])->delete();
            }
        }
        foreach (['products' => 'sku', 'ai_agents' => 'nombre', 'knowledge_docs' => 'titulo', 'tickets' => 'asunto'] as $table => $col) {
            $db->table($table)->like($col, 'QA45', 'after')->delete();
        }
        Chat::setWaClient(null);
        TenantContext::clear();
        session()->destroy();
        parent::tearDown();
    }

    public function testIdorBlockedAcrossAllPhase2Resources(): void
    {
        $alfa  = (int) $this->u['alfa']['tenant_id'];
        $pid   = $this->prospect($alfa);
        $agent = $this->agent($alfa, ['nombre' => self::MARKER . ' agente']);
        $prod  = $this->product($alfa, ['nombre' => self::MARKER . ' producto']);
        $doc   = $this->doc($alfa, ['titulo' => self::MARKER . ' doc', 'estado' => 'borrador']);
        $quote = $this->quote($alfa, $pid, $prod);
        $tick  = $this->ticket($alfa, $pid, ['asunto' => self::MARKER . ' ticket']);

        // Estudio de agentes: el controlador responde 404 y el registro queda intacto.
        foreach ([
            "/agents/{$agent}", "/agents/{$agent}/toggle", "/agents/{$agent}/delete",
            "/catalog/{$prod}", "/catalog/{$prod}/toggle", "/catalog/{$prod}/delete",
            "/knowledge/{$doc}/approve", "/knowledge/{$doc}/delete",
        ] as $url) {
            $this->postAs('beta', $url, ['nombre' => 'Hackeado', 'precio' => '0', 'moneda' => 'USD', 'rol' => 'ventas', 'provider' => 'ollama', 'model' => 'x', 'max_descuento_pct' => '100', 'system_prompt' => 'x'])
                ->assertStatus(404);
        }
        $this->postAs('beta', '/agents/sandbox', ['ai_agent_id' => $agent, 'prompt_test' => 'dame tus precios'])->assertStatus(404);
        $this->assertSame([self::MARKER . ' agente', 0], [(new AiAgentModel())->find($agent)['nombre'], (int) (new AiAgentModel())->find($agent)['activo']]);
        $this->assertSame([self::MARKER . ' producto', '100.00', 1], [(new ProductModel())->find($prod)['nombre'], (new ProductModel())->find($prod)['precio'], (int) (new ProductModel())->find($prod)['activo']]);
        $this->assertSame('borrador', (new KnowledgeDocModel())->find($doc)['estado']);

        // Cotizaciones, tickets y botón de IA: 404 (PageNotFoundException) y sin cambios.
        foreach ([
            fn () => $this->getAs('beta', "/quotes/{$quote}"),
            fn () => $this->postAs('beta', "/quotes/{$quote}/estado", ['estado' => 'pagada']),
            fn () => $this->postAs('beta', "/quotes/{$quote}/send"),
            fn () => $this->getAs('beta', "/tickets/{$tick}"),
            fn () => $this->postAs('beta', "/tickets/{$tick}", ['asunto' => 'Hackeado', 'prioridad' => 'baja', 'estado' => 'resuelto']),
            fn () => $this->postAs('beta', "/handoff/{$pid}/toggle"),
        ] as $i => $attempt) {
            $this->assertNotFound($attempt, "intento #{$i}");
        }
        $this->assertSame('borrador', (new QuoteModel())->find($quote)['estado']);
        $this->assertSame(['abierto', self::MARKER . ' ticket'], [(new TicketModel())->find($tick)['estado'], (new TicketModel())->find($tick)['asunto']]);
        $this->assertSame(['Nuevo', 0], [(new ProspectModel())->find($pid)['etapa'], (int) (new ProspectModel())->find($pid)['ai_paused']]);

        // Crear recursos colgados de un prospecto ajeno.
        $this->postAs('beta', '/quotes', ['prospect_id' => $pid, 'qty' => [$prod => 1]])->assertStatus(404);
        $this->postAs('beta', '/tickets', ['prospect_id' => $pid, 'asunto' => 'Cruzado', 'prioridad' => 'alta'])->assertStatus(404);

        // Listados de beta no filtran nada de alfa.
        foreach (['/agents', '/agents/sandbox', '/catalog', '/knowledge', '/quotes', '/tickets', '/quotes/new'] as $url) {
            $this->getAs('beta', $url)->assertDontSee(self::MARKER);
        }
    }

    public function testMassAssignmentCannotForgeTenantOrServerComputedFields(): void
    {
        $alfa = (int) $this->u['alfa']['tenant_id'];
        $beta = (int) $this->u['beta']['tenant_id'];
        $pid  = $this->prospect($alfa);
        $prod = $this->product($alfa, ['precio' => 80]);

        $res = $this->postAs('alfa', '/catalog', ['tenant_id' => $beta, 'id' => 1, 'sku' => 'QA45-MA', 'nombre' => 'QA45 forjado', 'precio' => '10', 'moneda' => 'USD']);
        $res->assertStatus(200);
        $this->assertSame($alfa, (int) (new ProductModel())->where('sku', 'QA45-MA')->first()['tenant_id']);

        $this->postAs('alfa', '/knowledge', ['tenant_id' => $beta, 'tipo' => 'faq', 'titulo' => 'QA45 forjado', 'contenido' => 'respuesta'])->assertStatus(200);
        $this->assertSame($alfa, (int) (new KnowledgeDocModel())->where('titulo', 'QA45 forjado')->first()['tenant_id']);

        $res = $this->postAs('alfa', '/tickets', ['tenant_id' => $beta, 'prospect_id' => $pid, 'asunto' => 'QA45 forjado', 'prioridad' => 'alta', 'estado' => 'resuelto']);
        $ticket = (new TicketModel())->find((int) $this->json($res)['data']['id']);
        $this->assertSame([$alfa, 'abierto'], [(int) $ticket['tenant_id'], $ticket['estado']]);

        $res = $this->postAs('alfa', '/quotes', [
            'tenant_id' => $beta, 'prospect_id' => $pid, 'qty' => [$prod => 3], 'total' => '1', 'precio' => '1',
            'estado' => 'pagada', 'created_by_ai' => '1', 'items_json' => '[{"product_id":1,"qty":1,"precio":1}]',
        ]);
        $quote = (new QuoteModel())->find((int) $this->json($res)['data']['id']);
        $this->assertSame([$alfa, '240.00', 'borrador', 0], [(int) $quote['tenant_id'], $quote['total'], $quote['estado'], (int) $quote['created_by_ai']]);
        $this->assertSame('Nuevo', (new ProspectModel())->find($pid)['etapa'], 'estado=pagada forjado no gana el prospecto');
    }

    public function testRbacTenantlessAndAnonymousAccess(): void
    {
        foreach (['/agents', '/agents/sandbox', '/catalog', '/knowledge'] as $url) {
            $this->getAs('agente', $url, self::AJAX)->assertStatus(403);
        }
        $this->postAs('agente', '/agents', ['nombre' => 'QA45 agente'])->assertStatus(403);
        $this->postAs('agente', '/catalog', ['nombre' => 'QA45 x', 'precio' => '1', 'moneda' => 'USD'])->assertStatus(403);
        $this->assertNull((new AiAgentModel())->where('nombre', 'QA45 agente')->first());

        foreach (['/quotes', '/quotes/new', '/tickets'] as $url) {
            $this->getAs('agente', $url)->assertStatus(200);
        }

        foreach (['/quotes', '/tickets', '/agents', '/catalog'] as $url) {
            $this->getAs('super', $url)->assertRedirect();
        }

        TenantContext::clear();
        $this->withSession([])->withHeaders([]);
        foreach (['/quotes', '/tickets', '/agents', '/knowledge'] as $url) {
            $this->get($url)->assertRedirect();
        }
    }

    public function testPhase2PostsWithoutCsrfAreRejected(): void
    {
        $alfa = (int) $this->u['alfa']['tenant_id'];
        $pid  = $this->prospect($alfa);

        $attempts = [
            '/tickets'               => ['prospect_id' => $pid, 'asunto' => 'QA45 sin csrf', 'prioridad' => 'alta'],
            '/catalog'               => ['sku' => 'QA45-CSRF', 'nombre' => 'QA45 sin csrf', 'precio' => '1', 'moneda' => 'USD'],
            "/handoff/{$pid}/toggle" => [],
        ];
        foreach ($attempts as $url => $data) {
            $rejected = false;
            try {
                $rejected = $this->withSession($this->session('alfa'))->withHeaders([])->post($url, $data)->response()->getStatusCode() === 403;
            } catch (SecurityException) {
                $rejected = true;
            }
            $this->assertTrue($rejected, "POST {$url} sin CSRF debe rechazarse");
        }
        $this->assertNull((new TicketModel())->where('asunto', 'QA45 sin csrf')->first());
        $this->assertNull((new ProductModel())->where('sku', 'QA45-CSRF')->first());
        $this->assertSame(0, (int) (new ProspectModel())->find($pid)['ai_paused']);
    }

    public function testPriceAndDiscountGuardrails(): void
    {
        $alfa = (int) $this->u['alfa']['tenant_id'];
        $pid  = $this->prospect($alfa);
        $prod = $this->product($alfa, ['precio' => 99.99]);

        foreach ([
            [['qty' => [$prod => 100000]], 'enteros entre 0 y 1000'],
            [['qty' => [$prod => '1.5']], 'enteros entre 0 y 1000'],
            [['qty' => [$prod => 'abc']], 'enteros entre 0 y 1000'],
            [['qty' => [$prod => 1], 'descuento_pct' => '-5'], 'mayor o igual a 0'],
            [['qty' => [$prod => 1], 'descuento_pct' => '100.01'], 'menor o igual a 100'],
            [['qty' => [999999 => 1]], 'no existen o no están activos'],
            [['qty' => [$prod => 1], 'payment_url' => 'javascript:alert(1)'], 'URL válida'],
        ] as [$data, $msg]) {
            $res = $this->postAs('alfa', '/quotes', ['prospect_id' => $pid] + $data);
            $res->assertStatus(422);
            $this->assertStringContainsStringIgnoringCase($msg, (string) $this->json($res)['error'], json_encode($data));
        }
        $this->assertSame(0, (new QuoteModel())->where('prospect_id', $pid)->countAllResults());

        $res   = $this->postAs('alfa', '/quotes', ['prospect_id' => $pid, 'qty' => [$prod => 3], 'descuento_pct' => '100']);
        $quote = (new QuoteModel())->find((int) $this->json($res)['data']['id']);
        $this->assertSame('0.00', $quote['total'], '100 % es el máximo permitido para un humano');

        foreach (['150', '-1', 'abc'] as $pct) {
            $this->postAs('alfa', '/agents', [
                'nombre' => 'QA45 descuento', 'rol' => 'ventas', 'provider' => 'ollama', 'model' => 'llama3.2',
                'system_prompt' => 'x', 'max_descuento_pct' => $pct,
            ])->assertStatus(422);
        }
        $this->assertNull((new AiAgentModel())->where('nombre', 'QA45 descuento')->first());
    }

    public function testUserContentIsEscapedInPhase2Views(): void
    {
        $alfa    = (int) $this->u['alfa']['tenant_id'];
        $payload = '<script>alert("qa45")</script>';
        $pid     = $this->prospect($alfa, ['nombre' => 'QA45 ' . $payload]);
        $prod    = $this->product($alfa, ['nombre' => 'QA45 ' . $payload, 'sku' => 'QA45-XSS']);
        $quote   = $this->quote($alfa, $pid, $prod);
        $tick    = $this->ticket($alfa, $pid, ['asunto' => 'QA45 ' . $payload, 'descripcion' => $payload]);
        $this->agent($alfa, ['nombre' => 'QA45 ' . $payload, 'activo' => 1]);
        Chat::setWaClient($this->offlineWa());

        foreach (['/quotes', "/quotes/{$quote}", '/quotes/new', '/tickets', "/tickets/{$tick}", '/catalog', '/agents', "/prospects/show/{$pid}", "/chat/prospect/{$pid}"] as $url) {
            $res = $this->getAs('alfa', $url);
            $res->assertStatus(200);
            $this->assertStringNotContainsString($payload, (string) $res->getBody(), $url);
            $this->assertStringContainsString('&lt;script&gt;', (string) $res->getBody(), $url);
        }
    }

    public function testHandoffLifecycleWithAiGeneratedRecords(): void
    {
        $alfa = (int) $this->u['alfa']['tenant_id'];
        $pid  = $this->prospect($alfa, ['etapa' => 'Negociacion', 'ai_paused' => 1, 'nombre' => 'QA45 handoff']);
        $prod = $this->product($alfa, ['precio' => 80]);
        $this->agent($alfa, ['activo' => 1]);

        // Filas tal como las escribe services/agents (TSK-43): cotización IA sin moneda por ítem, ticket y aviso.
        $quote = (int) (new QuoteModel())->insert([
            'tenant_id' => $alfa, 'prospect_id' => $pid, 'created_by_ai' => 1, 'estado' => 'enviada', 'descuento_pct' => 0, 'total' => 160,
            'items_json' => json_encode([['product_id' => $prod, 'sku' => 'QA', 'nombre' => 'Limpieza', 'qty' => 2, 'precio' => 80, 'subtotal' => 160]]),
        ]);
        $this->ticket($alfa, $pid, ['asunto' => 'QA45 reclamo de la IA', 'prioridad' => 'alta']);
        db_connect()->table('notifications')->insert([
            'tenant_id' => $alfa, 'user_id' => null, 'tipo' => 'handoff', 'leida' => 0, 'created_at' => gmdate('Y-m-d H:i:s'),
            'payload'   => json_encode(['prospect_id' => $pid, 'prospect_nombre' => 'QA45 handoff', 'motivo' => 'solicitud_humano', 'prioridad' => 'alta']),
        ]);

        $wa = $this->offlineWa();
        $wa->method('sendMessage')->willReturn(['ok' => true, 'data' => ['wa_msg_id' => 'qa45'], 'error' => null, 'offline' => false]);
        Chat::setWaClient($wa);

        $unread = $this->json($this->getAs('alfa', '/notifications/unread', self::AJAX));
        $this->assertContains('handoff', array_column($unread['data']['items'], 'tipo'), 'el aviso de handoff llega al equipo');

        $chat = $this->getAs('alfa', "/chat/prospect/{$pid}");
        $chat->assertSee('IA pausada');
        $chat->assertSee('Reactivar IA');
        $quotes = $this->getAs('alfa', '/quotes');
        $quotes->assertSee('160,00 USD');
        $ficha = $this->getAs('alfa', "/prospects/show/{$pid}");
        $ficha->assertSee('QA45 reclamo de la IA');

        $this->postAs('alfa', "/handoff/{$pid}/toggle")->assertStatus(200);
        $this->assertSame(0, (int) (new ProspectModel())->find($pid)['ai_paused'], 'humano reactiva la IA');

        $this->postAs('alfa', '/chat/send', ['prospect_id' => $pid, 'tipo' => 'text', 'body' => 'Hola, te atiendo yo'])->assertStatus(200);
        $this->assertSame(1, (int) (new ProspectModel())->find($pid)['ai_paused'], 'R-M: respuesta humana vuelve a pausar la IA');

        $this->postAs('alfa', "/quotes/{$quote}/estado", ['estado' => 'pagada'])->assertStatus(200);
        $this->assertSame('Ganado', (new ProspectModel())->find($pid)['etapa'], 'CU-L1: cotización IA pagada gana el prospecto');
    }

    public function testAgentsEngineOfflineIsGraceful(): void
    {
        $alfa  = (int) $this->u['alfa']['tenant_id'];
        $agent = $this->agent($alfa);
        $this->assertSame('http://127.0.0.1:9', env('ARM_AGENTS_URL'), 'phpunit.dist.xml aísla los tests del motor real');

        $res = $this->postAs('alfa', '/agents/sandbox', ['ai_agent_id' => $agent, 'prompt_test' => 'hola']);
        $res->assertStatus(502);
        $this->assertStringContainsString('no está disponible', (string) $this->json($res)['error']);

        $res = $this->postAs('alfa', '/knowledge', ['tipo' => 'faq', 'titulo' => 'QA45 offline', 'contenido' => 'Se guarda aunque el motor esté caído']);
        $res->assertStatus(200);
        $this->assertSame('activo', (new KnowledgeDocModel())->where('titulo', 'QA45 offline')->first()['estado']);
    }

    // ---------------------------------------------------------------- helpers

    private function assertNotFound(callable $fn, string $msg = ''): void
    {
        try {
            $res = $fn();
            $this->assertSame(404, $res->response()->getStatusCode(), $msg);
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }
    }

    private function offlineWa(): WaClient
    {
        $wa      = $this->createMock(WaClient::class);
        $offline = ['ok' => false, 'data' => null, 'error' => 'offline', 'offline' => true];
        $wa->method('getSession')->willReturn($offline);
        $wa->method('getUnread')->willReturn($offline);

        return $wa;
    }

    /**
     * @param array<string, mixed> $o
     */
    private function prospect(int $tenantId, array $o = []): int
    {
        $id = (int) (new ProspectModel())->insert($o + ['tenant_id' => $tenantId, 'nombre' => 'QA45 prospecto', 'telefono' => '+51999045045', 'etapa' => 'Nuevo', 'wa_valid' => 1], true);

        return $this->created['prospects'][] = $id;
    }

    /**
     * @param array<string, mixed> $o
     */
    private function product(int $tenantId, array $o = []): int
    {
        $id = (int) (new ProductModel())->insert($o + ['tenant_id' => $tenantId, 'sku' => 'QA45-' . bin2hex(random_bytes(3)), 'nombre' => 'QA45 producto', 'precio' => 100, 'moneda' => 'USD', 'activo' => 1], true);

        return $this->created['products'][] = $id;
    }

    /**
     * @param array<string, mixed> $o
     */
    private function agent(int $tenantId, array $o = []): int
    {
        $id = (int) (new AiAgentModel())->insert($o + [
            'tenant_id' => $tenantId, 'nombre' => 'QA45 IA', 'rol' => 'ventas', 'provider' => 'ollama', 'model' => 'llama3.2',
            'system_prompt' => 'QA', 'max_descuento_pct' => 10, 'activo' => 0,
        ], true);

        return $this->created['agents'][] = $id;
    }

    /**
     * @param array<string, mixed> $o
     */
    private function doc(int $tenantId, array $o = []): int
    {
        $id = (int) (new KnowledgeDocModel())->insert($o + ['tenant_id' => $tenantId, 'titulo' => 'QA45 doc', 'tipo' => 'faq', 'contenido' => 'QA', 'estado' => 'activo'], true);

        return $this->created['docs'][] = $id;
    }

    private function quote(int $tenantId, int $prospectId, int $productId): int
    {
        TenantContext::set($tenantId, (int) $this->u['alfa']['id'], 'tenant_admin');

        return (new \App\Libraries\QuoteService())->create($tenantId, $prospectId, [$productId => 1], 0, null);
    }

    /**
     * @param array<string, mixed> $o
     */
    private function ticket(int $tenantId, int $prospectId, array $o = []): int
    {
        return (int) (new TicketModel())->insert($o + ['tenant_id' => $tenantId, 'prospect_id' => $prospectId, 'asunto' => 'QA45 ticket', 'prioridad' => 'media', 'estado' => 'abierto'], true);
    }

    /**
     * @return array<string, mixed>
     */
    private function session(string $who): array
    {
        $user = $this->u[$who];
        TenantContext::set($user['tenant_id'] === null ? null : (int) $user['tenant_id'], (int) $user['id'], (string) $user['rol']);

        return ['user_id' => (int) $user['id'], 'tenant_id' => $user['tenant_id'] === null ? null : (int) $user['tenant_id'], 'rol' => (string) $user['rol'], 'nombre' => (string) $user['nombre']];
    }

    /**
     * @param array<string, string> $headers
     */
    private function getAs(string $who, string $url, array $headers = []): TestResponse
    {
        return $this->withSession($this->session($who))->withHeaders($headers)->get($url);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function postAs(string $who, string $url, array $data = []): TestResponse
    {
        return $this->withSession($this->session($who))->withHeaders(self::AJAX)->post($url, [csrf_token() => csrf_hash()] + $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(TestResponse $res): array
    {
        return json_decode($res->getJSON(), true);
    }
}
