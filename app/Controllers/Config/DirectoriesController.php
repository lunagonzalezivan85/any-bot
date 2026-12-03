<?php

namespace App\Controllers\Config;

use App\Libraries\TenantContext;
use App\Models\DirectoryModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Manage configurable local directories for scraping per tenant.
 */
class DirectoriesController extends BaseConfigController
{
    public function index(): string
    {
        $tenantId    = TenantContext::requireId();
        $directories = (new DirectoryModel())
            ->forTenant($tenantId)
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('config/directories', [
            'title'       => 'Directorios — Configuración ARM',
            'activeTab'   => 'directories',
            'directories' => $directories,
        ]);
    }

    public function create(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $rules    = [
            'nombre'     => 'required|min_length[2]|max_length[120]',
            'url_base'   => 'required|valid_url_strict|max_length[255]',
            'pais'       => 'required|min_length[2]|max_length[60]',
            'selectores' => 'permit_empty|max_length[4000]',
        ];

        if (! $this->validate($rules)) {
            return $this->respondError('config/directories', $this->firstValidationError(), 422);
        }

        $rawSelectores = trim((string) $this->request->getPost('selectores'));
        $selectores    = null;

        if ($rawSelectores !== '') {
            $decoded = json_decode($rawSelectores, true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                return $this->respondError('config/directories', 'El campo selectores debe ser un JSON válido.', 422);
            }
            $selectores = json_encode($decoded, JSON_UNESCAPED_UNICODE);
        }

        $id = (new DirectoryModel())->insert([
            'tenant_id'  => $tenantId,
            'nombre'     => trim((string) $this->request->getPost('nombre')),
            'url_base'   => trim((string) $this->request->getPost('url_base')),
            'pais'       => strtoupper(trim((string) $this->request->getPost('pais'))),
            'selectores' => $selectores,
            'activo'     => 1,
        ]);

        return $this->respondSuccess('config/directories', 'Directorio creado correctamente.', ['id' => $id]);
    }

    public function toggle(int $id): ResponseInterface
    {
        $directoryModel = new DirectoryModel();
        $directory      = $this->findOwnedRecord($directoryModel, $id);

        if (! $directory) {
            return $this->respondError('config/directories', 'Directorio no encontrado.', 404);
        }

        $nextActive = ((int) $directory['activo'] === 1) ? 0 : 1;
        $directoryModel->update($id, ['activo' => $nextActive]);

        return $this->respondSuccess('config/directories', 'Estado del directorio actualizado.', [
            'id'     => $id,
            'activo' => $nextActive,
        ]);
    }
}
