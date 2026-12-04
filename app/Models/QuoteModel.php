<?php

namespace App\Models;

class QuoteModel extends BaseTenantModel
{
    protected $table         = 'quotes';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id', 'prospect_id', 'created_by_ai', 'items_json',
        'descuento_pct', 'total', 'estado', 'payment_url',
    ];
}
