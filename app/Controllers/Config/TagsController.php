<?php

namespace App\Controllers\Config;

use App\Libraries\TenantContext;
use App\Models\TagModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Manage free-form prospect tags per tenant.
 */
class TagsController extends BaseConfigController
{
    /** @var list<string> */
    private const ALLOWED_COLORS = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark'];

    public function index(): string
    {
        $tenantId = TenantContext::requireId();
        $tags     = (new TagModel())
            ->forTenant($tenantId)
            ->orderBy('nombre', 'ASC')
            ->findAll();

        return view('config/tags', [
            'title'     => 'Etiquetas — Configuración ARM',
            'activeTab' => 'tags',
            'tags'      => $tags,
            'colors'    => self::ALLOWED_COLORS,
        ]);
    }

    public function create(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $rules    = [
            'nombre' => 'required|min_length[1]|max_length[60]',
            'color'  => 'required|in_list[' . implode(',', self::ALLOWED_COLORS) . ']',
        ];

        if (! $this->validate($rules)) {
            return $this->respondError('config/tags', $this->firstValidationError(), 422);
        }

        $id = (new TagModel())->insert([
            'tenant_id' => $tenantId,
            'nombre'    => trim((string) $this->request->getPost('nombre')),
            'color'     => (string) $this->request->getPost('color'),
        ]);

        return $this->respondSuccess('config/tags', 'Etiqueta creada correctamente.', ['id' => $id]);
    }

    public function delete(int $id): ResponseInterface
    {
        $tagModel = new TagModel();
        if (! $this->findOwnedRecord($tagModel, $id)) {
            return $this->respondError('config/tags', 'Etiqueta no encontrada.', 404);
        }

        $tagModel->delete($id);

        return $this->respondSuccess('config/tags', 'Etiqueta eliminada correctamente.', ['id' => $id]);
    }
}
