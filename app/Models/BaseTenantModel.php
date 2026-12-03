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
     */
    public function forTenant(?int $tenantId = null): static
    {
        $id = $tenantId ?? TenantContext::id();
        if ($id !== null) {
            $this->where($this->table . '.tenant_id', $id);
        }

        return $this;
    }
}

