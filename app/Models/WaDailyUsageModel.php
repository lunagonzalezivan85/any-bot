<?php

namespace App\Models;

class WaDailyUsageModel extends BaseTenantModel
{
    protected $table         = 'wa_daily_usage';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = ['tenant_id', 'fecha', 'conversaciones_nuevas'];
}

