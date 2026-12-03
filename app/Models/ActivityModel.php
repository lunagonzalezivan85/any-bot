<?php

namespace App\Models;

class ActivityModel extends BaseTenantModel
{
    protected $table         = 'activities';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = ['tenant_id', 'prospect_id', 'user_id', 'tipo', 'detalle'];
}

