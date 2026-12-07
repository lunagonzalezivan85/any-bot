<?php

namespace App\Models;

class LlmKeyModel extends BaseTenantModel
{
    protected $table         = 'llm_keys';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = ['tenant_id', 'nombre', 'provider', 'api_key_enc', 'key_hint', 'activo'];
}
