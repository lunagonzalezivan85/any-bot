<?php

namespace App\Controllers\Config;

use App\Libraries\TenantContext;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Manage tenant agents (list, create within plan limits, activate/deactivate).
 */
class AgentsController extends BaseConfigController
{
    public function index(): string
    {
        $tenantId = TenantContext::requireId();
        $agents   = (new UserModel())
            ->forTenant($tenantId)
            ->where('rol', 'agente')
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('config/agents', [
            'title'     => 'Agentes — Configuración ARM',
            'activeTab' => 'agents',
            'agents'    => $agents,
            'usage'     => $this->agentPlanUsage($tenantId),
        ]);
    }

    public function create(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $usage    = $this->agentPlanUsage($tenantId);

        if ($usage['limit_reached']) {
            return $this->respondError('config/agents', 'Límite del plan alcanzado. Actualiza tu plan.', 403);
        }

        $rules = [
            'nombre'   => 'required|min_length[2]|max_length[120]',
            'email'    => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'password' => 'required|min_length[8]|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return $this->respondError('config/agents', $this->firstValidationError(), 422);
        }

        $userModel = new UserModel();
        $id        = $userModel->insert([
            'tenant_id' => $tenantId,
            'nombre'    => trim((string) $this->request->getPost('nombre')),
            'email'     => strtolower(trim((string) $this->request->getPost('email'))),
            'password'  => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'rol'       => 'agente',
            'activo'    => 1,
        ]);

        return $this->respondSuccess('config/agents', 'Agente creado correctamente.', ['id' => $id]);
    }

    public function toggle(int $id): ResponseInterface
    {
        $tenantId  = TenantContext::requireId();
        $userModel = new UserModel();
        $agent     = $userModel->forTenant($tenantId)->where('rol', 'agente')->find($id);

        if (! $agent) {
            return $this->respondError('config/agents', 'Agente no encontrado.', 404);
        }

        $nextActive = ((int) $agent['activo'] === 1) ? 0 : 1;
        if ($nextActive === 1 && $this->agentPlanUsage($tenantId)['limit_reached']) {
            return $this->respondError('config/agents', 'Límite del plan alcanzado. Actualiza tu plan.', 403);
        }

        $userModel->update($id, ['activo' => $nextActive]);

        return $this->respondSuccess('config/agents', 'Estado del agente actualizado.', [
            'id'     => $id,
            'activo' => $nextActive,
        ]);
    }
}
