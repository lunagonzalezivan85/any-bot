<?php

namespace App\Models;

class NotificationModel extends BaseTenantModel
{
    protected $table         = 'notifications';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = ['tenant_id', 'user_id', 'tipo', 'payload', 'leida'];
}

