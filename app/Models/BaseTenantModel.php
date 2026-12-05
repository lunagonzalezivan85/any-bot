<?php

namespace App\Models;

use App\Libraries\TenantContext;
use CodeIgniter\Model;

/**
 * Base model for tenant-scoped tables.
 */
abstract class BaseTenantModel extends Model
{
    protected $returnType = 'array';

    /**
     * Scope query to the active tenant (or explicit tenant ID).
     * SEC-2: sin tenant explícito ni en contexto lanza excepción en vez de devolver filas de todos los tenants.
     */
    public function forTenant(?int $tenantId = null): static
    {
        return $this->where($this->table . '.tenant_id', $tenantId ?? TenantContext::requireId());
    }
}

