<?php

namespace App\Controllers\Agents;

use App\Libraries\AgentsClient;
use App\Libraries\TenantContext;
use App\Models\AiAgentModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Chat de prueba con un agente IA antes de activarlo (CU-I3, API_AGENTES §2).
 */
class SandboxController extends BaseAgentsController
{
    public function index(): string
    {
        return $this->render();
    }

    public function send(): ResponseInterface|string
    {
        if (! $this->validate([
            'ai_agent_id' => 'required|is_natural_no_zero',
            'prompt_test' => 'required|min_length[2]|max_length[2000]',
        ])) {
            return $this->respondError('agents/sandbox', $this->firstValidationError());
        }

        $agentId = (int) $this->request->getPost('ai_agent_id');
        if (! $this->findOwnedRecord(new AiAgentModel(), $agentId)) {
            return $this->respondError('agents/sandbox', 'Agente IA no encontrado.', 404);
        }

        $prompt = trim((string) $this->request->getPost('prompt_test'));
        $result = (new AgentsClient())->sandbox(TenantContext::requireId(), $agentId, $prompt);

        if ($this->request->isAJAX()) {
            if (! ($result['ok'] ?? false)) {
                $err = (string) ($result['error'] ?? '');
                if ($err === 'llm_http_503') {
                    $result['error'] = 'El modelo de IA está saturado temporalmente (HTTP 503). Intenta de nuevo en unos segundos.';
                } elseif ($err === 'llm_http_429') {
                    $result['error'] = 'Se alcanzó el límite temporal de peticiones de tu API Key (HTTP 429).';
                }
            }
            $result['csrf'] = ['name' => csrf_token(), 'hash' => csrf_hash()];

            return $this->response->setStatusCode($result['ok'] ? 200 : 502)->setJSON($result);
        }

        return $this->render(['agentId' => $agentId, 'prompt' => $prompt, 'result' => $result]);
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function render(array $extra = []): string
    {
        $agents = (new AiAgentModel())->forTenant(TenantContext::requireId())->orderBy('nombre')->findAll();

        return view('agents/sandbox', $extra + [
            'title'     => 'Sandbox de agentes IA — ARM',
            'activeNav' => 'sandbox',
            'agents'    => $agents,
            'agentId'   => (int) $this->request->getGet('agent'),
            'prompt'    => '',
            'result'    => null,
        ]);
    }
}
