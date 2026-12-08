<?php

use App\Controllers\Chat;
use App\Controllers\Quotes;
use App\Libraries\TenantContext;
use App\Libraries\WaClient;
use App\Models\AiAgentModel;
use App\Models\ProductModel;
use App\Models\ProspectModel;
use App\Models\QuoteModel;
use App\Models\TicketModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;

/**
 * TSK-44 — Cotizaciones, tickets de soporte y Pausar/Reactivar IA.
 *
 * @internal
 */
final class SalesTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const AJAX = ['X-Requested-With' => 'XMLHttpRequest'];

    /** @var array<string, mixed> */
    private array $alfa;

    /** @var array<string, mixed> */
    private array $beta;

    /** @var array<string, list<int>> */
    private array $created = ['prospects' => [], 'products' => [], 'agents' => []];

    protected function setUp(): void
    {
        parent::setUp();
        $this->alfa = (new UserModel())->where('email', 'admin@alfa.local')->first();
        $this->beta = (new UserModel())->where('email', 'admin@beta.local')->first();
    }

    protected function tearDown(): void
    {
        $db = db_connect();
        if ($this->created['prospects'] !== []) {
            foreach (['wa_messages', 'activities', 'quotes', 'tickets', 'prospects'] as $table) {
                $db->table($table)->whereIn($table === 'prospects' ? 'id' : 'prospect_id', $this->created['prospects'])->delete();
            }
        }
        if ($this->created['products'] !== []) {
            $db->table('products')->whereIn('id', $this->created['products'])->delete();
        }
        if ($this->created['agents'] !== []) {
            $db->table('ai_agents')->whereIn('id', $this->created['agents'])->delete();
        }
        Quotes::setWaClient(null);
        Chat::setWaClient(null);
        TenantContext::clear();
        session()->destroy();
        parent::tearDown();
    }

    public function testPagesAndNavigationForAdminAndAgente(): void
    {
        $this->get('/quotes')->assertRedirect();

        $agente = (new UserModel())->where('email', 'agente@alfa.local')->first();
        foreach ([$this->alfa, $agente] as $user) {
            foreach (['/quotes' => 'Cotizaciones', '/quotes/new' => 'Nueva cotización', '/tickets' => 'Tickets de soporte'] as $url => $text) {
                $res = $this->getAs($user)->get($url);
                $res->assertStatus(200);
                $res->assertSee($text);
            }
        }

        $res = $this->getAs($this->alfa)->get('/tickets');
        $res->assertSee(site_url('quotes'), null);
        $res->assertSee('Agentes IA');
        $this->getAs($agente)->get('/tickets')->assertDontSee('Agentes IA');
    }

    public function testManualQuoteUsesCatalogPricesAndRejectsForeignOrInvalidItems(): void
    {
        $tenantId = (int) $this->alfa['tenant_id'];
        $pid      = $this->prospect($tenantId);
        $pro      = $this->product($tenantId, ['precio' => 120.00, 'payment_url' => 'https://pay.example/pro']);
        $bas      = $this->product($tenantId, ['precio' => 50.00]);
        $inactive = $this->product($tenantId, ['activo' => 0]);
        $soles    = $this->product($tenantId, ['moneda' => 'PEN']);
        $foreign  = $this->product((int) $this->beta['tenant_id'], ['precio' => 1.00]);

        $bad = [
            [[$pro => 1], ['descuento_pct' => '150'], 'descuento'],
            [[$pro => -1], [], 'enteros entre 0 y 1000'],
            [[$pro => 0], [], 'al menos un producto'],
            [[$inactive => 1], [], 'no existen o no están activos'],
            [[$foreign => 1], [], 'no existen o no están activos'],
            [[$pro => 1, $soles => 1], [], 'misma moneda'],
        ];
        foreach ($bad as [$qty, $extra, $msg]) {
            $res = $this->postAs($this->alfa, '/quotes', ['prospect_id' => $pid, 'qty' => $qty] + $extra);
            $res->assertStatus(422);
            $this->assertStringContainsString($msg, (string) $this->json($res)['error']);
        }
        $this->postAs($this->beta, '/quotes', ['prospect_id' => $pid, 'qty' => [$foreign => 1]])->assertStatus(404);

        $ok = $this->postAs($this->alfa, '/quotes', [
            'prospect_id' => $pid, 'qty' => [$pro => 2, $bas => 1, $inactive => 0], 'descuento_pct' => '10', 'precio' => '1',
        ]);
        $ok->assertStatus(200);
        $quote = (new QuoteModel())->find((int) $this->json($ok)['data']['id']);
        $this->assertSame($tenantId, (int) $quote['tenant_id']);
        $this->assertSame('borrador', $quote['estado']);
        $this->assertSame(0, (int) $quote['created_by_ai']);
        $this->assertSame('261.00', $quote['total'], '(2×120 + 50) − 10 %');
        $this->assertSame('https://pay.example/pro', $quote['payment_url']);
        $items = json_decode($quote['items_json'], true);
        $this->assertSame([[$pro, 2, 120], [$bas, 1, 50]], array_map(static fn ($i) => [$i['product_id'], $i['qty'], $i['precio']], $items));

        $show = $this->getAs($this->alfa)->get('/quotes/' . $quote['id']);
        $show->assertStatus(200);
        $show->assertSee('261,00 USD');
        $this->assertNotFound(fn () => $this->getAs($this->beta)->get('/quotes/' . $quote['id']));
    }

    public function testQuoteStatesMoveForwardAndWinTheProspect(): void
    {
        $tenantId = (int) $this->alfa['tenant_id'];
        $pid      = $this->prospect($tenantId, ['etapa' => 'Negociacion']);
        $id       = $this->quote($tenantId, $pid);

        $this->postAs($this->alfa, "/quotes/{$id}/estado", ['estado' => 'enviada'])->assertStatus(200);
        $this->postAs($this->alfa, "/quotes/{$id}/estado", ['estado' => 'borrador'])->assertStatus(422);
        $this->postAs($this->alfa, "/quotes/{$id}/estado", ['estado' => 'cancelada'])->assertStatus(422);
        $this->assertSame('Negociacion', (new ProspectModel())->find($pid)['etapa']);

        $this->assertNotFound(fn () => $this->postAs($this->beta, "/quotes/{$id}/estado", ['estado' => 'pagada']));
        $this->assertSame('enviada', (new QuoteModel())->find($id)['estado']);

        $this->postAs($this->alfa, "/quotes/{$id}/estado", ['estado' => 'aceptada'])->assertStatus(200);
        $this->assertSame('Ganado', (new ProspectModel())->find($pid)['etapa']);
        $this->assertTrue(db_connect()->table('activities')->where(['prospect_id' => $pid, 'tipo' => 'etapa'])
            ->like('detalle', 'a Ganado (cotización #' . $id . ' aceptada)')->countAllResults() === 1);

        $this->postAs($this->alfa, "/quotes/{$id}/estado", ['estado' => 'pagada'])->assertStatus(200);
        $this->assertSame(1, db_connect()->table('activities')->where(['prospect_id' => $pid, 'tipo' => 'etapa'])->countAllResults(), 'ya estaba Ganado');
    }

    public function testSendQuoteByWhatsappLogsMessageAndPausesAi(): void
    {
        $tenantId = (int) $this->alfa['tenant_id'];
        $pid      = $this->prospect($tenantId);
        $id       = $this->quote($tenantId, $pid);
        $this->agent($tenantId);

        $sent = [];
        $wa   = $this->createMock(WaClient::class);
        $wa->method('sendMessage')->willReturnCallback(static function (array $p) use (&$sent): array {
            $sent[] = $p;

            return ['ok' => true, 'data' => ['wa_msg_id' => 'wa-q1'], 'error' => null, 'offline' => false];
        });
        Quotes::setWaClient($wa);

        $this->postAs($this->alfa, "/quotes/{$id}/send")->assertStatus(200);
        $this->assertSame('+51999000111', $sent[0]['to']);
        $this->assertStringContainsString("Cotización #{$id}\n• 2 x Plan QA: 200.00 USD\nTotal: 200.00 USD", $sent[0]['body']);
        $this->assertSame('enviada', (new QuoteModel())->find($id)['estado']);
        $msg = db_connect()->table('wa_messages')->where('prospect_id', $pid)->get()->getRowArray();
        $this->assertSame(['out', 'wa-q1', (string) $this->alfa['id']], [$msg['direccion'], $msg['wa_msg_id'], $msg['user_id']]);
        $this->assertSame(1, (int) (new ProspectModel())->find($pid)['ai_paused'], 'R-M: respuesta humana pausa la IA');

        $offline = $this->createMock(WaClient::class);
        $offline->method('sendMessage')->willReturn(['ok' => false, 'data' => null, 'error' => 'x', 'offline' => true]);
        Quotes::setWaClient($offline);
        $res = $this->postAs($this->alfa, "/quotes/{$id}/send");
        $res->assertStatus(502);
        $this->assertStringContainsString('no está disponible', (string) $this->json($res)['error']);

        // H-4: prospecto sin WhatsApp válido es error del usuario (422), no del servicio (502).
        (new ProspectModel())->update($pid, ['wa_valid' => 0]);
        $res = $this->postAs($this->alfa, "/quotes/{$id}/send");
        $res->assertStatus(422);
        $this->assertStringContainsString('WhatsApp válido', (string) $this->json($res)['error']);
    }

    public function testTicketsCrudFiltersAndIsolation(): void
    {
        $tenantId = (int) $this->alfa['tenant_id'];
        $pid      = $this->prospect($tenantId);
        $agente   = (new UserModel())->where('email', 'agente@alfa.local')->first();

        $this->postAs($this->alfa, '/tickets', ['prospect_id' => $pid, 'asunto' => 'No enciende', 'prioridad' => 'urgente'])->assertStatus(422);
        $this->postAs($this->beta, '/tickets', ['prospect_id' => $pid, 'asunto' => 'Cruzado', 'prioridad' => 'alta'])->assertStatus(404);

        $ok = $this->postAs($this->alfa, '/tickets', [
            'prospect_id' => $pid, 'asunto' => 'No enciende el equipo', 'descripcion' => 'Desde ayer', 'prioridad' => 'alta', 'assigned_to' => $this->beta['id'],
        ]);
        $ok->assertStatus(200);
        $id     = (int) $this->json($ok)['data']['id'];
        $ticket = (new TicketModel())->find($id);
        $this->assertSame([$tenantId, 'abierto', 'alta', null], [(int) $ticket['tenant_id'], $ticket['estado'], $ticket['prioridad'], $ticket['assigned_to']], 'responsable de otro tenant se descarta');

        $this->postAs($this->alfa, "/tickets/{$id}", [
            'asunto' => 'No enciende el equipo', 'prioridad' => 'media', 'estado' => 'en_proceso', 'assigned_to' => $agente['id'],
        ])->assertStatus(200);
        $ticket = (new TicketModel())->find($id);
        $this->assertSame(['en_proceso', 'media', (int) $agente['id']], [$ticket['estado'], $ticket['prioridad'], (int) $ticket['assigned_to']]);
        $this->postAs($this->alfa, "/tickets/{$id}", ['asunto' => 'x', 'prioridad' => 'media', 'estado' => 'cerrado'])->assertStatus(422);

        $this->assertNotFound(fn () => $this->postAs($this->beta, "/tickets/{$id}", ['asunto' => 'Hackeado', 'prioridad' => 'baja', 'estado' => 'resuelto']));
        $this->assertNotFound(fn () => $this->getAs($this->beta)->get("/tickets/{$id}"));
        $this->assertSame('No enciende el equipo', (new TicketModel())->find($id)['asunto']);

        $mine = $this->getAs($agente)->get('/tickets?mios=1&estado=en_proceso');
        $mine->assertSee('No enciende el equipo');
        $this->getAs($agente)->get('/tickets?estado=resuelto')->assertDontSee('No enciende el equipo');
        $this->getAs($this->beta)->get('/tickets')->assertDontSee('No enciende el equipo');

        $ficha = $this->getAs($this->alfa)->get('/prospects/show/' . $pid);
        $ficha->assertSee('Tickets de soporte');
        $ficha->assertSee('No enciende el equipo');
    }

    public function testHandoffToggleAndChatButton(): void
    {
        $tenantId = (int) $this->alfa['tenant_id'];
        $pid      = $this->prospect($tenantId);
        Chat::setWaClient($this->offlineWa());

        $chat = $this->getAs($this->alfa)->get('/chat/prospect/' . $pid);
        $chat->assertDontSee('handoff/' . $pid . '/toggle'); // el botón; "Pausar IA" también sale en la ayuda (?)

        $this->agent($tenantId);
        $this->getAs($this->alfa)->get('/chat/prospect/' . $pid)->assertSee('handoff/' . $pid . '/toggle');

        $this->assertNotFound(fn () => $this->postAs($this->beta, "/handoff/{$pid}/toggle"));
        $this->assertSame(0, (int) (new ProspectModel())->find($pid)['ai_paused']);

        $res = $this->postAs($this->alfa, "/handoff/{$pid}/toggle");
        $res->assertStatus(200);
        $this->assertSame(1, $this->json($res)['data']['ai_paused']);
        $chat = $this->getAs($this->alfa)->get('/chat/prospect/' . $pid);
        $chat->assertSee('Reactivar IA');
        $chat->assertSee('IA pausada');

        $this->postAs($this->alfa, "/handoff/{$pid}/toggle")->assertStatus(200);
        $this->assertSame(0, (int) (new ProspectModel())->find($pid)['ai_paused']);
        $this->assertSame(2, db_connect()->table('activities')->where(['prospect_id' => $pid, 'tipo' => 'nota'])->like('detalle', 'IA ')->countAllResults());
    }

    public function testManualChatReplyPausesAiOnlyWhenTenantUsesAi(): void
    {
        $tenantId = (int) $this->alfa['tenant_id'];
        $pid      = $this->prospect($tenantId);
        $wa       = $this->offlineWa();
        $wa->method('sendMessage')->willReturn(['ok' => true, 'data' => ['wa_msg_id' => 'm1'], 'error' => null, 'offline' => false]);
        Chat::setWaClient($wa);
        $send = fn () => $this->postAs($this->alfa, '/chat/send', ['prospect_id' => $pid, 'tipo' => 'text', 'body' => 'Hola, soy Ana'])->assertStatus(200);

        $send();
        $this->assertSame(0, (int) (new ProspectModel())->find($pid)['ai_paused'], 'sin agentes IA activos no se pausa');

        $this->agent($tenantId);
        $send();
        $this->assertSame(1, (int) (new ProspectModel())->find($pid)['ai_paused']);
    }

    // ---------------------------------------------------------------- helpers

    private function assertNotFound(callable $fn): void
    {
        try {
            $fn();
            $this->fail('Se esperaba 404');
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
     * @param array<string, mixed> $override
     */
    private function prospect(int $tenantId, array $override = []): int
    {
        $id = (int) (new ProspectModel())->insert($override + [
            'tenant_id' => $tenantId, 'nombre' => 'QA Venta', 'telefono' => '+51999000111', 'etapa' => 'Nuevo', 'wa_valid' => 1,
        ], true);

        return $this->created['prospects'][] = $id;
    }

    /**
     * @param array<string, mixed> $override
     */
    private function product(int $tenantId, array $override = []): int
    {
        $id = (int) (new ProductModel())->insert($override + [
            'tenant_id' => $tenantId, 'sku' => 'QA-' . bin2hex(random_bytes(4)), 'nombre' => 'Plan QA', 'precio' => 100,
            'moneda' => 'USD', 'activo' => 1,
        ], true);

        return $this->created['products'][] = $id;
    }

    private function quote(int $tenantId, int $prospectId): int
    {
        $product = $this->product($tenantId);
        TenantContext::set($tenantId, (int) $this->alfa['id'], 'tenant_admin');

        return (new \App\Libraries\QuoteService())->create($tenantId, $prospectId, [$product => 2], 0, null);
    }

    private function agent(int $tenantId): void
    {
        $this->created['agents'][] = (int) (new AiAgentModel())->insert([
            'tenant_id' => $tenantId, 'nombre' => 'QA IA', 'rol' => 'ventas', 'provider' => 'ollama', 'model' => 'llama3.2',
            'system_prompt' => 'QA', 'max_descuento_pct' => 10, 'activo' => 1,
        ], true);
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    private function session(array $user): array
    {
        TenantContext::set((int) $user['tenant_id'], (int) $user['id'], (string) $user['rol']);

        return ['user_id' => (int) $user['id'], 'tenant_id' => (int) $user['tenant_id'], 'rol' => (string) $user['rol'], 'nombre' => (string) $user['nombre']];
    }

    /**
     * GET como página normal (FeatureTestTrait conserva los headers AJAX del POST anterior).
     *
     * @param array<string, mixed> $user
     */
    private function getAs(array $user): static
    {
        return $this->withSession($this->session($user))->withHeaders([]);
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $data
     */
    private function postAs(array $user, string $url, array $data = []): TestResponse
    {
        return $this->withSession($this->session($user))->withHeaders(self::AJAX)->post($url, [csrf_token() => csrf_hash()] + $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(TestResponse $res): array
    {
        return json_decode($res->getJSON(), true);
    }
}
