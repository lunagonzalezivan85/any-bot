<?php

namespace App\Controllers;

use App\Libraries\TenantContext;
use App\Models\TenantModel;
use App\Models\UserModel;

class AuthController extends BaseController
{
    public function loginForm()
    {
        if (session()->get('user_id')) {
            return redirect()->to($this->homeRoute((string) session()->get('rol')));
        }

        return view('auth/login');
    }

    public function attemptLogin()
    {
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

        if (! $user || ! $user['activo'] || ! password_verify($password, $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Credenciales inválidas o usuario inactivo.');
        }

        if ($user['rol'] !== 'superadmin') {
            $tenant = $user['tenant_id'] ? (new TenantModel())->find($user['tenant_id']) : null;
            if (! $tenant || $tenant['estado'] !== 'activo') {
                return redirect()->back()->withInput()->with('error', 'Tu cuenta de empresa está suspendida.');
            }
        }

        session()->regenerate();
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
