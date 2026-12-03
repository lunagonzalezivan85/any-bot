<?php

namespace App\Models;

class UserModel extends BaseTenantModel
{
    protected $table         = 'users';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id', 'nombre', 'email', 'password', 'rol', 'activo',
    ];
}

