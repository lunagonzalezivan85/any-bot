<?php

namespace App\Filters;

use App\Libraries\TenantContext;
use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $userId  = (int) $session->get('user_id');

        // SEC-1: un usuario desactivado, borrado o con rol/tenant cambiado pierde la sesión en su siguiente petición.
        $user  = $userId > 0 ? (new UserModel())->find($userId) : null;
        $stale = $user === null || ! $user['activo'] || $user['rol'] !== $session->get('rol')
            || (int) $user['tenant_id'] !== (int) $session->get('tenant_id');

        if ($stale) {
            if ($userId > 0) {
                $session->remove(['user_id', 'tenant_id', 'nombre', 'email', 'rol']);
                $session->destroy();
                TenantContext::clear();
            }
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON(['ok' => false, 'data' => null, 'error' => 'No autenticado.']);
            }

            return redirect()->to('/login');
        }

        TenantContext::setFromSession();
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
