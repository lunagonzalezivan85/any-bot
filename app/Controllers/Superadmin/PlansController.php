<?php

namespace App\Controllers\Superadmin;

use App\Controllers\BaseController;
use App\Models\PlanModel;
use App\Models\TenantModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class PlansController extends BaseController
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        helper('ui');
    }

    public function index(): string
    {
        $plans = (new PlanModel())->orderBy('id', 'ASC')->findAll();

        return view('superadmin/plans/index', [
            'title' => 'Planes — Superadmin',
            'plans' => $plans,
        ]);
    }

    public function new(): string
    {
        return view('superadmin/plans/form', [
            'title' => 'Nuevo Plan — Superadmin',
            'plan'  => null,
        ]);
    }

    public function create(): RedirectResponse
    {
        if (! $this->validate($this->planRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        (new PlanModel())->insert($this->extractPlanPayload());

        return redirect()->to('/superadmin/plans')->with('success', 'Plan creado correctamente.');
    }

    public function edit(int $id): string|RedirectResponse
    {
        $plan = (new PlanModel())->find($id);
        if (! $plan) {
            return redirect()->to('/superadmin/plans')->with('error', 'Plan no encontrado.');
        }

        return view('superadmin/plans/form', [
            'title' => 'Editar Plan — Superadmin',
            'plan'  => $plan,
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $planModel = new PlanModel();
        if (! $planModel->find($id)) {
            return redirect()->to('/superadmin/plans')->with('error', 'Plan no encontrado.');
        }

        if (! $this->validate($this->planRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $planModel->update($id, $this->extractPlanPayload());

        return redirect()->to('/superadmin/plans')->with('success', 'Plan actualizado correctamente.');
    }

    public function delete(int $id): RedirectResponse
    {
        $planModel = new PlanModel();
        if (! $planModel->find($id)) {
            return redirect()->to('/superadmin/plans')->with('error', 'Plan no encontrado.');
        }

        if ((new TenantModel())->where('plan_id', $id)->countAllResults() > 0) {
            return redirect()->to('/superadmin/plans')->with('error', 'No se puede eliminar un plan asignado a tenants.');
        }

        $planModel->delete($id);

        return redirect()->to('/superadmin/plans')->with('success', 'Plan eliminado correctamente.');
    }

    /**
     * @return array<string, string>
     */
    private function planRules(): array
    {
        return [
            'nombre'            => 'required|min_length[2]|max_length[80]',
            'max_busquedas_mes' => 'required|integer|greater_than_equal_to[0]',
            'max_prospectos'    => 'required|integer|greater_than_equal_to[0]',
            'max_agentes'       => 'required|integer|greater_than_equal_to[0]',
            'max_conv_wa_dia'   => 'required|integer|greater_than_equal_to[0]',
            'activo'            => 'permit_empty|in_list[0,1]',
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function extractPlanPayload(): array
    {
        return [
            'nombre'            => trim((string) $this->request->getPost('nombre')),
            'max_busquedas_mes' => (int) $this->request->getPost('max_busquedas_mes'),
            'max_prospectos'    => (int) $this->request->getPost('max_prospectos'),
            'max_agentes'       => (int) $this->request->getPost('max_agentes'),
            'max_conv_wa_dia'   => (int) $this->request->getPost('max_conv_wa_dia'),
            'activo'            => $this->request->getPost('activo') ? 1 : 0,
        ];
    }
}
