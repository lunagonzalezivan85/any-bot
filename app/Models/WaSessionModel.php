<?php

namespace App\Models;

class WaSessionModel extends BaseTenantModel
{
    protected $table         = 'wa_sessions';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $createdField  = '';
    protected $allowedFields = ['tenant_id', 'telefono', 'estado', 'ultimo_qr_at'];
}

