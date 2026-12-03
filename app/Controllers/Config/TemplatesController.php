<?php

namespace App\Controllers\Config;

use App\Libraries\TenantContext;
use App\Models\WaTemplateModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Manage WhatsApp message templates per tenant.
 */
class TemplatesController extends BaseConfigController
{
    public function index(): string
    {
        $tenantId  = TenantContext::requireId();
        $templates = (new WaTemplateModel())
            ->forTenant($tenantId)
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('config/templates', [
            'title'     => 'Plantillas WhatsApp — Configuración ARM',
            'activeTab' => 'templates',
            'templates' => $templates,
        ]);
    }

    public function create(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $rules    = [
            'nombre' => 'required|min_length[2]|max_length[100]',
            'cuerpo' => 'required|min_length[2]|max_length[2000]',
        ];

        if (! $this->validate($rules)) {
            return $this->respondError('config/templates', $this->firstValidationError(), 422);
        }

        $id = (new WaTemplateModel())->insert([
            'tenant_id' => $tenantId,
            'nombre'    => trim((string) $this->request->getPost('nombre')),
            'cuerpo'    => trim((string) $this->request->getPost('cuerpo')),
        ]);

        return $this->respondSuccess('config/templates', 'Plantilla creada correctamente.', ['id' => $id]);
    }

    public function update(int $id): ResponseInterface
    {
        $templateModel = new WaTemplateModel();
        if (! $this->findOwnedRecord($templateModel, $id)) {
            return $this->respondError('config/templates', 'Plantilla no encontrada.', 404);
        }

        $rules = [
            'nombre' => 'required|min_length[2]|max_length[100]',
            'cuerpo' => 'required|min_length[2]|max_length[2000]',
        ];

        if (! $this->validate($rules)) {
            return $this->respondError('config/templates', $this->firstValidationError(), 422);
        }

        $templateModel->update($id, [
            'nombre' => trim((string) $this->request->getPost('nombre')),
            'cuerpo' => trim((string) $this->request->getPost('cuerpo')),
        ]);

        return $this->respondSuccess('config/templates', 'Plantilla actualizada correctamente.', ['id' => $id]);
    }

    public function delete(int $id): ResponseInterface
    {
        $templateModel = new WaTemplateModel();
        if (! $this->findOwnedRecord($templateModel, $id)) {
            return $this->respondError('config/templates', 'Plantilla no encontrada.', 404);
        }

        $templateModel->delete($id);

        return $this->respondSuccess('config/templates', 'Plantilla eliminada correctamente.', ['id' => $id]);
    }
}
