<?php

use App\Controllers\Chat;
use App\Libraries\TenantContext;
use App\Libraries\WaClient;
use App\Models\ActivityModel;
use App\Models\ProspectModel;
use App\Models\UserModel;
use App\Models\WaMessageModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class ChatTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private array $alfaUser;
    private array $betaUser;

    protected function setUp(): void
    {
        parent::setUp();
        $userModel      = new UserModel();
        $this->alfaUser = $userModel->where('email', 'admin@alfa.local')->first();
        $this->betaUser = $userModel->where('email', 'admin@beta.local')->first();
        $this->assertNotNull($this->alfaUser);
        $this->assertNotNull($this->betaUser);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        Chat::setWaClient(null);
        TenantContext::clear();
    }

    private function sessionFor(array $user): array
    {
        return [
            'user_id'   => (int) $user['id'],
            'tenant_id' => (int) $user['tenant_id'],
            'rol'       => $user['rol'],
            'nombre'    => $user['nombre'] ?? 'Test',
        ];
    }

    private function createTestProspect(int $tenantId, array $overrides = []): int
    {
        $model = new ProspectModel();

        return (int) $model->insert(array_merge([
            'tenant_id' => $tenantId,
            'nombre'    => 'Prospecto Chat Test',
            'telefono'  => '+5491155550199',
            'etapa'     => 'Nuevo',
            'wa_valid'  => 1,
        ], $overrides), true);
    }

    public function testChatInboxReturns200EvenWhenWaServiceOffline(): void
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

        $res = $this->withSession($this->sessionFor($this->alfaUser))->get('/chat');

        $res->assertStatus(200);
        $res->assertSee('WhatsApp 1-a-1');
        $res->assertSee('Servicio de WhatsApp desconectado');
    }

    public function testTenantIsolationBlocksCrossTenantProspectChatAndSend(): void
    {
        $alfaTenantId = (int) $this->alfaUser['tenant_id'];
        $prospectId   = $this->createTestProspect($alfaTenantId, ['nombre' => 'Cliente Secreto Alfa']);

        try {
            $mock = $this->createMock(WaClient::class);
            $mock->method('getSession')->willReturn([
                'ok'      => true,
                'data'    => ['estado' => 'connected', 'qr' => null],
                'error'   => null,
                'offline' => false,
            ]);
            $mock->method('getUnread')->willReturn([
                'ok'      => true,
                'data'    => ['conversaciones_no_leidas' => 0],
                'error'   => null,
                'offline' => false,
            ]);
            $mock->expects($this->never())->method('sendMessage');
            Chat::setWaClient($mock);

            // Beta cannot view Alfa's prospect chat
            $threw404 = false;
            try {
                $this->withSession($this->sessionFor($this->betaUser))
                    ->get('/chat/prospect/' . $prospectId);
            } catch (PageNotFoundException) {
                $threw404 = true;
            }
            $this->assertTrue($threw404, 'Expected 404 PageNotFoundException for cross-tenant prospect chat.');

            // Beta cannot send message to Alfa's prospect
            $sendRes = $this->withSession($this->sessionFor($this->betaUser))
                ->post('/chat/send', [
                    csrf_token()  => csrf_hash(),
                    'prospect_id' => $prospectId,
                    'tipo'        => 'text',
                    'body'        => 'Intento cross-tenant',
                ]);
            $sendRes->assertRedirectTo(site_url('chat'));
            $sendRes->assertSessionHas('error', 'Prospecto no encontrado.');

            $msgCount = (new WaMessageModel())
                ->where('prospect_id', $prospectId)
                ->countAllResults();
            $this->assertSame(0, $msgCount);
        } finally {
            (new ProspectModel())->delete($prospectId, true);
        }
    }

    /**
     * R-I: eliminar un prospecto archiva su chat. Los mensajes, actividades, cotizaciones y tickets se conservan,
     * desaparece de la bandeja y ya no se le puede escribir desde la app.
     */
    public function testDeletingProspectArchivesChatAndBlocksSending(): void
    {
        $tenantId   = (int) $this->alfaUser['tenant_id'];
        $session    = $this->sessionFor($this->alfaUser);
        $prospectId = $this->createTestProspect($tenantId, ['nombre' => 'Cliente Archivado RI', 'telefono' => '+50588887777']);
        $db         = db_connect();
        $newId      = null;

        try {
            $msgId = (int) (new WaMessageModel())->insert([
                'tenant_id' => $tenantId, 'prospect_id' => $prospectId, 'direccion' => 'in', 'tipo' => 'text',
                'cuerpo' => 'Hola, historial R-I', 'estado' => 'delivered',
            ], true);
            $db->table('quotes')->insert(['tenant_id' => $tenantId, 'prospect_id' => $prospectId, 'items_json' => '[]', 'estado' => 'borrador', 'total' => 10]);
            $quoteId = (int) $db->insertID();
            $db->table('tickets')->insert(['tenant_id' => $tenantId, 'prospect_id' => $prospectId, 'asunto' => 'Ticket R-I', 'estado' => 'abierto', 'prioridad' => 'media']);
            $ticketId = (int) $db->insertID();

            $mock = $this->createMock(WaClient::class);
            $mock->method('getSession')->willReturn(['ok' => true, 'data' => ['estado' => 'connected', 'qr' => null], 'error' => null, 'offline' => false]);
            $mock->method('getUnread')->willReturn(['ok' => true, 'data' => ['conversaciones_no_leidas' => 0], 'error' => null, 'offline' => false]);
            $mock->expects($this->never())->method('sendMessage');
            Chat::setWaClient($mock);

            $this->withSession($session)->post('/prospects/delete/' . $prospectId, [csrf_token() => csrf_hash()])
                ->assertRedirectTo(site_url('prospects'));

            // Archivado, no borrado: el prospecto sale de la app pero la fila y su historial siguen.
            $this->assertNull((new ProspectModel())->find($prospectId));
            $this->assertNotNull((new ProspectModel())->withDeleted()->find($prospectId)['deleted_at']);
            $this->assertNotNull((new WaMessageModel())->find($msgId));
            $this->assertSame(1, $db->table('quotes')->where('id', $quoteId)->countAllResults());
            $this->assertSame(1, $db->table('tickets')->where('id', $ticketId)->countAllResults());

            // Fuera de la bandeja y sin poder abrir el chat ni escribirle.
            $this->withSession($session)->get('/chat')->assertDontSee('Cliente Archivado RI');
            $threw404 = false;
            try {
                $this->withSession($session)->get('/chat/prospect/' . $prospectId);
            } catch (PageNotFoundException) {
                $threw404 = true;
            }
            $this->assertTrue($threw404);
            $this->withSession($session)->post('/chat/send', [
                csrf_token() => csrf_hash(), 'prospect_id' => $prospectId, 'tipo' => 'text', 'body' => 'No debe salir',
            ])->assertSessionHas('error', 'Prospecto no encontrado.');
            $this->assertSame(1, (new WaMessageModel())->where('prospect_id', $prospectId)->countAllResults());

            // El mismo número puede volver a cargarse como prospecto nuevo (chat limpio).
            $this->withSession($session)->post('/prospects/store', [
                csrf_token() => csrf_hash(), 'nombre' => 'Cliente Vuelve RI', 'telefono' => '+505 8888 7777',
            ]);
            $new   = (new ProspectModel())->forTenant($tenantId)->where('telefono', '+50588887777')->first();
            $newId = $new['id'] ?? null;
            $this->assertNotNull($newId);
            $this->assertNotSame($prospectId, (int) $newId);
        } finally {
            // Purga el prospecto: la FK borra en cascada su mensaje, cotización y ticket de prueba.
            if ($newId !== null) {
                (new ProspectModel())->delete((int) $newId, true);
            }
            (new ProspectModel())->delete($prospectId, true);
        }
    }

    public function testSendBlockedWhenProspectHasWaValidZero(): void
    {
        $tenantId   = (int) $this->alfaUser['tenant_id'];
        $prospectId = $this->createTestProspect($tenantId, ['wa_valid' => 0]);

        try {
            $mock = $this->createMock(WaClient::class);
            $mock->expects($this->never())->method('sendMessage');
            Chat::setWaClient($mock);

            $res = $this->withSession($this->sessionFor($this->alfaUser))
                ->post('/chat/send', [
                    csrf_token()  => csrf_hash(),
                    'prospect_id' => $prospectId,
                    'tipo'        => 'text',
                    'body'        => 'Hola',
                ]);

            $res->assertRedirectTo(site_url('chat/prospect/' . $prospectId));
            $res->assertSessionHas('error', 'Este prospecto no tiene WhatsApp válido. El chat está deshabilitado.');

            $msgCount = (new WaMessageModel())->where('prospect_id', $prospectId)->countAllResults();
            $this->assertSame(0, $msgCount);
        } finally {
            (new ProspectModel())->delete($prospectId, true);
        }
    }

    public function testSendPersistsMessageAndActivityWithMockedWaClient(): void
    {
        $tenantId   = (int) $this->alfaUser['tenant_id'];
        $prospectId = $this->createTestProspect($tenantId, ['wa_valid' => 1]);

        try {
            $mock = $this->createMock(WaClient::class);
            $mock->expects($this->once())
                ->method('sendMessage')
                ->with($this->callback(static function (array $payload) use ($tenantId, $prospectId): bool {
                    return $payload['tenant_id'] === $tenantId
                        && $payload['prospect_id'] === $prospectId
                        && $payload['to'] === '+5491155550199'
                        && $payload['tipo'] === 'text'
                        && $payload['body'] === 'Hola, te contactamos de ARM';
                }))
                ->willReturn([
                    'ok'      => true,
                    'data'    => ['wa_msg_id' => 'wamid_test_123'],
                    'error'   => null,
                    'offline' => false,
                ]);
            Chat::setWaClient($mock);

            $res = $this->withSession($this->sessionFor($this->alfaUser))
                ->post('/chat/send', [
                    csrf_token()  => csrf_hash(),
                    'prospect_id' => $prospectId,
                    'tipo'        => 'text',
                    'body'        => 'Hola, te contactamos de ARM',
                ]);

            $res->assertRedirectTo(site_url('chat/prospect/' . $prospectId));
            $res->assertSessionHas('success', 'Mensaje enviado por WhatsApp.');

            $msg = (new WaMessageModel())
                ->where('tenant_id', $tenantId)
                ->where('prospect_id', $prospectId)
                ->first();
            $this->assertNotNull($msg);
            $this->assertSame('out', $msg['direccion']);
            $this->assertSame('sent', $msg['estado']);
            $this->assertSame('wamid_test_123', $msg['wa_msg_id']);
            $this->assertSame('Hola, te contactamos de ARM', $msg['cuerpo']);

            $act = (new ActivityModel())
                ->where('tenant_id', $tenantId)
                ->where('prospect_id', $prospectId)
                ->where('tipo', 'wa_sent')
                ->first();
            $this->assertNotNull($act);
        } finally {
            (new WaMessageModel())->where('prospect_id', $prospectId)->delete();
            (new ActivityModel())->where('prospect_id', $prospectId)->delete();
            (new ProspectModel())->delete($prospectId, true);
        }
    }

    public function testSendHandlesLimitReachedAndNotOnWhatsappErrors(): void
    {
        $tenantId   = (int) $this->alfaUser['tenant_id'];
        $prospectId = $this->createTestProspect($tenantId, ['wa_valid' => 1]);

        try {
            // 1. limit_reached
            $mockLimit = $this->createMock(WaClient::class);
            $mockLimit->expects($this->once())
                ->method('sendMessage')
                ->willReturn([
                    'ok'      => false,
                    'data'    => null,
                    'error'   => 'limit_reached',
                    'offline' => false,
                ]);
            Chat::setWaClient($mockLimit);

            $resLimit = $this->withSession($this->sessionFor($this->alfaUser))
                ->post('/chat/send', [
                    csrf_token()  => csrf_hash(),
                    'prospect_id' => $prospectId,
                    'tipo'        => 'text',
                    'body'        => 'Primer mensaje',
                ]);

            $resLimit->assertRedirectTo(site_url('chat/prospect/' . $prospectId));
            $resLimit->assertSessionHas('error', 'Límite diario de conversaciones nuevas alcanzado. Intenta mañana.');
            $stillValid = (new ProspectModel())->find($prospectId);
            $this->assertSame(1, (int) $stillValid['wa_valid']);

            // 2. not_on_whatsapp -> marks wa_valid = 0
            $mockNotWa = $this->createMock(WaClient::class);
            $mockNotWa->expects($this->once())
                ->method('sendMessage')
                ->willReturn([
                    'ok'      => false,
                    'data'    => null,
                    'error'   => 'not_on_whatsapp',
                    'offline' => false,
                ]);
            Chat::setWaClient($mockNotWa);

            $resNotWa = $this->withSession($this->sessionFor($this->alfaUser))
                ->post('/chat/send', [
                    csrf_token()  => csrf_hash(),
                    'prospect_id' => $prospectId,
                    'tipo'        => 'text',
                    'body'        => 'Segundo intento',
                ]);

            $resNotWa->assertRedirectTo(site_url('chat/prospect/' . $prospectId));
            $resNotWa->assertSessionHas('error', 'El número no está registrado en WhatsApp. Se deshabilitó el chat para este prospecto.');

            $updated = (new ProspectModel())->find($prospectId);
            $this->assertSame(0, (int) $updated['wa_valid']);
        } finally {
            (new WaMessageModel())->where('prospect_id', $prospectId)->delete();
            (new ProspectModel())->delete($prospectId, true);
        }
    }
}
