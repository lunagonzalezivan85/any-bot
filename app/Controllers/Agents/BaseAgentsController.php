<?php

namespace App\Controllers\Agents;

use App\Controllers\Config\BaseConfigController;

/**
 * Base del módulo Agentes IA / Catálogo / Conocimiento: respuestas y búsqueda por tenant de BaseConfigController + helper ui.
 */
abstract class BaseAgentsController extends BaseConfigController
{
    protected $helpers = ['ui'];
}
