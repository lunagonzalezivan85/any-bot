<?php

namespace App\Controllers\Superadmin;

use App\Controllers\BaseController;
use App\Models\PlanModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class TenantsController extends BaseController
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        helper('ui');
    }

    public function index(): string
    {
        $tenants = (new TenantModel())
            ->select('tenants.*, plans.nombre AS plan_nombre')
            ->join('plans', 'plans.id = tenants.plan_id', 'left')
            ->orderBy('tenants.id', 'DESC')
            ->findAll();

        return view('superadmin/tenants/index', [
            'title'   => 'Tenants — Superadmin',
            'tenants' => $tenants,
        ]);
    }

    public function new(): string
    {
        return view('superadmin/tenants/form', [
            'title'  => 'Nuevo Tenant — Superadmin',
            'tenant' => null,
            'plans'  => (new PlanModel())->orderBy('nombre', 'ASC')->findAll(),
        ]);
    }

    public function create(): RedirectResponse
    {
        $rules = [
            'nombre'         => 'required|min_length[2]|max_length[120]',
            'plan_id'        => 'required|integer|is_not_unique[plans.id]',
            'pais'           => 'required|alpha|exact_length[2]',
            'estado'         => 'permit_empty|in_list[activo,suspendido]',
            'admin_nombre'   => 'required|min_length[2]|max_length[120]',
            'admin_email'    => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'admin_password' => 'required|min_length[6]|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $db = db_connect();
        $db->transStart();

        $tenantId = (new TenantModel())->insert([
            'nombre'  => trim((string) $this->request->getPost('nombre')),
            'plan_id' => (int) $this->request->getPost('plan_id'),
            'pais'    => strtoupper(trim((string) $this->request->getPost('pais'))),
            'estado'  => (string) ($this->request->getPost('estado') ?: 'activo'),
        ]);

        (new UserModel())->insert([
            'tenant_id' => $tenantId,
            'nombre'    => trim((string) $this->request->getPost('admin_nombre')),
            'email'     => strtolower(trim((string) $this->request->getPost('admin_email'))),
            'password'  => password_hash((string) $this->request->getPost('admin_password'), PASSWORD_DEFAULT),
            'rol'       => 'tenant_admin',
            'activo'    => 1,
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'No se pudo crear el tenant.');
        }

        return redirect()->to('/superadmin/tenants')->with('success', 'Tenant y administrador creados correctamente.');
    }

    public function edit(int $id): string|RedirectResponse
    {
        $tenant = (new TenantModel())->find($id);
        if (! $tenant) {
            return redirect()->to('/superadmin/tenants')->with('error', 'Tenant no encontrado.');
        }

        return view('superadmin/tenants/form', [
            'title'  => 'Editar Tenant — Superadmin',
            'tenant' => $tenant,
            'plans'  => (new PlanModel())->orderBy('nombre', 'ASC')->findAll(),
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $tenantModel = new TenantModel();
        if (! $tenantModel->find($id)) {
            return redirect()->to('/superadmin/tenants')->with('error', 'Tenant no encontrado.');
        }

        $rules = [
            'nombre'  => 'required|min_length[2]|max_length[120]',
            'plan_id' => 'required|integer|is_not_unique[plans.id]',
            'pais'    => 'required|alpha|exact_length[2]',
            'estado'  => 'required|in_list[activo,suspendido]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $tenantModel->update($id, [
            'nombre'  => trim((string) $this->request->getPost('nombre')),
            'plan_id' => (int) $this->request->getPost('plan_id'),
            'pais'    => strtoupper(trim((string) $this->request->getPost('pais'))),
            'estado'  => (string) $this->request->getPost('estado'),
        ]);

        return redirect()->to('/superadmin/tenants')->with('success', 'Tenant actualizado correctamente.');
    }

    public function toggleStatus(int $id): RedirectResponse
    {
        $tenantModel = new TenantModel();
        $tenant      = $tenantModel->find($id);
        if (! $tenant) {
            return redirect()->back()->with('error', 'Tenant no encontrado.');
        }

        $next = $tenant['estado'] === 'activo' ? 'suspendido' : 'activo';
        $tenantModel->update($id, ['estado' => $next]);

        $msg = $next === 'suspendido' ? 'Tenant suspendido.' : 'Tenant reactivado.';

        return redirect()->back()->with('success', $msg);
    }

    public function delete(int $id): RedirectResponse
    {
        $tenantModel = new TenantModel();
        if (! $tenantModel->find($id)) {
            return redirect()->to('/superadmin/tenants')->with('error', 'Tenant no encontrado.');
        }

        $tenantModel->delete($id);

        return redirect()->to('/superadmin/tenants')->with('success', 'Tenant eliminado correctamente.');
    }
}
