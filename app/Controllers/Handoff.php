<?php

namespace App\Controllers;

use App\Controllers\Config\BaseConfigController;
use App\Libraries\AiHandoff;
use App\Libraries\TenantContext;
use App\Models\ProspectModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Botón Pausar / Reactivar IA del chat (CU-K4).
 */
class Handoff extends BaseConfigController
{
    public function toggle(int $prospectId): ResponseInterface
    {
        $prospect = $this->findOwnedRecord(new ProspectModel(), $prospectId)
            ?? throw PageNotFoundException::forPageNotFound('Prospecto no encontrado.');

        $paused = (int) $prospect['ai_paused'] !== 1;
        (new AiHandoff())->setPaused(TenantContext::requireId(), $prospectId, $paused, TenantContext::userId(), 'desde el chat');

        return $this->respondSuccess(
            'chat/prospect/' . $prospectId,
            $paused ? 'IA pausada: este chat lo atiende una persona.' : 'IA reactivada para este prospecto.',
            ['ai_paused' => $paused ? 1 : 0]
        );
    }
}
