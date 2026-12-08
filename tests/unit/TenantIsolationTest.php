<?php

use App\Filters\TenantFilter;
use App\Libraries\TenantContext;
use App\Models\ProspectModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class TenantIsolationTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected function tearDown(): void
    {
        parent::tearDown();
        TenantContext::clear();
    }

    public function testTwoTenantsCannotSeeEachOthersProspects(): void
    {
        $prospectModel = new ProspectModel();
        $alfaUser      = (new UserModel())->where('email', 'admin@alfa.local')->first();
        $betaUser      = (new UserModel())->where('email', 'admin@beta.local')->first();

        $this->assertNotNull($alfaUser);
        $this->assertNotNull($betaUser);

        $idAlfa = $prospectModel->insert([
            'tenant_id' => $alfaUser['tenant_id'],
            'nombre'    => 'Prospecto Exclusivo Alfa',
            'telefono'  => '+5491100000001',
            'etapa'     => 'Nuevo',
        ]);
        $idBeta = $prospectModel->insert([
            'tenant_id' => $betaUser['tenant_id'],
            'nombre'    => 'Prospecto Exclusivo Beta',
            'telefono'  => '+5215500000002',
            'etapa'     => 'Nuevo',
        ]);

        try {
            TenantContext::set((int) $alfaUser['tenant_id'], (int) $alfaUser['id'], 'tenant_admin');
            $alfaRows = (new ProspectModel())->forTenant()->findAll();
            $alfaIds  = array_column($alfaRows, 'id');
            $this->assertContains((string) $idAlfa, array_map('strval', $alfaIds));
            $this->assertNotContains((string) $idBeta, array_map('strval', $alfaIds));

            TenantContext::set((int) $betaUser['tenant_id'], (int) $betaUser['id'], 'tenant_admin');
            $betaRows = (new ProspectModel())->forTenant()->findAll();
            $betaIds  = array_column($betaRows, 'id');
            $this->assertContains((string) $idBeta, array_map('strval', $betaIds));
            $this->assertNotContains((string) $idAlfa, array_map('strval', $betaIds));
        } finally {
            $prospectModel->delete($idAlfa, true);
            $prospectModel->delete($idBeta, true);
        }
    }

    public function testLoginValidAndInvalidCredentials(): void
    {
        $bad = $this->post('/login', [
            csrf_token() => csrf_hash(),
            'email'      => 'admin@alfa.local',
            'password'   => 'WrongPass!',
        ]);
        $bad->assertRedirect();
        $this->assertNull(session()->get('user_id'));

        $ok = $this->post('/login', [
            csrf_token() => csrf_hash(),
            'email'      => 'admin@alfa.local',
            'password'   => 'Admin123!',
        ]);
        $ok->assertRedirectTo(site_url('dashboard'));
        $this->assertSame('tenant_admin', session()->get('rol'));
    }

    public function testSuspendedTenantIsBlockedOnLoginAndFilter(): void
    {
        $betaUser    = (new UserModel())->where('email', 'admin@beta.local')->first();
        $tenantModel = new TenantModel();
        $tenantModel->update($betaUser['tenant_id'], ['estado' => 'suspendido']);

        try {
            $res = $this->post('/login', [
                csrf_token() => csrf_hash(),
                'email'      => 'admin@beta.local',
                'password'   => 'Admin123!',
            ]);
            $res->assertRedirect();
            $this->assertNull(session()->get('user_id'));

            session()->set([
                'user_id'   => (int) $betaUser['id'],
                'tenant_id' => (int) $betaUser['tenant_id'],
                'rol'       => 'tenant_admin',
            ]);
            $filterResult = (new TenantFilter())->before(service('request'));
            $this->assertNotNull($filterResult);
            $this->assertNull(session()->get('user_id'));
        } finally {
            $tenantModel->update($betaUser['tenant_id'], ['estado' => 'activo']);
        }
    }
}
