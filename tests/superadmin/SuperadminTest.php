<?php

use App\Libraries\TenantContext;
use App\Models\PlanModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class SuperadminTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected function tearDown(): void
    {
        parent::tearDown();
        TenantContext::clear();
        session()->destroy();
    }

    public function testRoleAccessControl(): void
    {
        $guest = $this->get('/superadmin');
        $guest->assertRedirectTo(site_url('login'));

        $admin = (new UserModel())->where('email', 'admin@alfa.local')->first();
        $this->assertNotNull($admin);

        $tenantSession = [
            'user_id'   => (int) $admin['id'],
            'tenant_id' => (int) $admin['tenant_id'],
            'nombre'    => $admin['nombre'],
            'email'     => $admin['email'],
            'rol'       => 'tenant_admin',
        ];

        $forbidden = $this->withSession($tenantSession)->get('/superadmin');
        $forbidden->assertRedirectTo(site_url('/'));

        $forbiddenPlans = $this->withSession($tenantSession)->get('/superadmin/plans');
        $forbiddenPlans->assertRedirectTo(site_url('/'));

        $superadmin = (new UserModel())->where('rol', 'superadmin')->first();
        $this->assertNotNull($superadmin);

        $ok = $this->withSession($this->superadminSession($superadmin))->get('/superadmin');
        $ok->assertStatus(200);
        $ok->assertSee('Panel Superadmin');
        $ok->assertSee('Tenants activos');
        $ok->assertSee('Búsquedas del mes');
    }

    public function testCreateUpdateAndDeleteTenantWithAdmin(): void
    {
        $superadmin = (new UserModel())->where('rol', 'superadmin')->first();
        $plan       = (new PlanModel())->first();
        $this->assertNotNull($superadmin);
        $this->assertNotNull($plan);

        $uniqueEmail = 'admin.test.' . uniqid('', true) . '@arm.local';
        $tenantModel = new TenantModel();
        $userModel   = new UserModel();
        $tenantId    = null;

        try {
            $res = $this->withSession($this->superadminSession($superadmin))
                ->post('/superadmin/tenants', [
                    csrf_token()     => csrf_hash(),
                    'nombre'         => 'Empresa Test Superadmin',
                    'plan_id'        => (int) $plan['id'],
                    'pais'           => 'CL',
                    'estado'         => 'activo',
                    'admin_nombre'   => 'Admin Test',
                    'admin_email'    => $uniqueEmail,
                    'admin_password' => 'Secret123!',
                ]);
            $res->assertRedirectTo(site_url('superadmin/tenants'));

            $tenant = $tenantModel->where('nombre', 'Empresa Test Superadmin')->orderBy('id', 'DESC')->first();
            $this->assertNotNull($tenant);
            $tenantId = (int) $tenant['id'];
            $this->assertSame('CL', $tenant['pais']);
            $this->assertSame('activo', $tenant['estado']);

            $createdAdmin = $userModel->where('email', $uniqueEmail)->first();
            $this->assertNotNull($createdAdmin);
            $this->assertSame($tenantId, (int) $createdAdmin['tenant_id']);
            $this->assertSame('tenant_admin', $createdAdmin['rol']);
            $this->assertTrue(password_verify('Secret123!', $createdAdmin['password']));

            $upd = $this->withSession($this->superadminSession($superadmin))
                ->post('/superadmin/tenants/' . $tenantId . '/update', [
                    csrf_token() => csrf_hash(),
                    'nombre'     => 'Empresa Test Actualizada',
                    'plan_id'    => (int) $plan['id'],
                    'pais'       => 'UY',
                    'estado'     => 'activo',
                ]);
            $upd->assertRedirectTo(site_url('superadmin/tenants'));

            $updated = $tenantModel->find($tenantId);
            $this->assertSame('Empresa Test Actualizada', $updated['nombre']);
            $this->assertSame('UY', $updated['pais']);

            // El país define el prefijo telefónico de los hallazgos: solo ISO-2 ("Nicaragua" no; "ni" → "NI").
            foreach (['Nicaragua' => 'UY', 'ni' => 'NI'] as $pais => $expected) {
                $this->withSession($this->superadminSession($superadmin))
                    ->post('/superadmin/tenants/' . $tenantId . '/update', [
                        csrf_token() => csrf_hash(),
                        'nombre'     => 'Empresa Test Actualizada',
                        'plan_id'    => (int) $plan['id'],
                        'pais'       => $pais,
                        'estado'     => 'activo',
                    ]);
                $this->assertSame($expected, $tenantModel->find($tenantId)['pais']);
            }

            $del =$this->withSession($this->superadminSession($superadmin))
                ->post('/superadmin/tenants/' . $tenantId . '/delete', [
                    csrf_token() => csrf_hash(),
                ]);
            $del->assertRedirectTo(site_url('superadmin/tenants'));
            $this->assertNull($tenantModel->find($tenantId));
            $this->assertNull($userModel->where('email', $uniqueEmail)->first());
            $tenantId = null;
        } finally {
            if ($tenantId !== null) {
                $tenantModel->delete($tenantId);
            }
        }
    }

    public function testSuspendAndReactivateTenant(): void
    {
        $superadmin  = (new UserModel())->where('rol', 'superadmin')->first();
        $plan        = (new PlanModel())->first();
        $tenantModel = new TenantModel();
        $userModel   = new UserModel();

        $email    = 'toggle.test.' . uniqid('', true) . '@arm.local';
        $tenantId = $tenantModel->insert([
            'nombre'  => 'Tenant Toggle Test',
            'plan_id' => (int) $plan['id'],
            'pais'    => 'AR',
            'estado'  => 'activo',
        ]);
        $userModel->insert([
            'tenant_id' => $tenantId,
            'nombre'    => 'Toggle Admin',
            'email'     => $email,
            'password'  => password_hash('Secret123!', PASSWORD_DEFAULT),
            'rol'       => 'tenant_admin',
            'activo'    => 1,
        ]);

        try {
            $suspend = $this->withSession($this->superadminSession($superadmin))
                ->post('/superadmin/tenants/' . $tenantId . '/toggle', [
                    csrf_token() => csrf_hash(),
                ]);
            $suspend->assertRedirect();
            $this->assertSame('suspendido', $tenantModel->find($tenantId)['estado']);

            $loginBlocked = $this->withSession([])->post('/login', [
                csrf_token() => csrf_hash(),
                'email'      => $email,
                'password'   => 'Secret123!',
            ]);
            $loginBlocked->assertRedirect();
            $this->assertNull(session()->get('user_id'));

            $reactivate = $this->withSession($this->superadminSession($superadmin))
                ->post('/superadmin/tenants/' . $tenantId . '/toggle', [
                    csrf_token() => csrf_hash(),
                ]);
            $reactivate->assertRedirect();
            $this->assertSame('activo', $tenantModel->find($tenantId)['estado']);
        } finally {
            $tenantModel->delete($tenantId);
        }
    }

    public function testPlansCrud(): void
    {
        $superadmin = (new UserModel())->where('rol', 'superadmin')->first();
        $planModel  = new PlanModel();
        $planName   = 'Plan QA ' . uniqid();
        $planId     = null;

        try {
            $index = $this->withSession($this->superadminSession($superadmin))->get('/superadmin/plans');
            $index->assertStatus(200);
            $index->assertSee('Planes');

            $create = $this->withSession($this->superadminSession($superadmin))
                ->post('/superadmin/plans', [
                    csrf_token()        => csrf_hash(),
                    'nombre'            => $planName,
                    'max_busquedas_mes' => 120,
                    'max_prospectos'    => 2500,
                    'max_agentes'       => 8,
                    'max_conv_wa_dia'   => 60,
                    'activo'            => '1',
                ]);
            $create->assertRedirectTo(site_url('superadmin/plans'));

            $created = $planModel->where('nombre', $planName)->first();
            $this->assertNotNull($created);
            $planId = (int) $created['id'];
            $this->assertSame(120, (int) $created['max_busquedas_mes']);
            $this->assertSame(2500, (int) $created['max_prospectos']);
            $this->assertSame(8, (int) $created['max_agentes']);
            $this->assertSame(60, (int) $created['max_conv_wa_dia']);
            $this->assertSame(1, (int) $created['activo']);

            $update = $this->withSession($this->superadminSession($superadmin))
                ->post('/superadmin/plans/' . $planId . '/update', [
                    csrf_token()        => csrf_hash(),
                    'nombre'            => $planName . ' Editado',
                    'max_busquedas_mes' => 240,
                    'max_prospectos'    => 5000,
                    'max_agentes'       => 15,
                    'max_conv_wa_dia'   => 100,
                ]);
            $update->assertRedirectTo(site_url('superadmin/plans'));

            $updated = $planModel->find($planId);
            $this->assertSame($planName . ' Editado', $updated['nombre']);
            $this->assertSame(240, (int) $updated['max_busquedas_mes']);
            $this->assertSame(0, (int) $updated['activo']);

            $delete = $this->withSession($this->superadminSession($superadmin))
                ->post('/superadmin/plans/' . $planId . '/delete', [
                    csrf_token() => csrf_hash(),
                ]);
            $delete->assertRedirectTo(site_url('superadmin/plans'));
            $this->assertNull($planModel->find($planId));
            $planId = null;
        } finally {
            if ($planId !== null) {
                $planModel->delete($planId);
            }
        }
    }

    /**
     * @param array<string, mixed> $superadmin
     * @return array<string, mixed>
     */
    private function superadminSession(array $superadmin): array
    {
        return [
            'user_id'   => (int) $superadmin['id'],
            'tenant_id' => null,
            'nombre'    => $superadmin['nombre'],
            'email'     => $superadmin['email'],
            'rol'       => 'superadmin',
        ];
    }
}
