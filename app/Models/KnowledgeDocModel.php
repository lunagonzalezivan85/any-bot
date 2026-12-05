<?php

namespace App\Models;

class KnowledgeDocModel extends BaseTenantModel
{
    protected $table         = 'knowledge_docs';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id', 'titulo', 'tipo', 'contenido', 'archivo_path',
        'fuente_url', 'estado', 'activo',
    ];
}
