<?php

namespace App\Controllers;

class DemoController extends BaseController
{
    public function index()
    {
        helper('ui');

        return view('demo/index', [
            'title'     => 'Demo UI — ARM',
            'pageTitle' => 'Vista Demo (Wave 0)',
            'stats'     => [
                ['label' => 'Hallazgos hoy', 'value' => 42],
                ['label' => 'Prospectos activos', 'value' => 18],
                ['label' => 'Chats WA abiertos', 'value' => 7],
            ],
            'samples' => [
                ['nombre' => 'Clínica Dental Sur', 'fuente' => 'Google Maps', 'etapa' => 'Nuevo', 'fecha' => gmdate('Y-m-d H:i:s')],
                ['nombre' => 'Odontología Integral', 'fuente' => 'Directorio', 'etapa' => 'Interesado', 'fecha' => gmdate('Y-m-d H:i:s')],
                ['nombre' => 'Centro Médico Norte', 'fuente' => 'Google Maps', 'etapa' => 'Ganado', 'fecha' => gmdate('Y-m-d H:i:s')],
            ],
        ]);
    }
}

