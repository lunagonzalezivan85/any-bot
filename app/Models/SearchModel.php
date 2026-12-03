<?php

namespace App\Models;

class SearchModel extends BaseTenantModel
{
    protected $table         = 'searches';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id', 'user_id', 'rubro', 'zona', 'fuentes', 'estado', 'error_msg',
    ];
}

