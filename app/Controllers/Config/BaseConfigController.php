<?php

namespace App\Controllers\Config;

use App\Controllers\BaseController;
use App\Libraries\TenantContext;
use App\Models\BaseTenantModel;
use App\Models\PlanModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Shared helpers for tenant configuration controllers.
 */
abstract class BaseConfigController extends BaseController
{
    /**
     * Return JSON for AJAX requests or redirect with success flash.
     */
    protected function respondSuccess(string $redirectTo, string $message, mixed $data = null): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'ok'    => true,
                'data'  => $data,
                'error' => null,
            ]);
        }

        return redirect()->to(site_url($redirectTo))->with('success', $message);
    }

    /**
     * Return JSON error for AJAX requests or redirect with error flash.
     */
    protected function respondError(string $redirectTo, string $message, int $status = 422): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($status)->setJSON([
                'ok'    => false,
                'data'  => null,
                'error' => $message,
            ]);
        }

        return redirect()->to(site_url($redirectTo))->withInput()->with('error', $message);
    }

    /**
     * Fetch a record owned by the active tenant.
     *
     * @return array<string, mixed>|null
     */
    protected function findOwnedRecord(BaseTenantModel $model, int $id): ?array
    {
        $tenantId = TenantContext::requireId();

        return $model->forTenant($tenantId)->find($id);
    }

    /**
     * Compute active user count against the tenant plan's max_agentes limit.
     *
     * @return array{active_count: int, max_agentes: int, plan_nombre: string, limit_reached: bool}
     */
    protected function agentPlanUsage(int $tenantId): array
    {
        $tenant      = (new TenantModel())->find($tenantId);
        $plan        = $tenant ? (new PlanModel())->find($tenant['plan_id']) : null;
        $maxAgentes  = $plan ? (int) $plan['max_agentes'] : 0;
        $activeCount = (new UserModel())->forTenant($tenantId)->where('activo', 1)->countAllResults();

        return [
            'active_count'  => $activeCount,
            'max_agentes'   => $maxAgentes,
            'plan_nombre'   => $plan['nombre'] ?? 'Sin plan',
            'limit_reached' => $maxAgentes > 0 && $activeCount >= $maxAgentes,
        ];
    }

    /**
     * Format first validation error into a single readable message.
     */
    protected function firstValidationError(): string
    {
        $errors = $this->validator?->getErrors() ?? [];

        return $errors !== [] ? (string) reset($errors) : 'Datos inválidos.';
    }
}
