<?php

namespace App\Filters;

use App\Libraries\TenantContext;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (! $session->get('user_id')) {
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

