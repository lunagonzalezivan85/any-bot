<?php

namespace App\Controllers;

use App\Libraries\TenantContext;
use App\Models\ActivityModel;
use App\Models\FindingModel;
use App\Models\ProspectModel;
use App\Models\SearchModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Findings extends BaseController
{
    public function index(): string
    {
        helper('ui');
        $tenantId = TenantContext::requireId();

        $filters = [
            'fuente'     => trim((string) $this->request->getGet('fuente')),
            'search_id'  => (int) $this->request->getGet('search_id'),
            'convertido' => $this->request->getGet('convertido'),
        ];

        $findingModel = new FindingModel();
        $findingModel->forTenant($tenantId);

        if ($filters['fuente'] !== '') {
            $findingModel->where('fuente', $filters['fuente']);
        }
        if ($filters['search_id'] > 0) {
            $findingModel->where('search_id', $filters['search_id']);
        }
        if ($filters['convertido'] === '0' || $filters['convertido'] === '1') {
            $findingModel->where('convertido', (int) $filters['convertido']);
        }

        $findings = $findingModel->orderBy('id', 'DESC')->findAll(100);
        $searches = (new SearchModel())->forTenant($tenantId)->orderBy('id', 'DESC')->findAll(30);
        $fuentes  = (new FindingModel())->forTenant($tenantId)
            ->select('fuente')
            ->distinct()
            ->orderBy('fuente', 'ASC')
            ->findColumn('fuente') ?? [];

        return view('findings/index', [
            'title'    => 'Bandeja de Hallazgos — ARM',
            'findings' => $findings,
            'searches' => $searches,
            'fuentes'  => $fuentes,
            'filters'  => $filters,
        ]);
    }

    public function show(int $id): string|ResponseInterface
    {
        helper('ui');
        $tenantId = TenantContext::requireId();
        $finding  = (new FindingModel())->forTenant($tenantId)->find($id);

        if (! $finding) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'data' => null, 'error' => 'Hallazgo no encontrado.']);
            }
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Hallazgo no encontrado.');
        }

        $finding['resenas_list']  = $this->decodeJsonArray($finding['resenas'] ?? null);
        $finding['sociales_list'] = $this->decodeJsonArray($finding['sociales'] ?? null);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => true, 'data' => $finding, 'error' => null]);
        }

        return view('findings/show', [
            'title'   => esc($finding['nombre']) . ' — Hallazgo',
            'finding' => $finding,
        ]);
    }

    public function convertSingle(int $id): RedirectResponse|ResponseInterface
    {
        return $this->processConversion([$id]);
    }

    public function convert(): RedirectResponse|ResponseInterface
    {
        $rawIds = $this->request->getPost('finding_ids');
        if ($rawIds === null) {
            $single = $this->request->getPost('finding_id');
            $rawIds = $single !== null ? [$single] : [];
        }

        $ids = array_values(array_unique(array_filter(
            array_map('intval', (array) $rawIds),
            static fn (int $v): bool => $v > 0
        )));

        if ($ids === []) {
            $err = 'Selecciona al menos un hallazgo para convertir.';
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'data' => null, 'error' => $err]);
            }

            return redirect()->back()->with('error', $err);
        }

        return $this->processConversion($ids);
    }

    /**
     * Convert one or more tenant findings into prospects, deduplicating by normalized phone.
     *
     * @param list<int> $ids
     */
    private function processConversion(array $ids): RedirectResponse|ResponseInterface
    {
        $tenantId      = TenantContext::requireId();
        $findingModel  = new FindingModel();
        $prospectModel = new ProspectModel();
        $activityModel = new ActivityModel();

        $findings = $findingModel->forTenant($tenantId)->whereIn('id', $ids)->findAll();
        if ($findings === []) {
            $err = 'No se encontraron hallazgos válidos para tu cuenta.';
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'data' => null, 'error' => $err]);
            }

            return redirect()->to('/findings')->with('error', $err);
        }

        $existingByDigits = $this->loadProspectsByPhoneDigits($prospectModel, $tenantId);
        $created          = 0;
        $linked           = 0;
        $notes            = [];

        foreach ($findings as $finding) {
            $normalized = $this->normalizePhone($finding['telefono'] ?? null);
            $digits     = $this->phoneDigits($normalized);

            if ($digits !== '' && isset($existingByDigits[$digits])) {
                $existing = $existingByDigits[$digits];
                if (empty($existing['finding_id'])) {
                    $prospectModel->update((int) $existing['id'], ['finding_id' => (int) $finding['id']]);
                    $existingByDigits[$digits]['finding_id'] = (int) $finding['id'];
                }
                $findingModel->update((int) $finding['id'], ['convertido' => 1]);
                $linked++;
                $notes[] = "Hallazgo \"{$finding['nombre']}\" enlazado al prospecto existente \"{$existing['nombre']}\" (teléfono duplicado).";
                continue;
            }

            $prospectId = (int) $prospectModel->insert([
                'tenant_id'   => $tenantId,
                'finding_id'  => (int) $finding['id'],
                'assigned_to' => TenantContext::userId(),
                'nombre'      => $finding['nombre'],
                'telefono'    => $normalized !== '' ? $normalized : null,
                'web'         => $finding['web'] ?? null,
                'direccion'   => $finding['direccion'] ?? null,
                'rubro'       => $finding['rubro'] ?? null,
                'zona'        => $finding['zona'] ?? null,
                'fuente'      => $finding['fuente'] ?? null,
                'etapa'       => 'Nuevo',
            ], true);

            $findingModel->update((int) $finding['id'], ['convertido' => 1]);
            $activityModel->insert([
                'tenant_id'   => $tenantId,
                'prospect_id' => $prospectId,
                'user_id'     => TenantContext::userId(),
                'tipo'        => 'creado',
                'detalle'     => 'Convertido desde hallazgo #' . $finding['id'],
            ]);

            if ($digits !== '') {
                $existingByDigits[$digits] = [
                    'id'         => $prospectId,
                    'nombre'     => $finding['nombre'],
                    'finding_id' => (int) $finding['id'],
                ];
            }
            $created++;
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'ok'    => true,
                'data'  => ['created' => $created, 'linked' => $linked, 'notes' => $notes],
                'error' => null,
            ]);
        }

        $summary = "Conversión completada: {$created} prospecto(s) creado(s)";
        if ($linked > 0) {
            $summary .= ", {$linked} enlazado(s) a prospectos existentes por teléfono duplicado";
        }
        $summary .= '.';

        return redirect()->to('/findings')->with('success', $summary);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function loadProspectsByPhoneDigits(ProspectModel $prospectModel, int $tenantId): array
    {
        $rows = $prospectModel->forTenant($tenantId)
            ->select('id, nombre, telefono, finding_id')
            ->where('telefono IS NOT NULL', null, false)
            ->where('telefono !=', '')
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $digits = $this->phoneDigits($row['telefono'] ?? '');
            if ($digits !== '' && ! isset($map[$digits])) {
                $map[$digits] = $row;
            }
        }

        return $map;
    }

    private function normalizePhone(?string $phone): string
    {
        $trimmed = trim((string) $phone);
        if ($trimmed === '') {
            return '';
        }

        return (string) preg_replace('/(?!^\+)[^\d]/', '', $trimmed);
    }

    private function phoneDigits(?string $phone): string
    {
        return (string) preg_replace('/\D/', '', (string) $phone);
    }

    /**
     * @return array<int|string, mixed>
     */
    private function decodeJsonArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (! is_string($value) || trim($value) === '') {
            return [];
        }
        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }
}
