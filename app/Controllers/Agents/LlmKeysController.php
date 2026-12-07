<?php

namespace App\Controllers\Agents;

use App\Libraries\SecretVault;
use App\Libraries\TenantContext;
use App\Models\LlmKeyModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Gestor de API Keys LLM por tenant (cifradas con SecretVault).
 */
class LlmKeysController extends BaseAgentsController
{
    public const PROVIDERS = [
        'openai' => 'OpenAI',
        'gemini' => 'Google Gemini',
        'ollama' => 'Ollama (token opcional)',
    ];

    public function index(): string
    {
        $tenantId = TenantContext::requireId();
        $keys     = (new LlmKeyModel())
            ->select('id, tenant_id, nombre, provider, key_hint, activo, created_at')
            ->forTenant($tenantId)
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('agents/keys', [
            'title'     => 'API Keys LLM — ARM',
            'activeNav' => 'keys',
            'keys'      => $keys,
        ]);
    }

    public function create(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $rules    = [
            'nombre'   => 'required|min_length[2]|max_length[80]',
            'provider' => 'required|in_list[openai,gemini,ollama]',
            'api_key'  => 'required|min_length[8]|max_length[500]',
        ];

        if (! $this->validate($rules)) {
            return $this->respondError('agents/keys', $this->firstValidationError());
        }

        $plain = trim((string) $this->request->getPost('api_key'));
        $id    = (new LlmKeyModel())->insert([
            'tenant_id'   => $tenantId,
            'nombre'      => trim((string) $this->request->getPost('nombre')),
            'provider'    => trim((string) $this->request->getPost('provider')),
            'api_key_enc' => SecretVault::encrypt($plain),
            'key_hint'    => SecretVault::maskHint($plain),
            'activo'      => 1,
        ]);

        return $this->respondSuccess('agents/keys', 'API Key guardada de forma cifrada.', ['id' => $id]);
    }

    public function toggle(int $id): ResponseInterface
    {
        $model = new LlmKeyModel();
        $row   = $this->findOwnedRecord($model, $id);
        if (! $row) {
            return $this->respondError('agents/keys', 'API Key no encontrada.', 404);
        }

        $activo = (int) $row['activo'] === 1 ? 0 : 1;
        $model->update($id, ['activo' => $activo]);

        return $this->respondSuccess('agents/keys', $activo ? 'API Key activada.' : 'API Key desactivada.', ['id' => $id, 'activo' => $activo]);
    }

    public function delete(int $id): ResponseInterface
    {
        $model = new LlmKeyModel();
        if (! $this->findOwnedRecord($model, $id)) {
            return $this->respondError('agents/keys', 'API Key no encontrada.', 404);
        }

        $model->delete($id);

        return $this->respondSuccess('agents/keys', 'API Key eliminada.', ['id' => $id]);
    }
}
