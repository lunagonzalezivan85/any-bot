<?php

use App\Libraries\CsvHandler;
use App\Libraries\TenantContext;
use App\Models\ActivityModel;
use App\Models\PlanModel;
use App\Models\ProspectModel;
use App\Models\TagModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class ProspectsTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private array $alfaUser;
    private array $betaUser;
    private array $createdProspectIds = [];
    private array $createdTagIds      = [];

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
        if ($this->createdProspectIds !== []) {
            $pm = new ProspectModel();
            foreach ($this->createdProspectIds as $id) {
                $pm->delete($id, true);
            }
            $this->createdProspectIds = [];
        }
        if ($this->createdTagIds !== []) {
            $tm = new TagModel();
            foreach ($this->createdTagIds as $id) {
                $tm->delete($id);
            }
            $this->createdTagIds = [];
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

    public function testCrudAndFilters(): void
    {
        $session = $this->actingAs($this->alfaUser);

        // Create
        $res = $this->withSession($session)->post('/prospects/store', [
            csrf_token() => csrf_hash(),
            'nombre'     => 'Clínica Norte Test',
            'telefono'   => '+54 9 11 4444-5555',
            'email'      => 'contacto@clinicanorte.test',
            'rubro'      => 'Salud',
            'zona'       => 'Palermo',
            'etapa'      => 'Nuevo',
        ]);
        $res->assertRedirect();

        $prospect = (new ProspectModel())
            ->forTenant((int) $this->alfaUser['tenant_id'])
            ->where('telefono', '+5491144445555')
            ->first();
        $this->assertNotNull($prospect);
        $this->createdProspectIds[] = (int) $prospect['id'];

        // Index table + search + pipeline view
        $list = $this->withSession($session)->get('/prospects?q=Cl%C3%ADnica&etapa=Nuevo');
        $list->assertStatus(200);
        $list->assertSee('Clínica Norte Test');

        $pipeline = $this->withSession($session)->get('/prospects?view=pipeline');
        $pipeline->assertStatus(200);
        $pipeline->assertSee('Clínica Norte Test');

        // Show
        $show = $this->withSession($session)->get('/prospects/show/' . $prospect['id']);
        $show->assertStatus(200);
        $show->assertSee('Clínica Norte Test');

        // Update
        $upd = $this->withSession($session)->post('/prospects/update/' . $prospect['id'], [
            csrf_token() => csrf_hash(),
            'nombre'     => 'Clínica Norte Actualizada',
            'telefono'   => '+5491144445555',
            'etapa'      => 'Contactado',
        ]);
        $upd->assertRedirect();

        $updated = (new ProspectModel())->find($prospect['id']);
        $this->assertSame('Clínica Norte Actualizada', $updated['nombre']);
        $this->assertSame('Contactado', $updated['etapa']);

        // Delete
        $del = $this->withSession($session)->post('/prospects/delete/' . $prospect['id'], [
            csrf_token() => csrf_hash(),
        ]);
        $del->assertRedirectTo(site_url('prospects'));
        $this->assertNull((new ProspectModel())->find($prospect['id']));
    }

    public function testStageChangeTagsAgentAndNoteLogActivities(): void
    {
        $session = $this->actingAs($this->alfaUser);
        $pm      = new ProspectModel();
        $id      = (int) $pm->insert([
            'tenant_id' => (int) $this->alfaUser['tenant_id'],
            'nombre'    => 'Estudio Jurídico Test',
            'telefono'  => '+5491166667777',
            'etapa'     => 'Nuevo',
        ]);
        $this->createdProspectIds[] = $id;

        $tagId = (int) (new TagModel())->insert([
            'tenant_id' => (int) $this->alfaUser['tenant_id'],
            'nombre'    => 'VIP Test',
            'color'     => 'success',
        ]);
        $this->createdTagIds[] = $tagId;

        // Change stage
        $this->withSession($session)->post('/prospects/stage/' . $id, [
            csrf_token() => csrf_hash(),
            'etapa'      => 'Interesado',
        ])->assertRedirect();

        $this->assertSame('Interesado', $pm->find($id)['etapa']);

        // Assign agent
        $this->withSession($session)->post('/prospects/assign/' . $id, [
            csrf_token()  => csrf_hash(),
            'assigned_to' => $this->alfaUser['id'],
        ])->assertRedirect();

        $this->assertSame((string) $this->alfaUser['id'], (string) $pm->find($id)['assigned_to']);

        // Sync tags
        $this->withSession($session)->post('/prospects/tags/' . $id, [
            csrf_token() => csrf_hash(),
            'tag_ids'    => [$tagId],
        ])->assertRedirect();

        $pivotCount = db_connect()->table('prospect_tag')
            ->where('prospect_id', $id)
            ->where('tag_id', $tagId)
            ->countAllResults();
        $this->assertSame(1, $pivotCount);

        // Add note
        $this->withSession($session)->post('/prospects/note/' . $id, [
            csrf_token() => csrf_hash(),
            'detalle'    => 'Llamar el martes por la mañana.',
        ])->assertRedirect();

        $activities = (new ActivityModel())
            ->forTenant((int) $this->alfaUser['tenant_id'])
            ->where('prospect_id', $id)
            ->findAll();
        $tipos = array_column($activities, 'tipo');
        $this->assertContains('etapa', $tipos);
        $this->assertContains('asignacion', $tipos);
        $this->assertContains('etiquetas', $tipos);
        $this->assertContains('nota', $tipos);
    }

    public function testPhoneDedupeLinksExistingWithinTenant(): void
    {
        $session = $this->actingAs($this->alfaUser);
        $pm      = new ProspectModel();
        $id      = (int) $pm->insert([
            'tenant_id' => (int) $this->alfaUser['tenant_id'],
            'nombre'    => 'Original Dedupe',
            'telefono'  => '+5491188889999',
            'etapa'     => 'Nuevo',
        ]);
        $this->createdProspectIds[] = $id;

        $res = $this->withSession($session)->post('/prospects/store', [
            csrf_token() => csrf_hash(),
            'nombre'     => 'Duplicado Intento',
            'telefono'   => '(549) 11 8888-9999',
        ]);
        $res->assertRedirectTo(site_url('prospects/show/' . $id));

        $count = (new ProspectModel())
            ->forTenant((int) $this->alfaUser['tenant_id'])
            ->where('telefono', '+5491188889999')
            ->countAllResults();
        $this->assertSame(1, $count);
    }

    public function testLocalPhonesGetTenantCountryCode(): void
    {
        // Reglas puras: local → prefijo del país; "+"/"00" y número que ya trae el prefijo se respetan.
        $this->assertSame('+50589567142', CsvHandler::normalizePhone('8956 7142', '505'));
        $this->assertSame('+50589567142', CsvHandler::normalizePhone('505 8956 7142', '505'));
        $this->assertSame('+5491145551234', CsvHandler::normalizePhone('+54 9 11 4555-1234', '505'));
        $this->assertSame('+5491145551234', CsvHandler::normalizePhone('0054 9 11 4555 1234', '505'));
        $this->assertSame('+541145551234', CsvHandler::normalizePhone('011 4555-1234', '54'));
        $this->assertSame('505', CsvHandler::callingCode('ni'));
        $this->assertSame('54', CsvHandler::callingCode('Nicaragua'));

        // Formulario manual y CSV usan el país del tenant (alfa pasado temporalmente a NI).
        $tenantId    = (int) $this->alfaUser['tenant_id'];
        $tenantModel = new TenantModel();
        $origPais    = $tenantModel->find($tenantId)['pais'];
        $tenantModel->update($tenantId, ['pais' => 'NI']);
        $csvFile = tempnam(sys_get_temp_dir(), 'arm_csv_') . '.csv';
        file_put_contents($csvFile, "nombre,telefono\nCSV Managua,8548 7817\n");

        try {
            $this->withSession($this->actingAs($this->alfaUser))->post('/prospects/store', [
                csrf_token() => csrf_hash(),
                'nombre'     => 'Manual Managua',
                'telefono'   => '8956 7142',
            ]);
            (new CsvHandler())->importFromFile($csvFile, $tenantId, (int) $this->alfaUser['id']);

            $rows = (new ProspectModel())->forTenant($tenantId)
                ->whereIn('nombre', ['Manual Managua', 'CSV Managua'])->orderBy('nombre')->findAll();
            foreach ($rows as $r) {
                $this->createdProspectIds[] = (int) $r['id'];
            }
            $this->assertSame(['+50585487817', '+50589567142'], array_column($rows, 'telefono'));
        } finally {
            $tenantModel->update($tenantId, ['pais' => $origPais]);
            @unlink($csvFile);
        }
    }

    public function testCsvImportExportAndPlanLimit(): void
    {
        $tenantId = (int) $this->alfaUser['tenant_id'];
        $handler  = new CsvHandler();

        // Pre-existing prospect to test dedupe on import
        $pm        = new ProspectModel();
        $existing  = (int) $pm->insert([
            'tenant_id' => $tenantId,
            'nombre'    => 'Ya Existe CSV',
            'telefono'  => '+5491100011122',
            'etapa'     => 'Nuevo',
        ]);
        $this->createdProspectIds[] = $existing;

        $csvFile = tempnam(sys_get_temp_dir(), 'arm_csv_') . '.csv';
        file_put_contents($csvFile, implode("\n", [
            'nombre,telefono,email,etapa',
            'Importado Uno,+54 9 11 2222-3333,uno@test.com,Contactado',
            'Duplicado CSV,+5491100011122,dup@test.com,Nuevo',
            'Importado Dos,+5491122224444,dos@test.com,Interesado',
        ]));

        try {
            $res = $handler->importFromFile($csvFile, $tenantId, (int) $this->alfaUser['id']);
            $this->assertSame(2, $res['imported']);
            $this->assertSame(1, $res['duplicates']);
            $this->assertFalse($res['limit_reached']);

            $rows = (new ProspectModel())
                ->forTenant($tenantId)
                ->whereIn('telefono', ['+5491122223333', '+5491122224444'])
                ->findAll();
            foreach ($rows as $r) {
                $this->createdProspectIds[] = (int) $r['id'];
            }
            $this->assertCount(2, $rows);

            // Export via controller
            $export = $this->withSession($this->actingAs($this->alfaUser))
                ->get('/prospects/export?etapa=Contactado');
            $export->assertStatus(200);
            $export->assertSee('Importado Uno');
            $export->assertDontSee('Importado Dos');
        } finally {
            @unlink($csvFile);
        }

        // Plan limit check on store
        $tenantModel = new TenantModel();
        $planModel   = new PlanModel();
        $tenant      = $tenantModel->find($tenantId);
        $plan        = $planModel->find($tenant['plan_id']);
        $origMax     = $plan['max_prospectos'];

        $planModel->update($plan['id'], ['max_prospectos' => 1]);
        try {
            $blocked = $this->withSession($this->actingAs($this->alfaUser))->post('/prospects/store', [
                csrf_token() => csrf_hash(),
                'nombre'     => 'Bloqueado Por Plan',
                'telefono'   => '+5491199990000',
            ]);
            $blocked->assertRedirect();
            $this->assertNull(
                (new ProspectModel())->forTenant($tenantId)->where('telefono', '+5491199990000')->first()
            );
        } finally {
            $planModel->update($plan['id'], ['max_prospectos' => $origMax]);
        }
    }

    public function testTenantIsolationAcrossEndpoints(): void
    {
        $betaProspectId = (int) (new ProspectModel())->insert([
            'tenant_id' => (int) $this->betaUser['tenant_id'],
            'nombre'    => 'Secreto Beta',
            'telefono'  => '+5215599998888',
            'etapa'     => 'Nuevo',
        ]);
        $this->createdProspectIds[] = $betaProspectId;

        $alfaSession = $this->actingAs($this->alfaUser);

        $calls = [
            fn () => $this->withSession($alfaSession)->get('/prospects/show/' . $betaProspectId),
            fn () => $this->withSession($alfaSession)->get('/prospects/edit/' . $betaProspectId),
            fn () => $this->withSession($alfaSession)->post('/prospects/stage/' . $betaProspectId, [
                csrf_token() => csrf_hash(),
                'etapa'      => 'Ganado',
            ]),
            fn () => $this->withSession($alfaSession)->post('/prospects/delete/' . $betaProspectId, [
                csrf_token() => csrf_hash(),
            ]),
        ];

        foreach ($calls as $call) {
            $threw = false;
            try {
                $res = $call();
                $res->assertStatus(404);
            } catch (\CodeIgniter\Exceptions\PageNotFoundException) {
                $threw = true;
            }
            $this->assertTrue($threw || isset($res), 'Expected 404 or PageNotFoundException for cross-tenant access');
        }

        $stillBeta = (new ProspectModel())->find($betaProspectId);
        $this->assertNotNull($stillBeta);
        $this->assertSame('Nuevo', $stillBeta['etapa']);
    }

    public function testImportFormAndCsvPlanLimitEnforcement(): void
    {
        $session  = $this->actingAs($this->alfaUser);
        $tenantId = (int) $this->alfaUser['tenant_id'];

        $form = $this->withSession($session)->get('/prospects/import');
        $form->assertStatus(200);
        $form->assertSee('Importar prospectos');

        $tenantModel = new TenantModel();
        $planModel   = new PlanModel();
        $tenant      = $tenantModel->find($tenantId);
        $plan        = $planModel->find($tenant['plan_id']);
        $origMax     = $plan['max_prospectos'];

        $currentCount = (new ProspectModel())->forTenant($tenantId)->countAllResults();
        $planModel->update($plan['id'], ['max_prospectos' => $currentCount + 1]);

        $csvFile = tempnam(sys_get_temp_dir(), 'arm_lim_') . '.csv';
        file_put_contents($csvFile, implode("\n", [
            'nombre,telefono',
            'Primero Permitido,+5491177770001',
            'Segundo Excedido,+5491177770002',
        ]));

        try {
            $res = (new CsvHandler())->importFromFile($csvFile, $tenantId, (int) $this->alfaUser['id']);
            $this->assertSame(1, $res['imported']);
            $this->assertTrue($res['limit_reached']);

            $created = (new ProspectModel())->forTenant($tenantId)->where('telefono', '+5491177770001')->first();
            $this->assertNotNull($created);
            $this->createdProspectIds[] = (int) $created['id'];
            $this->assertNull((new ProspectModel())->forTenant($tenantId)->where('telefono', '+5491177770002')->first());
        } finally {
            @unlink($csvFile);
            $planModel->update($plan['id'], ['max_prospectos' => $origMax]);
        }
    }
}
