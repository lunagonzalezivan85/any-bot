<?php

use App\Libraries\TenantContext;
use App\Models\ActivityModel;
use App\Models\FindingModel;
use App\Models\NotificationModel;
use App\Models\ProspectModel;
use App\Models\SearchModel;
use App\Models\UserModel;
use App\Models\WaMessageModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class DashboardTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private array $alfaUser;
    private array $betaUser;

    private array $createdProspectIds     = [];
    private array $createdFindingIds      = [];
    private array $createdSearchIds       = [];
    private array $createdMessageIds      = [];
    private array $createdActivityIds     = [];
    private array $createdNotificationIds = [];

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

        if ($this->createdNotificationIds !== []) {
            $nm = new NotificationModel();
            foreach ($this->createdNotificationIds as $id) {
                $nm->delete($id);
            }
            $this->createdNotificationIds = [];
        }
        if ($this->createdActivityIds !== []) {
            $am = new ActivityModel();
            foreach ($this->createdActivityIds as $id) {
                $am->delete($id);
            }
            $this->createdActivityIds = [];
        }
        if ($this->createdMessageIds !== []) {
            $wm = new WaMessageModel();
            foreach ($this->createdMessageIds as $id) {
                $wm->delete($id);
            }
            $this->createdMessageIds = [];
        }
        if ($this->createdFindingIds !== []) {
            $fm = new FindingModel();
            foreach ($this->createdFindingIds as $id) {
                $fm->delete($id);
            }
            $this->createdFindingIds = [];
        }
        if ($this->createdSearchIds !== []) {
            $sm = new SearchModel();
            foreach ($this->createdSearchIds as $id) {
                $sm->delete($id);
            }
            $this->createdSearchIds = [];
        }
        if ($this->createdProspectIds !== []) {
            $pm = new ProspectModel();
            foreach ($this->createdProspectIds as $id) {
                $pm->delete($id, true);
            }
            $this->createdProspectIds = [];
        }

        TenantContext::clear();
    }

    private function actingAs(array $user): array
    {
        return [
            'user_id'   => (int) $user['id'],
            'tenant_id' => (int) $user['tenant_id'],
            'rol'       => $user['rol'],
            'nombre'    => $user['nombre'],
        ];
    }

    public function testDashboardDisplaysTenantMetricsAndIsolatesOtherTenant(): void
    {
        $alfaTenantId = (int) $this->alfaUser['tenant_id'];
        $alfaUserId   = (int) $this->alfaUser['id'];
        $betaTenantId = (int) $this->betaUser['tenant_id'];
        $betaUserId   = (int) $this->betaUser['id'];

        // Seed Alfa data
        $searchIdAlfa = (new SearchModel())->insert([
            'tenant_id' => $alfaTenantId,
            'user_id'   => $alfaUserId,
            'rubro'     => 'Odontología',
            'zona'      => 'Centro',
            'fuentes'   => json_encode(['google_maps']),
            'estado'    => 'done',
        ]);
        $this->createdSearchIds[] = (int) $searchIdAlfa;

        $findingIdAlfa = (new FindingModel())->insert([
            'tenant_id'  => $alfaTenantId,
            'search_id'  => (int) $searchIdAlfa,
            'nombre'     => 'Hallazgo Alfa Pendiente',
            'telefono'   => '+5491111110001',
            'fuente'     => 'google_maps',
            'convertido' => 0,
        ]);
        $this->createdFindingIds[] = (int) $findingIdAlfa;

        $prospectIdAlfa = (new ProspectModel())->insert([
            'tenant_id'   => $alfaTenantId,
            'assigned_to' => $alfaUserId,
            'nombre'      => 'Prospecto Alfa Dashboard',
            'telefono'    => '+5491111110002',
            'fuente'      => 'FuenteAlfaUnica',
            'etapa'       => 'Ganado',
        ]);
        $this->createdProspectIds[] = (int) $prospectIdAlfa;

        $msgIdAlfa = (new WaMessageModel())->insert([
            'tenant_id'   => $alfaTenantId,
            'prospect_id' => (int) $prospectIdAlfa,
            'user_id'     => $alfaUserId,
            'direccion'   => 'out',
            'tipo'        => 'text',
            'cuerpo'      => 'Hola Alfa',
            'estado'      => 'sent',
        ]);
        $this->createdMessageIds[] = (int) $msgIdAlfa;

        $actIdAlfa = (new ActivityModel())->insert([
            'tenant_id'   => $alfaTenantId,
            'prospect_id' => (int) $prospectIdAlfa,
            'user_id'     => $alfaUserId,
            'tipo'        => 'nota',
            'detalle'     => 'Actividad exclusiva Alfa TSK22',
        ]);
        $this->createdActivityIds[] = (int) $actIdAlfa;

        // Seed Beta data (must NOT leak into Alfa dashboard)
        $prospectIdBeta = (new ProspectModel())->insert([
            'tenant_id'   => $betaTenantId,
            'assigned_to' => $betaUserId,
            'nombre'      => 'Prospecto Beta Oculto',
            'telefono'    => '+5491122220001',
            'fuente'      => 'FuenteBetaSecreta',
            'etapa'       => 'Interesado',
        ]);
        $this->createdProspectIds[] = (int) $prospectIdBeta;

        $actIdBeta = (new ActivityModel())->insert([
            'tenant_id'   => $betaTenantId,
            'prospect_id' => (int) $prospectIdBeta,
            'user_id'     => $betaUserId,
            'tipo'        => 'nota',
            'detalle'     => 'Actividad secreta Beta TSK22',
        ]);
        $this->createdActivityIds[] = (int) $actIdBeta;

        $res = $this->withSession($this->actingAs($this->alfaUser))->get('/dashboard');
        $res->assertStatus(200);
        $res->assertSee('Dashboard');
        $res->assertSee('Embudo de conversión');
        $res->assertSee('Fuentes que más convierten');
        $res->assertSee('FuenteAlfaUnica');
        $res->assertSee('Actividad exclusiva Alfa TSK22');
        $res->assertSee('Prospecto Alfa Dashboard');

        // Tenant isolation assertions
        $res->assertDontSee('FuenteBetaSecreta');
        $res->assertDontSee('Actividad secreta Beta TSK22');
        $res->assertDontSee('Prospecto Beta Oculto');
    }

    public function testNotificationsUnreadReadAllAndTenantIsolation(): void
    {
        $alfaTenantId = (int) $this->alfaUser['tenant_id'];
        $betaTenantId = (int) $this->betaUser['tenant_id'];

        $notifModel = new NotificationModel();
        $alfaNotif1 = $notifModel->insert([
            'tenant_id' => $alfaTenantId,
            'user_id'   => (int) $this->alfaUser['id'],
            'tipo'      => 'wa_inbound',
            'payload'   => json_encode(['mensaje' => 'Mensaje nuevo Alfa 1']),
            'leida'     => 0,
        ]);
        $this->createdNotificationIds[] = (int) $alfaNotif1;

        $alfaNotif2 = $notifModel->insert([
            'tenant_id' => $alfaTenantId,
            'user_id'   => null,
            'tipo'      => 'wa_inbound',
            'payload'   => json_encode(['mensaje' => 'Mensaje nuevo Alfa 2']),
            'leida'     => 0,
        ]);
        $this->createdNotificationIds[] = (int) $alfaNotif2;

        $betaNotif = $notifModel->insert([
            'tenant_id' => $betaTenantId,
            'user_id'   => (int) $this->betaUser['id'],
            'tipo'      => 'wa_inbound',
            'payload'   => json_encode(['mensaje' => 'Mensaje secreto Beta']),
            'leida'     => 0,
        ]);
        $this->createdNotificationIds[] = (int) $betaNotif;

        // 1. Alfa unread should include only Alfa's 2 notifications
        $unreadAlfa = $this->withSession($this->actingAs($this->alfaUser))->get('/notifications/unread');
        $unreadAlfa->assertStatus(200);
        $jsonAlfa = json_decode($unreadAlfa->getJSON(), true);
        $this->assertTrue($jsonAlfa['ok']);
        $this->assertGreaterThanOrEqual(2, $jsonAlfa['data']['count']);

        $alfaIds = array_column($jsonAlfa['data']['items'], 'id');
        $this->assertContains((int) $alfaNotif1, $alfaIds);
        $this->assertContains((int) $alfaNotif2, $alfaIds);
        $this->assertNotContains((int) $betaNotif, $alfaIds);

        // 2. Alfa marks all as read
        $readAllAlfa = $this->withSession($this->actingAs($this->alfaUser))->post('/notifications/read-all', [
            csrf_token() => csrf_hash(),
        ]);
        $readAllAlfa->assertStatus(200);
        $readJson = json_decode($readAllAlfa->getJSON(), true);
        $this->assertTrue($readJson['ok']);
        $this->assertGreaterThanOrEqual(2, $readJson['data']['updated']);

        // 3. Alfa unread is now 0
        $unreadAfter = $this->withSession($this->actingAs($this->alfaUser))->get('/notifications/unread');
        $unreadAfter->assertStatus(200);
        $afterJson = json_decode($unreadAfter->getJSON(), true);
        $this->assertTrue($afterJson['ok']);
        $this->assertSame(0, $afterJson['data']['count']);
        $this->assertSame([], $afterJson['data']['items']);

        // 4. Beta notification is still unread (tenant isolation)
        $unreadBeta = $this->withSession($this->actingAs($this->betaUser))->get('/notifications/unread');
        $unreadBeta->assertStatus(200);
        $betaJson = json_decode($unreadBeta->getJSON(), true);
        $this->assertTrue($betaJson['ok']);
        $betaIds = array_column($betaJson['data']['items'], 'id');
        $this->assertContains((int) $betaNotif, $betaIds);
    }
}
