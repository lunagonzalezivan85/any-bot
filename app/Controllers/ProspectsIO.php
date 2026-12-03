<?php

namespace App\Controllers;

use App\Libraries\CsvHandler;
use App\Libraries\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;

class ProspectsIO extends BaseController
{
    public function importForm(): string
    {
        TenantContext::requireId();

        return view('prospects/import', [
            'title' => 'Importar prospectos (CSV) — ARM',
        ]);
    }

    public function import(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $handler  = new CsvHandler();
        $file     = $this->request->getFile('csv_file');

        if ($error = $handler->validateUpload($file)) {
            return redirect()->back()->with('error', $error);
        }

        $targetDir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'csv';
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $newName  = $file->getRandomName();
        $file->move($targetDir, $newName);
        $fullPath = $targetDir . DIRECTORY_SEPARATOR . $newName;

        try {
            $res = $handler->importFromFile($fullPath, $tenantId, TenantContext::userId());
        } finally {
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        $msg = sprintf(
            'Importación completada: %d importados, %d duplicados omitidos.',
            $res['imported'],
            $res['duplicates']
        );

        if ($res['limit_reached']) {
            return redirect()->to('/prospects')
                ->with('error', $msg . ' Se alcanzó el límite de prospectos de tu plan. Actualiza tu plan.');
        }

        return redirect()->to('/prospects')->with('success', $msg);
    }

    public function export(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        $handler  = new CsvHandler();

        $csv = $handler->exportToCsv($tenantId, [
            'etapa' => trim((string) $this->request->getGet('etapa')),
            'q'     => trim((string) $this->request->getGet('q')),
        ]);

        $filename = 'prospectos_' . date('Ymd_His') . '.csv';

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($csv);
    }
}
