<?php

namespace App\Cells;

use App\Libraries\AiHandoff;
use App\Libraries\QuoteService;
use App\Libraries\TenantContext;
use App\Models\QuoteModel;
use App\Models\TicketModel;

/**
 * View cells de Fase 2 que se insertan en vistas de otros módulos (ficha del prospecto y chat)
 * sin tocar sus controladores.
 */
class SalesCells
{
    /**
     * Panel de cotizaciones y tickets en la ficha del prospecto (CU-L1, CU-L2).
     */
    public function prospectPanel(int $prospectId): string
    {
        $tenantId = TenantContext::requireId();
        $service  = new QuoteService();
        $quotes   = (new QuoteModel())->forTenant($tenantId)->where('prospect_id', $prospectId)->orderBy('id', 'DESC')->findAll(20);

        return view('tickets/_prospect_panel', [
            'prospectId' => $prospectId,
            'quotes'     => array_map(static fn (array $q): array => $q + ['moneda' => $service->currency($tenantId, $q)], $quotes),
            'tickets'    => (new TicketModel())->forTenant($tenantId)->where('prospect_id', $prospectId)->orderBy('id', 'DESC')->findAll(20),
        ], ['saveData' => false]);
    }

    /**
     * Estado de la IA y botón Pausar / Reactivar en el chat (CU-K4). Solo si el tenant usa agentes IA
     * o la IA ya está pausada para este prospecto.
     *
     * @param array<string, mixed> $prospect
     */
    public function aiToggle(array $prospect): string
    {
        $paused = (int) ($prospect['ai_paused'] ?? 0) === 1;
        if (! $paused && ! (new AiHandoff())->tenantHasActiveAgents(TenantContext::requireId())) {
            return '';
        }

        return view('tickets/_ai_toggle', ['prospectId' => (int) $prospect['id'], 'paused' => $paused], ['saveData' => false]);
    }
}
