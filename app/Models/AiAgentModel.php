<?php

namespace App\Models;

class AiAgentModel extends BaseTenantModel
{
    protected $table         = 'ai_agents';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id', 'nombre', 'rol', 'objetivo', 'tono', 'provider', 'model',
        'system_prompt', 'max_descuento_pct', 'horario_json', 'activo',
    ];
}
