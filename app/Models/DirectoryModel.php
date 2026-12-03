<?php

namespace App\Models;

class DirectoryModel extends BaseTenantModel
{
    protected $table         = 'directories';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id', 'nombre', 'url_base', 'pais', 'selectores', 'activo',
    ];
}

