<?php

namespace App\Models;

class TicketModel extends BaseTenantModel
{
    protected $table         = 'tickets';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id', 'prospect_id', 'assigned_to', 'asunto',
        'descripcion', 'prioridad', 'estado',
    ];
}
