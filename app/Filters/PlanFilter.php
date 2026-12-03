<?php

namespace App\Filters;

use App\Libraries\TenantContext;
use App\Models\PlanModel;
use App\Models\ProspectModel;
use App\Models\SearchModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PlanFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $resource = $arguments[0] ?? null;
        $tenantId = TenantContext::id();
        if (! $resource || $tenantId === null) {
            return;
        }

        $tenant = (new TenantModel())->find($tenantId);
        $plan   = $tenant ? (new PlanModel())->find($tenant['plan_id']) : null;
        if (! $plan) {
            return;
        }

        $exceeded = match ($resource) {
            'busquedas' => (new SearchModel())->forTenant($tenantId)
                ->where('created_at >=', date('Y-m-01 00:00:00'))
                ->countAllResults() >= (int) $plan['max_busquedas_mes'],
            'prospectos' => (new ProspectModel())->forTenant($tenantId)
                ->countAllResults() >= (int) $plan['max_prospectos'],
            'agentes' => (new UserModel())->forTenant($tenantId)
                ->where('activo', 1)
                ->countAllResults() >= (int) $plan['max_agentes'],
            default => false,
        };

        if ($exceeded) {
            $msg = 'Límite del plan alcanzado. Actualiza tu plan.';
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['ok' => false, 'data' => null, 'error' => $msg]);
            }

            return redirect()->back()->with('error', $msg);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}

