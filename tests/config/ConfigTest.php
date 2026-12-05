<?php

use App\Libraries\TenantContext;
use App\Models\DirectoryModel;
use App\Models\PlanModel;
use App\Models\TagModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use App\Models\WaTemplateModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class ConfigTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    /** @var array<string, mixed> */
    private array $alfaAdmin;

    /** @var array<string, mixed> */
    private array $betaAdmin;

    /** @var list<int> */
    private array $createdUserIds = [];

    /** @var list<int> */
    private array $createdTagIds = [];

    /** @var list<int> */
    private array $createdTemplateIds = [];

    /** @var list<int> */
    private array $createdDirectoryIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $userModel       = new UserModel();
        $this->alfaAdmin = $userModel->where('email', 'admin@alfa.local')->first();
        $this->betaAdmin = $userModel->where('email', 'admin@beta.local')->first();

        $this->assertNotNull($this->alfaAdmin);
        $this->assertNotNull($this->betaAdmin);
    }

    protected function tearDown(): void
    {
        foreach ($this->createdDirectoryIds as $id) {
            (new DirectoryModel())->delete($id);
        }
        foreach ($this->createdTemplateIds as $id) {
            (new WaTemplateModel())->delete($id);
        }
        foreach ($this->createdTagIds as $id) {
            (new TagModel())->delete($id);
        }
        foreach ($this->createdUserIds as $id) {
            (new UserModel())->delete($id);
        }

        TenantContext::clear();
        session()->destroy();
        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function actingAs(array $user): array
    {
        TenantContext::set((int) $user['tenant_id'], (int) $user['id'], (string) $user['rol']);

        return [
            'user_id'   => (int) $user['id'],
            'tenant_id' => (int) $user['tenant_id'],
            'rol'       => (string) $user['rol'],
            'nombre'    => (string) $user['nombre'],
        ];
    }

    public function testConfigDashboardAccessibleOnlyToTenantAdmin(): void
    {
        // Unauthenticated -> redirect to login
        $guest = $this->get('/config');
        $guest->assertRedirect();

        // Agente role -> blocked
        $agentSession = [
            'user_id'   => (int) (new UserModel())->where('email', 'agente@alfa.local')->first()['id'],
            'tenant_id' => (int) $this->alfaAdmin['tenant_id'],
            'rol'       => 'agente',
            'nombre'    => 'Agente Prueba',
        ];
        $blocked = $this->withSession($agentSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/config');
        $blocked->assertStatus(403);

        // Tenant admin -> 200 OK
        $ok = $this->withSession($this->actingAs($this->alfaAdmin))->get('/config');
        $ok->assertStatus(200);
        $ok->assertSee('Configuración del Tenant');
        $ok->assertSee('Agentes');
        $ok->assertSee('Etiquetas');
        $ok->assertSee('Plantillas WhatsApp');
        $ok->assertSee('Directorios locales');
    }

    public function testAgentsCreateRespectsPlanLimitAndToggle(): void
    {
        $tenantId    = (int) $this->alfaAdmin['tenant_id'];
        $tenant      = (new TenantModel())->find($tenantId);
        $planModel   = new PlanModel();
        $plan        = $planModel->find($tenant['plan_id']);
        $originalMax = (int) $plan['max_agentes'];

        $activeNow = (new UserModel())->forTenant($tenantId)->where('activo', 1)->countAllResults();
        // Allow exactly 1 more active user
        $planModel->update($plan['id'], ['max_agentes' => $activeNow + 1]);

        try {
            $session = $this->actingAs($this->alfaAdmin);
            $email1  = 'agente.test.' . uniqid() . '@alfa.local';
            $email2  = 'agente.limit.' . uniqid() . '@alfa.local';

            // First agent succeeds
            $res1 = $this->withSession($session)
                ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->post('/config/agents', [
                    csrf_token() => csrf_hash(),
                    'nombre'     => 'Agente Uno',
                    'email'      => $email1,
                    'password'   => 'Secret123!',
                ]);
            $res1->assertStatus(200);
            $json1 = json_decode($res1->getJSON(), true);
            $this->assertTrue($json1['ok']);
            $agentId = (int) $json1['data']['id'];
            $this->createdUserIds[] = $agentId;

            // Second agent hits plan limit (403)
            $res2 = $this->withSession($session)
                ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->post('/config/agents', [
                    csrf_token() => csrf_hash(),
                    'nombre'     => 'Agente Dos',
                    'email'      => $email2,
                    'password'   => 'Secret123!',
                ]);
            $res2->assertStatus(403);
            $json2 = json_decode($res2->getJSON(), true);
            $this->assertFalse($json2['ok']);
            $this->assertStringContainsString('Límite del plan alcanzado', (string) $json2['error']);
            $this->assertNull((new UserModel())->where('email', $email2)->first());

            // Deactivate first agent
            $toggleOff = $this->withSession($session)
                ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->post('/config/agents/' . $agentId . '/toggle', [
                    csrf_token() => csrf_hash(),
                ]);
            $toggleOff->assertStatus(200);
            $this->assertSame(0, (int) ((new UserModel())->find($agentId)['activo']));

            // Reactivate first agent
            $toggleOn = $this->withSession($session)
                ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->post('/config/agents/' . $agentId . '/toggle', [
                    csrf_token() => csrf_hash(),
                ]);
            $toggleOn->assertStatus(200);
            $this->assertSame(1, (int) ((new UserModel())->find($agentId)['activo']));
        } finally {
            $planModel->update($plan['id'], ['max_agentes' => $originalMax]);
        }
    }

    public function testTagsCrudAndTenantIsolation(): void
    {
        $alfaSession = $this->actingAs($this->alfaAdmin);
        $betaSession = $this->actingAs($this->betaAdmin);

        $create = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/tags', [
                csrf_token() => csrf_hash(),
                'nombre'     => 'VIP Alfa Test',
                'color'      => 'success',
            ]);
        $create->assertStatus(200);
        $tagId = (int) json_decode($create->getJSON(), true)['data']['id'];
        $this->createdTagIds[] = $tagId;

        // Alfa sees it
        $alfaList = $this->withSession($alfaSession)->get('/config/tags');
        $alfaList->assertStatus(200);
        $alfaList->assertSee('VIP Alfa Test');

        // Beta does NOT see it and CANNOT delete it
        $betaList = $this->withSession($betaSession)->get('/config/tags');
        $betaList->assertStatus(200);
        $betaList->assertDontSee('VIP Alfa Test');

        $betaDelete = $this->withSession($betaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/tags/' . $tagId . '/delete', [
                csrf_token() => csrf_hash(),
            ]);
        $betaDelete->assertStatus(404);
        $this->assertNotNull((new TagModel())->find($tagId));

        // Alfa deletes it
        $alfaDelete = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/tags/' . $tagId . '/delete', [
                csrf_token() => csrf_hash(),
            ]);
        $alfaDelete->assertStatus(200);
        $this->assertNull((new TagModel())->find($tagId));
    }

    public function testTemplatesCrudAndTenantIsolation(): void
    {
        $alfaSession = $this->actingAs($this->alfaAdmin);
        $betaSession = $this->actingAs($this->betaAdmin);

        $create = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/templates', [
                csrf_token() => csrf_hash(),
                'nombre'     => 'Bienvenida Test',
                'cuerpo'     => 'Hola, gracias por tu interés.',
            ]);
        $create->assertStatus(200);
        $tplId = (int) json_decode($create->getJSON(), true)['data']['id'];
        $this->createdTemplateIds[] = $tplId;

        // Beta cannot update Alfa's template
        $betaUpdate = $this->withSession($betaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/templates/' . $tplId, [
                csrf_token() => csrf_hash(),
                'nombre'     => 'Hackeada',
                'cuerpo'     => 'Texto ajeno',
            ]);
        $betaUpdate->assertStatus(404);

        // Alfa updates it
        $alfaUpdate = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/templates/' . $tplId, [
                csrf_token() => csrf_hash(),
                'nombre'     => 'Bienvenida Editada',
                'cuerpo'     => 'Hola, te contactamos de ARM.',
            ]);
        $alfaUpdate->assertStatus(200);
        $updated = (new WaTemplateModel())->find($tplId);
        $this->assertSame('Bienvenida Editada', $updated['nombre']);

        // Alfa deletes it
        $alfaDelete = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/templates/' . $tplId . '/delete', [
                csrf_token() => csrf_hash(),
            ]);
        $alfaDelete->assertStatus(200);
        $this->assertNull((new WaTemplateModel())->find($tplId));
    }

    public function testDirectoriesCrudJsonValidationAndTenantIsolation(): void
    {
        $alfaSession = $this->actingAs($this->alfaAdmin);
        $betaSession = $this->actingAs($this->betaAdmin);

        // Invalid JSON selectores rejected
        $bad = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/directories', [
                csrf_token() => csrf_hash(),
                'nombre'     => 'Directorio Malo',
                'url_base'   => 'https://directorio.test',
                'pais'       => 'AR',
                'selectores' => '{no-es-json',
            ]);
        $bad->assertStatus(422);

        // Valid directory created
        $create = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/directories', [
                csrf_token() => csrf_hash(),
                'nombre'     => 'Guía Local Test',
                'url_base'   => 'https://guialocal.test',
                'pais'       => 'ar',
                'selectores' => '{"item": ".listing", "nombre": "h2"}',
            ]);
        $create->assertStatus(200);
        $dirId = (int) json_decode($create->getJSON(), true)['data']['id'];
        $this->createdDirectoryIds[] = $dirId;

        // Beta cannot toggle Alfa's directory
        $betaToggle = $this->withSession($betaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/directories/' . $dirId . '/toggle', [
                csrf_token() => csrf_hash(),
            ]);
        $betaToggle->assertStatus(404);

        // Alfa toggles off and back on
        $toggleOff = $this->withSession($alfaSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/config/directories/' . $dirId . '/toggle', [
                csrf_token() => csrf_hash(),
            ]);
        $toggleOff->assertStatus(200);
        $this->assertSame(0, (int) ((new DirectoryModel())->find($dirId)['activo']));
    }
}
