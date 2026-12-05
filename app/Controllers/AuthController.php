<?php

namespace App\Controllers;

use App\Libraries\LoginThrottle;
use App\Libraries\TenantContext;
use App\Models\TenantModel;
use App\Models\UserModel;

class AuthController extends BaseController
{
    // Hash de relleno: con un email inexistente igual se corre password_verify (mismo tiempo de respuesta).
    private const DUMMY_HASH = '$2y$12$4alx20jMqTi3twiLEWvxS.116wMlG2A0YDpy6CqqnmREueKs9y30e';

    public function loginForm()
    {
        if (session()->get('user_id')) {
            return redirect()->to($this->homeRoute((string) session()->get('rol')));
        }

        return view('auth/login');
    }

    public function attemptLogin()
    {
        $ip = $this->request->getIPAddress();
        if (LoginThrottle::blocked($ip)) {
            return redirect()->back()->withInput()->with('error', 'Demasiados intentos fallidos. Espera 15 minutos e inténtalo de nuevo.');
        }

        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[6]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email    = (string) $this->request->getPost('email');
        $password = (string) $this->request->getPost('password');
        $user     = (new UserModel())->where('email', $email)->first();
        $valid    = password_verify($password, $user['password'] ?? self::DUMMY_HASH);

        if (! $user || ! $user['activo'] || ! $valid) {
            LoginThrottle::fail($ip);

            return redirect()->back()->withInput()->with('error', 'Credenciales inválidas o usuario inactivo.');
        }

        if ($user['rol'] !== 'superadmin') {
            $tenant = $user['tenant_id'] ? (new TenantModel())->find($user['tenant_id']) : null;
            if (! $tenant || $tenant['estado'] !== 'activo') {
                return redirect()->back()->withInput()->with('error', 'Tu cuenta de empresa está suspendida.');
            }
        }

        LoginThrottle::clear($ip);
        session()->regenerate(true);
        session()->set([
            'user_id'   => (int) $user['id'],
            'tenant_id' => $user['tenant_id'] !== null ? (int) $user['tenant_id'] : null,
            'nombre'    => $user['nombre'],
            'email'     => $user['email'],
            'rol'       => $user['rol'],
        ]);

        TenantContext::setFromSession();

        return redirect()->to($this->homeRoute($user['rol']));
    }

    public function logout()
    {
        session()->remove(['user_id', 'tenant_id', 'nombre', 'email', 'rol']);
        session()->destroy();
        TenantContext::clear();

        return redirect()->to('/login');
    }

    private function homeRoute(string $rol): string
    {
        return $rol === 'superadmin' ? '/superadmin' : '/dashboard';
    }
}
