<?php

namespace App\Libraries;

use App\Models\ActivityModel;
use App\Models\AiAgentModel;
use App\Models\ProspectModel;

/**
 * Control humano de la IA por prospecto (CU-K4, R-M): pausar / reactivar `prospects.ai_paused`.
 */
class AiHandoff
{
    public function setPaused(int $tenantId, int $prospectId, bool $paused, ?int $userId, string $motivo): void
    {
        (new ProspectModel())->forTenant($tenantId)->update($prospectId, ['ai_paused' => $paused ? 1 : 0]);
        (new ActivityModel())->insert([
            'tenant_id'   => $tenantId,
            'prospect_id' => $prospectId,
            'user_id'     => $userId,
            'tipo'        => 'nota',
            'detalle'     => ($paused ? 'IA pausada: ' : 'IA reactivada: ') . $motivo,
        ]);
    }

    /**
     * R-M: un humano respondió a mano → pausa la IA de ese prospecto si el tenant tiene agentes IA activos.
     *
     * @param array<string, mixed> $prospect
     */
    public function pauseForHumanReply(int $tenantId, array $prospect, ?int $userId): bool
    {
        if ((int) ($prospect['ai_paused'] ?? 0) === 1 || ! $this->tenantHasActiveAgents($tenantId)) {
            return false;
        }
        $this->setPaused($tenantId, (int) $prospect['id'], true, $userId, 'respuesta manual de un humano');

        return true;
    }

    public function tenantHasActiveAgents(int $tenantId): bool
    {
        return (new AiAgentModel())->forTenant($tenantId)->where('activo', 1)->countAllResults() > 0;
    }
}
