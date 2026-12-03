<?php

namespace App\Controllers\Config;

use App\Libraries\TenantContext;
use App\Models\DirectoryModel;
use App\Models\TagModel;
use App\Models\TenantModel;
use App\Models\UserModel;
use App\Models\WaTemplateModel;

/**
 * Main tenant configuration overview controller.
 */
class IndexController extends BaseConfigController
{
    public function index(): string
    {
        $tenantId = TenantContext::requireId();
        $tenant   = (new TenantModel())->find($tenantId);

        $data = [
            'title'     => 'Configuración del Tenant — ARM',
            'activeTab' => 'resumen',
            'tenant'    => $tenant,
            'usage'     => $this->agentPlanUsage($tenantId),
            'counts'    => [
                'agents'      => (new UserModel())->forTenant($tenantId)->where('rol', 'agente')->countAllResults(),
                'tags'        => (new TagModel())->forTenant($tenantId)->countAllResults(),
                'templates'   => (new WaTemplateModel())->forTenant($tenantId)->countAllResults(),
                'directories' => (new DirectoryModel())->forTenant($tenantId)->countAllResults(),
            ],
        ];

        return view('config/index', $data);
    }
}
