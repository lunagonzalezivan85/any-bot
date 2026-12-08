<?php

use App\Libraries\TenantContext;
use App\Models\ActivityModel;
use App\Models\FindingModel;
use App\Models\PlanModel;
use App\Models\ProspectModel;
use App\Models\SearchModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class SearchFindingsTest extends CIUnitTestCase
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

    public function testCreateSearchPersistsPendingAndHandlesOfflineScraper(): void
    {
        $searchModel = new SearchModel();
        $createdId   = null;
        $prevUrl     = $_ENV['ARM_SCRAPER_URL'] ?? null;
        $_ENV['ARM_SCRAPER_URL'] = 'http://127.0.0.1:59999';

        try {
            $res = $this->withSession($this->sessionFor($this->alfaUser))->post('/search', [
                csrf_token() => csrf_hash(),
                'rubro'      => 'dentistas test',
                'zona'       => 'Palermo, Buenos Aires',
                'fuentes'    => ['google_maps'],
            ]);

            $res->assertRedirectTo(site_url('search'));

            $row = $searchModel
                ->where('tenant_id', (int) $this->alfaUser['tenant_id'])
                ->where('rubro', 'dentistas test')
                ->orderBy('id', 'DESC')
                ->first();

            $this->assertNotNull($row);
            $createdId = (int) $row['id'];
            $this->assertSame('pending', $row['estado']);
            $this->assertSame('Palermo, Buenos Aires', $row['zona']);
        } finally {
            if ($prevUrl === null) {
                unset($_ENV['ARM_SCRAPER_URL']);
            } else {
                $_ENV['ARM_SCRAPER_URL'] = $prevUrl;
            }
            if ($createdId !== null) {
                $searchModel->delete($createdId);
            }
        }
    }

    public function testPlanLimitBlocksSearchWhenMonthlyQuotaReached(): void
    {
        $tenantId    = (int) $this->alfaUser['tenant_id'];
        $tenant      = (new TenantModel())->find($tenantId);
        $plan        = (new PlanModel())->find($tenant['plan_id']);
        $limit       = (int) $plan['max_busquedas_mes'];
        $searchModel = new SearchModel();
        $insertedIds = [];

        try {
            $current = $searchModel->forTenant($tenantId)
                ->where('created_at >=', date('Y-m-01 00:00:00'))
                ->countAllResults();

            for ($i = $current; $i < $limit; $i++) {
                $insertedIds[] = (int) $searchModel->insert([
                    'tenant_id' => $tenantId,
                    'user_id'   => (int) $this->alfaUser['id'],
                    'rubro'     => 'quota fill ' . $i,
                    'zona'      => 'Centro',
                    'fuentes'   => json_encode(['google_maps']),
                    'estado'    => 'done',
                ], true);
            }

            $res = $this->withSession($this->sessionFor($this->alfaUser))->post('/search', [
                csrf_token() => csrf_hash(),
                'rubro'      => 'exceso plan',
                'zona'       => 'Centro',
                'fuentes'    => ['google_maps'],
            ]);

            $res->assertRedirect();
            $res->assertSessionHas('error', 'Límite del plan alcanzado. Actualiza tu plan.');
            $this->assertSame(
                0,
                $searchModel->where('tenant_id', $tenantId)->where('rubro', 'exceso plan')->countAllResults()
            );
        } finally {
            foreach ($insertedIds as $id) {
                $searchModel->delete($id);
            }
        }
    }

    public function testFindingsListAndTenantIsolation(): void
    {
        $searchModel  = new SearchModel();
        $findingModel = new FindingModel();

        $sAlfa = (int) $searchModel->insert([
            'tenant_id' => (int) $this->alfaUser['tenant_id'],
            'user_id'   => (int) $this->alfaUser['id'],
            'rubro'     => 'veterinarias',
            'zona'      => 'Belgrano',
            'fuentes'   => json_encode(['google_maps']),
            'estado'    => 'done',
        ], true);

        $sBeta = (int) $searchModel->insert([
            'tenant_id' => (int) $this->betaUser['tenant_id'],
            'user_id'   => (int) $this->betaUser['id'],
            'rubro'     => 'abogados',
            'zona'      => 'Polanco',
            'fuentes'   => json_encode(['google_maps']),
            'estado'    => 'done',
        ], true);

        $fAlfa = (int) $findingModel->insert([
            'tenant_id'   => (int) $this->alfaUser['tenant_id'],
            'search_id'   => $sAlfa,
            'nombre'      => 'Vet Alfa Unica',
            'telefono'    => '+5491133334444',
            'fuente'      => 'google_maps',
            'rating'      => 4.8,
            'num_resenas' => 15,
            'convertido'  => 0,
        ], true);

        $fBeta = (int) $findingModel->insert([
            'tenant_id'   => (int) $this->betaUser['tenant_id'],
            'search_id'   => $sBeta,
            'nombre'      => 'Bufete Beta Oculto',
            'telefono'    => '+5215533334444',
            'fuente'      => 'google_maps',
            'convertido'  => 0,
        ], true);

        try {
            $sess = $this->sessionFor($this->alfaUser);

            $list = $this->withSession($sess)->get('/findings');
            $list->assertOK();
            $list->assertSee('Vet Alfa Unica');
            $list->assertDontSee('Bufete Beta Oculto');

            $crossShow = $this->withSession($sess)
                ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->get('/findings/' . $fBeta);
            $crossShow->assertStatus(404);

            $crossConvert = $this->withSession($sess)
                ->withHeaders([])
                ->post('/findings/' . $fBeta . '/convert', [
                    csrf_token() => csrf_hash(),
                ]);
            $crossConvert->assertRedirectTo(site_url('findings'));

            $betaAfter = $findingModel->find($fBeta);
            $this->assertSame(0, (int) $betaAfter['convertido']);
        } finally {
            $findingModel->delete($fAlfa);
            $findingModel->delete($fBeta);
            $searchModel->delete($sAlfa);
            $searchModel->delete($sBeta);
        }
    }

    public function testConvertFindingsToProspectWithPhoneDedupe(): void
    {
        $tenantId      = (int) $this->alfaUser['tenant_id'];
        $searchModel   = new SearchModel();
        $findingModel  = new FindingModel();
        $prospectModel = new ProspectModel();
        $activityModel = new ActivityModel();

        $searchId = (int) $searchModel->insert([
            'tenant_id' => $tenantId,
            'user_id'   => (int) $this->alfaUser['id'],
            'rubro'     => 'odontologia',
            'zona'      => 'Palermo',
            'fuentes'   => json_encode(['google_maps']),
            'estado'    => 'done',
        ], true);

        $existingProspectId = (int) $prospectModel->insert([
            'tenant_id' => $tenantId,
            'nombre'    => 'Clinica Existente',
            'telefono'  => '+5491155551234',
            'etapa'     => 'Contactado',
        ], true);

        $fDuplicate = (int) $findingModel->insert([
            'tenant_id'  => $tenantId,
            'search_id'  => $searchId,
            'nombre'     => 'Clinica Duplicada',
            'telefono'   => '+54 9 11 5555-1234',
            'fuente'     => 'google_maps',
            'convertido' => 0,
        ], true);

        $fNew = (int) $findingModel->insert([
            'tenant_id'  => $tenantId,
            'search_id'  => $searchId,
            'nombre'     => 'Clinica Nueva',
            'telefono'   => '+54 9 11 9999-8888',
            'web'        => 'https://clinicanueva.test',
            'fuente'     => 'directorios',
            'convertido' => 0,
        ], true);

        $createdProspectId = null;

        try {
            $res = $this->withSession($this->sessionFor($this->alfaUser))->post('/findings/convert', [
                csrf_token()  => csrf_hash(),
                'finding_ids' => [$fDuplicate, $fNew],
            ]);
            $res->assertRedirectTo(site_url('findings'));

            $this->assertSame(1, (int) $findingModel->find($fDuplicate)['convertido']);
            $this->assertSame(1, (int) $findingModel->find($fNew)['convertido']);

            $existingAfter = $prospectModel->find($existingProspectId);
            $this->assertSame($fDuplicate, (int) $existingAfter['finding_id']);

            $dupes = $prospectModel
                ->where('tenant_id', $tenantId)
                ->where('telefono', '+5491155551234')
                ->findAll();
            $this->assertCount(1, $dupes);

            $newProspect = $prospectModel
                ->where('tenant_id', $tenantId)
                ->where('finding_id', $fNew)
                ->first();
            $this->assertNotNull($newProspect);
            $createdProspectId = (int) $newProspect['id'];
            $this->assertSame('+5491199998888', $newProspect['telefono']);
            $this->assertSame('Nuevo', $newProspect['etapa']);
        } finally {
            if ($createdProspectId !== null) {
                $activityModel->where('prospect_id', $createdProspectId)->delete();
                $prospectModel->delete($createdProspectId, true);
            }
            $prospectModel->delete($existingProspectId, true);
            $findingModel->delete($fDuplicate);
            $findingModel->delete($fNew);
            $searchModel->delete($searchId);
        }
    }
}
