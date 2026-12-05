<?php

namespace App\Models;

class KnowledgeChunkModel extends BaseTenantModel
{
    protected $table         = 'knowledge_chunks';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = ['tenant_id', 'doc_id', 'chunk_index', 'texto', 'embedding_json'];
}
