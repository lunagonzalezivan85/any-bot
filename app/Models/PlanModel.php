<?php

namespace App\Models;

use CodeIgniter\Model;

class PlanModel extends Model
{
    protected $table         = 'plans';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'nombre', 'max_busquedas_mes', 'max_prospectos',
        'max_agentes', 'max_conv_wa_dia', 'max_ai_agents',
        'max_ai_respuestas_mes', 'activo',
    ];
}

