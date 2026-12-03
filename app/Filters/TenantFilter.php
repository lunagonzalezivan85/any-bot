<?php

namespace App\Filters;

use App\Libraries\TenantContext;
use App\Models\TenantModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class TenantFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        TenantContext::setFromSession();
        $tenantId = TenantContext::id();

        if ($tenantId === null) {
            return redirect()->to('/login')->with('error', 'Se requiere un tenant activo.');
        }

        $tenant = (new TenantModel())->find($tenantId);
        if (! $tenant || $tenant['estado'] !== 'activo') {
            session()->remove(['user_id', 'tenant_id', 'nombre', 'email', 'rol']);
            session()->destroy();
            TenantContext::clear();

            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['ok' => false, 'data' => null, 'error' => 'Cuenta suspendida.']);
            }

            return redirect()->to('/login')->with('error', 'Tu cuenta está suspendida. Contacta al administrador.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
