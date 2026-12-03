<?php

namespace App\Models;

class WaTemplateModel extends BaseTenantModel
{
    protected $table         = 'wa_templates';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = ['tenant_id', 'nombre', 'cuerpo'];
}

