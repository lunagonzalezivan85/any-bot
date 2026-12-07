<?php

namespace App\Controllers\Agents;

use App\Libraries\TenantContext;
use App\Models\AiAgentModel;
use App\Models\LlmKeyModel;
use App\Models\PlanModel;
use App\Models\TenantModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Estudio de agentes IA del tenant (CU-I1, CU-I2).
 */
class AiAgentsController extends BaseAgentsController
{
    public const PROVIDERS = ['ollama' => 'Ollama (local)', 'openai' => 'OpenAI', 'gemini' => 'Google Gemini'];
    public const ROLES     = ['ventas' => 'Ventas', 'soporte' => 'Soporte', 'mixto' => 'Mixto'];
    public const DAYS      = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];

    private const RULES = [
        'nombre'            => 'required|min_length[2]|max_length[100]',
        'rol'               => 'required|in_list[ventas,soporte,mixto]',
        'objetivo'          => 'permit_empty|max_length[255]',
        'tono'              => 'permit_empty|max_length[60]',
        'provider'          => 'required|in_list[ollama,openai,gemini]',
        'model'             => 'required|max_length[100]|regex_match[/^[\w.:\/-]+$/]',
        'llm_key_id'        => 'permit_empty|is_natural_no_zero',
        'system_prompt'     => 'required|min_length[10]|max_length[8000]',
        'max_descuento_pct' => 'required|decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
        'desde'             => 'permit_empty|regex_match[/^([01]\d|2[0-3]):[0-5]\d$/]',
        'hasta'             => 'permit_empty|regex_match[/^([01]\d|2[0-3]):[0-5]\d$/]',
    ];

    public function index(): string
    {
        $tenantId = TenantContext::requireId();

        $llmKeys  = (new LlmKeyModel())
            ->select('id, nombre, provider, key_hint, activo')
            ->forTenant($tenantId)
            ->where('activo', 1)
            ->orderBy('nombre', 'ASC')
            ->findAll();

        return view('agents/index', [
            'title'     => 'Agentes IA — ARM',
            'activeNav' => 'agents',
            'agents'    => (new AiAgentModel())->forTenant($tenantId)->orderBy('id', 'DESC')->findAll(),
            'llmKeys'   => $llmKeys,
            'usage'     => $this->aiAgentUsage($tenantId),
        ]);
    }

    public function create(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        if ($this->aiAgentUsage($tenantId)['limit_reached']) {
            return $this->respondError('agents', 'Límite de agentes IA de tu plan alcanzado. Actualiza tu plan.', 403);
        }
        if (! $this->validate(self::RULES)) {
            return $this->respondError('agents', $this->firstValidationError());
        }

        $id = (new AiAgentModel())->insert(['tenant_id' => $tenantId, 'activo' => 0] + $this->agentData());

        return $this->respondSuccess('agents', 'Agente IA creado. Pruébalo en el sandbox antes de activarlo.', ['id' => $id]);
    }

    public function update(int $id): ResponseInterface
    {
        $model = new AiAgentModel();
        if (! $this->findOwnedRecord($model, $id)) {
            return $this->respondError('agents', 'Agente IA no encontrado.', 404);
        }
        if (! $this->validate(self::RULES)) {
            return $this->respondError('agents', $this->firstValidationError());
        }

        $model->update($id, $this->agentData());

        return $this->respondSuccess('agents', 'Agente IA actualizado.', ['id' => $id]);
    }

    public function toggle(int $id): ResponseInterface
    {
        $model = new AiAgentModel();
        $agent = $this->findOwnedRecord($model, $id);
        if (! $agent) {
            return $this->respondError('agents', 'Agente IA no encontrado.', 404);
        }

        $activo = (int) $agent['activo'] === 1 ? 0 : 1;
        $model->update($id, ['activo' => $activo]);

        return $this->respondSuccess('agents', $activo ? 'Agente IA activado.' : 'Agente IA pausado.', ['id' => $id, 'activo' => $activo]);
    }

    public function delete(int $id): ResponseInterface
    {
        $model = new AiAgentModel();
        if (! $this->findOwnedRecord($model, $id)) {
            return $this->respondError('agents', 'Agente IA no encontrado.', 404);
        }

        $model->delete($id);

        return $this->respondSuccess('agents', 'Agente IA eliminado.', ['id' => $id]);
    }

    /**
     * @return array<string, mixed>
     */
    private function agentData(): array
    {
        $post  = fn (string $key): string => trim((string) $this->request->getPost($key));
        $days  = array_values(array_intersect(array_map('intval', (array) $this->request->getPost('dias')), array_keys(self::DAYS)));
        $desde = $post('desde');
        $hasta = $post('hasta');

        $llmKeyId = $post('llm_key_id') !== '' ? (int) $post('llm_key_id') : null;
        if ($llmKeyId !== null && ! $this->findOwnedRecord(new LlmKeyModel(), $llmKeyId)) {
            $llmKeyId = null;
        }

        return [
            'nombre'            => $post('nombre'),
            'rol'               => $post('rol'),
            'objetivo'          => $post('objetivo') ?: null,
            'tono'              => $post('tono') ?: null,
            'provider'          => $post('provider'),
            'model'             => $post('model'),
            'llm_key_id'        => $llmKeyId,
            'system_prompt'     => $post('system_prompt'),
            'max_descuento_pct' => $post('max_descuento_pct'),
            'horario_json'      => ($desde !== '' && $hasta !== '')
                ? json_encode(['dias' => $days, 'desde' => $desde, 'hasta' => $hasta])
                : null,
        ];
    }

    /**
     * @return array{count: int, max: int, limit_reached: bool}
     */
    private function aiAgentUsage(int $tenantId): array
    {
        $tenant = (new TenantModel())->find($tenantId);
        $plan   = $tenant ? (new PlanModel())->find($tenant['plan_id']) : null;
        $max    = (int) ($plan['max_ai_agents'] ?? 0);
        $count  = (new AiAgentModel())->forTenant($tenantId)->countAllResults();

        return ['count' => $count, 'max' => $max, 'limit_reached' => $count >= $max];
    }
}
