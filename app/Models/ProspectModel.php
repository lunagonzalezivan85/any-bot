<?php

namespace App\Models;

class ProspectModel extends BaseTenantModel
{
    protected $table         = 'prospects';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    // R-I: delete() archiva (deleted_at); el chat, cotizaciones y tickets se conservan. Purga real: delete($id, true).
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'tenant_id', 'finding_id', 'assigned_to', 'nombre', 'telefono',
        'email', 'web', 'direccion', 'rubro', 'zona', 'fuente',
        'etapa', 'notas', 'wa_valid', 'ai_paused',
    ];
}

