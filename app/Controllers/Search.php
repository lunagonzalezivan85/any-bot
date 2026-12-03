<?php

namespace App\Controllers;

use App\Libraries\ScraperClient;
use App\Libraries\TenantContext;
use App\Models\DirectoryModel;
use App\Models\FindingModel;
use App\Models\PlanModel;
use App\Models\SearchModel;
use App\Models\TenantModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Search extends BaseController
{
    public function index(): string
    {
        helper('ui');
        $tenantId = TenantContext::requireId();

        $searchModel    = new SearchModel();
        $directoryModel = new DirectoryModel();
        $findingModel   = new FindingModel();

        $searches    = $searchModel->forTenant($tenantId)->orderBy('id', 'DESC')->findAll(30);
        $directories = $directoryModel->forTenant($tenantId)->where('activo', 1)->orderBy('nombre', 'ASC')->findAll();
        $quota       = $this->getMonthlyQuota($tenantId);

        $findingCounts = [];
        $rows          = $findingModel->forTenant($tenantId)
            ->select('search_id, COUNT(*) AS total')
            ->groupBy('search_id')
            ->findAll();
        foreach ($rows as $row) {
            $findingCounts[(int) $row['search_id']] = (int) $row['total'];
        }

        return view('search/index', [
            'title'         => 'Buscador — ARM',
            'searches'      => $searches,
            'directories'   => $directories,
            'findingCounts' => $findingCounts,
            'quota'         => $quota,
        ]);
    }

    public function create(): RedirectResponse|ResponseInterface
    {
        $tenantId = TenantContext::requireId();

        $rules = [
            'rubro' => 'required|min_length[2]|max_length[120]',
            'zona'  => 'required|min_length[2]|max_length[150]',
        ];

        if (! $this->validate($rules)) {
            $err = implode(' ', $this->validator->getErrors());
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'data' => null, 'error' => $err]);
            }

            return redirect()->back()->withInput()->with('error', $err);
        }

        $fuentes = $this->sanitizeSources((array) $this->request->getPost('fuentes'), $tenantId);
        if ($fuentes === []) {
            $err = 'Selecciona al menos una fuente válida (Google Maps o Directorios).';
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'data' => null, 'error' => $err]);
            }

            return redirect()->back()->withInput()->with('error', $err);
        }

        $rubro = trim((string) $this->request->getPost('rubro'));
        $zona  = trim((string) $this->request->getPost('zona'));

        $searchModel = new SearchModel();
        $searchId    = (int) $searchModel->insert([
            'tenant_id' => $tenantId,
            'user_id'   => TenantContext::userId() ?? 0,
            'rubro'     => $rubro,
            'zona'      => $zona,
            'fuentes'   => json_encode($fuentes, JSON_UNESCAPED_UNICODE),
            'estado'    => 'pending',
        ], true);

        $dispatch = $this->makeScraperClient()->dispatch($searchId, $rubro, $zona, $fuentes);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'ok'    => true,
                'data'  => [
                    'search_id' => $searchId,
                    'estado'    => 'pending',
                    'dispatched' => $dispatch['ok'],
                    'warning'   => $dispatch['ok'] ? null : $dispatch['error'],
                ],
                'error' => null,
            ]);
        }

        if ($dispatch['ok']) {
            return redirect()->to('/search')->with('success', "Búsqueda #{$searchId} iniciada y enviada al scraper.");
        }

        return redirect()->to('/search')->with(
            'warning',
            "Búsqueda #{$searchId} guardada en estado pendiente. Aviso: el servicio de scraping no respondió ({$dispatch['error']})."
        );
    }

    public function status(int $id): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $search   = (new SearchModel())->forTenant($tenantId)->find($id);

        if (! $search) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'    => false,
                'data'  => null,
                'error' => 'Búsqueda no encontrada.',
            ]);
        }

        $count = (new FindingModel())->forTenant($tenantId)->where('search_id', $id)->countAllResults();

        return $this->response->setJSON([
            'ok'   => true,
            'data' => [
                'id'          => (int) $search['id'],
                'estado'      => $search['estado'],
                'error_msg'   => $search['error_msg'],
                'encontrados' => $count,
            ],
            'error' => null,
        ]);
    }

    /**
     * @param list<mixed> $rawSources
     *
     * @return list<string>
     */
    private function sanitizeSources(array $rawSources, int $tenantId): array
    {
        $allowed = ['google_maps'];
        $hasDirs = (new DirectoryModel())->forTenant($tenantId)->where('activo', 1)->countAllResults() > 0;
        if ($hasDirs) {
            $allowed[] = 'directorios';
        }

        $clean = [];
        foreach ($rawSources as $src) {
            $val = trim((string) $src);
            if (in_array($val, $allowed, true) && ! in_array($val, $clean, true)) {
                $clean[] = $val;
            }
        }

        return $clean;
    }

    /**
     * @return array{used: int, limit: int}
     */
    private function getMonthlyQuota(int $tenantId): array
    {
        $used   = (new SearchModel())->forTenant($tenantId)
            ->where('created_at >=', date('Y-m-01 00:00:00'))
            ->countAllResults();
        $tenant = (new TenantModel())->find($tenantId);
        $plan   = $tenant ? (new PlanModel())->find($tenant['plan_id']) : null;
        $limit  = $plan ? (int) $plan['max_busquedas_mes'] : 0;

        return ['used' => $used, 'limit' => $limit];
    }

    protected function makeScraperClient(): ScraperClient
    {
        return new ScraperClient();
    }
}
