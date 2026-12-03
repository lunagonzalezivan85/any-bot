<?php

namespace App\Models;

class TagModel extends BaseTenantModel
{
    protected $table         = 'tags';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = ['tenant_id', 'nombre', 'color'];
}

