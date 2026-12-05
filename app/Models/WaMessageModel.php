<?php

namespace App\Models;

class WaMessageModel extends BaseTenantModel
{
    protected $table         = 'wa_messages';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = [
        'tenant_id', 'prospect_id', 'user_id', 'ai_agent_id', 'direccion',
        'tipo', 'cuerpo', 'media_path', 'estado', 'wa_msg_id',
    ];
}

