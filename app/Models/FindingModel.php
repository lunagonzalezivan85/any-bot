<?php

namespace App\Models;

class FindingModel extends BaseTenantModel
{
    protected $table         = 'findings';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = [
        'tenant_id', 'search_id', 'nombre', 'telefono', 'web', 'direccion',
        'rubro', 'zona', 'rating', 'num_resenas', 'resenas', 'sociales',
        'fuente', 'fuente_url', 'convertido',
    ];
}

