<?php

namespace App\Models;

class ProductModel extends BaseTenantModel
{
    protected $table         = 'products';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id', 'sku', 'nombre', 'descripcion', 'precio',
        'moneda', 'stock', 'payment_url', 'activo',
    ];
}
