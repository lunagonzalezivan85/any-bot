<?php

namespace App\Controllers\Superadmin;

use App\Controllers\BaseController;
use App\Models\ProspectModel;
use App\Models\SearchModel;
use App\Models\TenantModel;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use CodeIgniter\HTTP\RequestInterface;

class DashboardController extends BaseController
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        helper('ui');
    }

    public function index(): string
    {
        $tenantModel   = new TenantModel();
        $prospectModel = new ProspectModel();
        $searchModel   = new SearchModel();

        $monthStart = gmdate('Y-m-01 00:00:00');

        $metrics = [
            'tenants_activos'     => $tenantModel->where('estado', 'activo')->countAllResults(),
            'tenants_suspendidos' => $tenantModel->where('estado', 'suspendido')->countAllResults(),
            'total_prospectos'    => $prospectModel->countAllResults(),
            'busquedas_mes'       => $searchModel->where('created_at >=', $monthStart)->countAllResults(),
        ];

        $tenants = $tenantModel
            ->select('tenants.*, plans.nombre AS plan_nombre')
            ->join('plans', 'plans.id = tenants.plan_id', 'left')
            ->orderBy('tenants.id', 'DESC')
            ->findAll();

        return view('superadmin/dashboard', [
            'title'   => 'Panel Superadmin — ARM',
            'metrics' => $metrics,
            'tenants' => $tenants,
        ]);
    }
}
