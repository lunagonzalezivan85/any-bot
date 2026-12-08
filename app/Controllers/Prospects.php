<?php

namespace App\Controllers;

use App\Libraries\CsvHandler;
use App\Libraries\TenantContext;
use App\Models\ActivityModel;
use App\Models\ProspectModel;
use App\Models\TagModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class Prospects extends BaseController
{
    public const STAGES = CsvHandler::STAGES;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        helper('ui');
    }

    public function index(): string
    {
        $tenantId = TenantContext::requireId();
        $etapa    = trim((string) $this->request->getGet('etapa'));
        $q        = trim((string) $this->request->getGet('q'));
        $viewMode = $this->request->getGet('view') === 'pipeline' ? 'pipeline' : 'table';

        $model = (new ProspectModel())->forTenant($tenantId);
        if ($etapa !== '' && in_array($etapa, self::STAGES, true)) {
            $model->where('etapa', $etapa);
        }
        if ($q !== '') {
            $model->groupStart()
                ->like('nombre', $q)
                ->orLike('telefono', $q)
                ->groupEnd();
        }

        $prospects = $model->orderBy('id', 'DESC')->findAll();
        $agents    = (new UserModel())->forTenant($tenantId)->where('activo', 1)->findAll();
        $agentMap  = array_column($agents, 'nombre', 'id');

        $prospectTags = $this->loadTagsByProspect($tenantId, array_column($prospects, 'id'));

        $stageCounts = array_fill_keys(self::STAGES, 0);
        foreach ($prospects as $p) {
            $s = $p['etapa'] ?? 'Nuevo';
            if (isset($stageCounts[$s])) {
                $stageCounts[$s]++;
            }
        }

        return view('prospects/index', [
            'title'        => 'Prospectos — ARM',
            'prospects'    => $prospects,
            'stages'       => self::STAGES,
            'etapa'        => $etapa,
            'q'            => $q,
            'viewMode'     => $viewMode,
            'agentMap'     => $agentMap,
            'prospectTags' => $prospectTags,
            'stageCounts'  => $stageCounts,
        ]);
    }

    public function create(): string
    {
        $tenantId = TenantContext::requireId();
        $agents   = (new UserModel())->forTenant($tenantId)->where('activo', 1)->findAll();

        return view('prospects/form', [
            'title'    => 'Nuevo prospecto — ARM',
            'prospect' => null,
            'stages'   => self::STAGES,
            'agents'   => $agents,
        ]);
    }

    public function store(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $rules    = $this->prospectValidationRules();

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $telefono = CsvHandler::normalizePhone($this->request->getPost('telefono'), CsvHandler::tenantCallingCode($tenantId));
        if ($telefono !== null) {
            $existing = (new ProspectModel())->forTenant($tenantId)->where('telefono', $telefono)->first();
            if ($existing) {
                if ($this->request->isAJAX()) {
                    return $this->response->setJSON([
                        'ok'    => true,
                        'data'  => ['id' => (int) $existing['id'], 'duplicate' => true],
                        'error' => null,
                    ]);
                }

                return redirect()->to('/prospects/show/' . $existing['id'])
                    ->with('error', 'Ya existe un prospecto con ese teléfono; se enlazó al registro existente.');
            }
        }

        $assignedTo = $this->resolveTenantAgentId($tenantId, $this->request->getPost('assigned_to'));
        $etapa      = (string) ($this->request->getPost('etapa') ?: 'Nuevo');

        $prospectModel = new ProspectModel();
        $id            = $prospectModel->insert([
            'tenant_id'   => $tenantId,
            'assigned_to' => $assignedTo,
            'nombre'      => trim((string) $this->request->getPost('nombre')),
            'telefono'    => $telefono,
            'email'       => $this->nullIfEmpty($this->request->getPost('email')),
            'web'         => $this->nullIfEmpty($this->request->getPost('web')),
            'direccion'   => $this->nullIfEmpty($this->request->getPost('direccion')),
            'rubro'       => $this->nullIfEmpty($this->request->getPost('rubro')),
            'zona'        => $this->nullIfEmpty($this->request->getPost('zona')),
            'fuente'      => $this->nullIfEmpty($this->request->getPost('fuente')) ?? 'Manual',
            'etapa'       => in_array($etapa, self::STAGES, true) ? $etapa : 'Nuevo',
            'notas'       => $this->nullIfEmpty($this->request->getPost('notas')),
        ]);

        $this->logActivity($tenantId, (int) $id, 'creado', 'Prospecto creado manualmente');

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => true, 'data' => ['id' => (int) $id], 'error' => null]);
        }

        return redirect()->to('/prospects/show/' . $id)->with('success', 'Prospecto creado correctamente.');
    }

    public function show(int $id): string
    {
        $tenantId = TenantContext::requireId();
        $prospect = $this->findTenantProspect($tenantId, $id);

        $agents   = (new UserModel())->forTenant($tenantId)->where('activo', 1)->findAll();
        $agentMap = array_column($agents, 'nombre', 'id');

        $allTags       = (new TagModel())->forTenant($tenantId)->orderBy('nombre', 'ASC')->findAll();
        $assignedTags  = $this->loadTagsByProspect($tenantId, [$id])[$id] ?? [];
        $assignedTagId = array_map(static fn (array $t): int => (int) $t['id'], $assignedTags);

        $activities = (new ActivityModel())
            ->forTenant($tenantId)
            ->where('prospect_id', $id)
            ->orderBy('id', 'DESC')
            ->findAll();

        $allUsers = (new UserModel())->forTenant($tenantId)->findAll();
        $userMap  = array_column($allUsers, 'nombre', 'id');

        return view('prospects/show', [
            'title'          => $prospect['nombre'] . ' — Prospectos',
            'prospect'       => $prospect,
            'stages'         => self::STAGES,
            'agents'         => $agents,
            'agentMap'       => $agentMap,
            'allTags'        => $allTags,
            'assignedTags'   => $assignedTags,
            'assignedTagIds' => $assignedTagId,
            'activities'     => $activities,
            'userMap'        => $userMap,
        ]);
    }

    public function edit(int $id): string
    {
        $tenantId = TenantContext::requireId();
        $prospect = $this->findTenantProspect($tenantId, $id);
        $agents   = (new UserModel())->forTenant($tenantId)->where('activo', 1)->findAll();

        return view('prospects/form', [
            'title'    => 'Editar prospecto — ARM',
            'prospect' => $prospect,
            'stages'   => self::STAGES,
            'agents'   => $agents,
        ]);
    }

    public function update(int $id): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $prospect = $this->findTenantProspect($tenantId, $id);

        if (! $this->validate($this->prospectValidationRules())) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $telefono = CsvHandler::normalizePhone($this->request->getPost('telefono'), CsvHandler::tenantCallingCode($tenantId));
        if ($telefono !== null) {
            $dup = (new ProspectModel())
                ->forTenant($tenantId)
                ->where('telefono', $telefono)
                ->where('id !=', $id)
                ->first();
            if ($dup) {
                return redirect()->back()->withInput()
                    ->with('error', 'Otro prospecto del tenant ya tiene ese teléfono.');
            }
        }

        $newStage   = (string) ($this->request->getPost('etapa') ?: $prospect['etapa']);
        $assignedTo = $this->resolveTenantAgentId($tenantId, $this->request->getPost('assigned_to'));

        (new ProspectModel())->update($id, [
            'assigned_to' => $assignedTo,
            'nombre'      => trim((string) $this->request->getPost('nombre')),
            'telefono'    => $telefono,
            'email'       => $this->nullIfEmpty($this->request->getPost('email')),
            'web'         => $this->nullIfEmpty($this->request->getPost('web')),
            'direccion'   => $this->nullIfEmpty($this->request->getPost('direccion')),
            'rubro'       => $this->nullIfEmpty($this->request->getPost('rubro')),
            'zona'        => $this->nullIfEmpty($this->request->getPost('zona')),
            'fuente'      => $this->nullIfEmpty($this->request->getPost('fuente')),
            'etapa'       => in_array($newStage, self::STAGES, true) ? $newStage : $prospect['etapa'],
            'notas'       => $this->nullIfEmpty($this->request->getPost('notas')),
        ]);

        if ($newStage !== $prospect['etapa']) {
            $this->logActivity($tenantId, $id, 'etapa', "Etapa cambiada de {$prospect['etapa']} a {$newStage}");
        }

        return redirect()->to('/prospects/show/' . $id)->with('success', 'Prospecto actualizado.');
    }

    public function delete(int $id): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $this->findTenantProspect($tenantId, $id);

        // R-I: soft delete (ProspectModel::$useSoftDeletes): el chat y el historial quedan archivados.
        (new ProspectModel())->forTenant($tenantId)->delete($id);

        return redirect()->to('/prospects')->with('success', 'Prospecto eliminado. Su chat quedó archivado.');
    }

    public function changeStage(int $id): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $prospect = $this->findTenantProspect($tenantId, $id);

        if (! $this->validate(['etapa' => 'required|in_list[' . implode(',', self::STAGES) . ']'])) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON([
                    'ok' => false, 'data' => null, 'error' => 'Etapa inválida.',
                ]);
            }

            return redirect()->back()->with('error', 'Etapa inválida.');
        }

        $newStage = (string) $this->request->getPost('etapa');
        if ($newStage !== $prospect['etapa']) {
            (new ProspectModel())->update($id, ['etapa' => $newStage]);
            $this->logActivity($tenantId, $id, 'etapa', "Etapa cambiada de {$prospect['etapa']} a {$newStage}");
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => true, 'data' => ['etapa' => $newStage], 'error' => null]);
        }

        return redirect()->back()->with('success', 'Etapa actualizada.');
    }

    public function assignAgent(int $id): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $this->findTenantProspect($tenantId, $id);

        if (! $this->validate(['assigned_to' => 'permit_empty|integer'])) {
            return redirect()->back()->with('error', 'Agente inválido.');
        }

        $agentId = $this->resolveTenantAgentId($tenantId, $this->request->getPost('assigned_to'));
        (new ProspectModel())->update($id, ['assigned_to' => $agentId]);

        $detalle = 'Agente desasignado';
        if ($agentId !== null) {
            $agent   = (new UserModel())->forTenant($tenantId)->find($agentId);
            $detalle = 'Asignado a ' . ($agent['nombre'] ?? ('#' . $agentId));
        }
        $this->logActivity($tenantId, $id, 'asignacion', $detalle);

        return redirect()->back()->with('success', 'Responsable actualizado.');
    }

    public function syncTags(int $id): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $this->findTenantProspect($tenantId, $id);

        $rawIds = $this->request->getPost('tag_ids');
        $tagIds = is_array($rawIds) ? array_values(array_unique(array_map('intval', $rawIds))) : [];
        $tagIds = array_filter($tagIds, static fn (int $tid): bool => $tid > 0);

        $validTagIds = [];
        if ($tagIds !== []) {
            $validTags   = (new TagModel())->forTenant($tenantId)->whereIn('id', $tagIds)->findAll();
            $validTagIds = array_map(static fn (array $t): int => (int) $t['id'], $validTags);
        }

        $db = db_connect();
        $db->table('prospect_tag')->where('prospect_id', $id)->delete();
        if ($validTagIds !== []) {
            $batch = array_map(
                static fn (int $tagId): array => ['prospect_id' => $id, 'tag_id' => $tagId],
                $validTagIds
            );
            $db->table('prospect_tag')->insertBatch($batch);
        }

        $this->logActivity($tenantId, $id, 'etiquetas', 'Etiquetas actualizadas (' . count($validTagIds) . ')');

        return redirect()->back()->with('success', 'Etiquetas actualizadas.');
    }

    public function addNote(int $id): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $this->findTenantProspect($tenantId, $id);

        if (! $this->validate(['detalle' => 'required|max_length[2000]'])) {
            return redirect()->back()->with('error', 'La nota es obligatoria (máx. 2000 caracteres).');
        }

        $this->logActivity($tenantId, $id, 'nota', trim((string) $this->request->getPost('detalle')));

        return redirect()->back()->with('success', 'Nota agregada.');
    }

    private function findTenantProspect(int $tenantId, int $id): array
    {
        $prospect = (new ProspectModel())->forTenant($tenantId)->find($id);
        if (! $prospect) {
            throw PageNotFoundException::forPageNotFound('Prospecto no encontrado.');
        }

        return $prospect;
    }

    private function resolveTenantAgentId(int $tenantId, mixed $rawId): ?int
    {
        $id = (int) $rawId;
        if ($id <= 0) {
            return null;
        }
        $user = (new UserModel())->forTenant($tenantId)->find($id);

        return $user ? (int) $user['id'] : null;
    }

    private function logActivity(int $tenantId, int $prospectId, string $tipo, string $detalle): void
    {
        (new ActivityModel())->insert([
            'tenant_id'   => $tenantId,
            'prospect_id' => $prospectId,
            'user_id'     => TenantContext::userId(),
            'tipo'        => $tipo,
            'detalle'     => $detalle,
        ]);
    }

    /**
     * @return array<int, list<array<string, mixed>>>
     */
    private function loadTagsByProspect(int $tenantId, array $prospectIds): array
    {
        if ($prospectIds === []) {
            return [];
        }

        $rows = db_connect()->table('prospect_tag pt')
            ->select('pt.prospect_id, t.id, t.nombre, t.color')
            ->join('tags t', 't.id = pt.tag_id')
            ->where('t.tenant_id', $tenantId)
            ->whereIn('pt.prospect_id', $prospectIds)
            ->orderBy('t.nombre', 'ASC')
            ->get()
            ->getResultArray();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['prospect_id']][] = $row;
        }

        return $grouped;
    }

    private function prospectValidationRules(): array
    {
        return [
            'nombre'      => 'required|max_length[180]',
            'telefono'    => 'permit_empty|max_length[30]',
            'email'       => 'permit_empty|valid_email|max_length[150]',
            'web'         => 'permit_empty|max_length[255]',
            'direccion'   => 'permit_empty|max_length[255]',
            'rubro'       => 'permit_empty|max_length[120]',
            'zona'        => 'permit_empty|max_length[150]',
            'fuente'      => 'permit_empty|max_length[60]',
            'etapa'       => 'permit_empty|in_list[' . implode(',', self::STAGES) . ']',
            'assigned_to' => 'permit_empty|integer',
        ];
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
