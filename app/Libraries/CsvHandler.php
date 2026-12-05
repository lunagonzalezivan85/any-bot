<?php

namespace App\Libraries;

use App\Models\ActivityModel;
use App\Models\PlanModel;
use App\Models\ProspectModel;
use App\Models\TenantModel;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Handles CSV validation, import (with phone dedupe & plan limits) and export for prospects.
 */
class CsvHandler
{
    public const MAX_BYTES = 5242880; // 5 MB

    public const STAGES = [
        'Nuevo', 'Contactado', 'Interesado', 'Negociacion', 'Ganado', 'Perdido',
    ];

    private const ALLOWED_MIMES = [
        'text/csv',
        'text/plain',
        'application/csv',
        'application/vnd.ms-excel',
        'text/comma-separated-values',
    ];

    private const HEADER_MAP = [
        'nombre'    => 'nombre',
        'name'      => 'nombre',
        'telefono'  => 'telefono',
        'teléfono'  => 'telefono',
        'phone'     => 'telefono',
        'tel'       => 'telefono',
        'email'     => 'email',
        'correo'    => 'email',
        'web'       => 'web',
        'sitio_web' => 'web',
        'website'   => 'web',
        'direccion' => 'direccion',
        'dirección' => 'direccion',
        'address'   => 'direccion',
        'rubro'     => 'rubro',
        'categoria' => 'rubro',
        'zona'      => 'zona',
        'ciudad'    => 'zona',
        'fuente'    => 'fuente',
        'source'    => 'fuente',
        'etapa'     => 'etapa',
        'stage'     => 'etapa',
        'notas'     => 'notas',
        'notes'     => 'notas',
    ];

    /**
     * Normalize a phone number to an E.164-like canonical string for dedupe.
     */
    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $clean = trim($phone);
        if ($clean === '') {
            return null;
        }

        $clean = preg_replace('/[\s\-\(\)\.]+/', '', $clean) ?? '';
        if (str_starts_with($clean, '00')) {
            $clean = '+' . substr($clean, 2);
        }

        $hasPlus = str_starts_with($clean, '+');
        $digits  = preg_replace('/\D+/', '', $clean) ?? '';
        if ($digits === '') {
            return null;
        }

        return ($hasPlus || strlen($digits) >= 7) ? '+' . $digits : $digits;
    }

    /**
     * Validate an uploaded CSV file (validity, size <= 5MB, extension and mime type).
     */
    public function validateUpload(?UploadedFile $file): ?string
    {
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return 'Archivo CSV inválido o dañado.';
        }

        if ($file->getSize() > self::MAX_BYTES) {
            return 'El archivo supera el tamaño máximo permitido de 5 MB.';
        }

        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, ['csv', 'txt'], true)) {
            return 'Extensión no permitida. Sube un archivo .csv.';
        }

        $mime = strtolower((string) $file->getMimeType());
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            return 'Tipo MIME no permitido para CSV.';
        }

        return null;
    }

    /**
     * Import prospects from a CSV file into a specific tenant.
     *
     * @return array{imported: int, duplicates: int, skipped: int, limit_reached: bool}
     */
    public function importFromFile(string $filePath, int $tenantId, ?int $userId = null): array
    {
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new \RuntimeException('No se pudo abrir el archivo CSV.');
        }

        $result = [
            'imported'      => 0,
            'duplicates'    => 0,
            'skipped'       => 0,
            'limit_reached' => false,
        ];

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                return $result;
            }
            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine) ?? $firstLine;
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            rewind($handle);

            $rawHeader = fgetcsv($handle, 0, $delimiter);
            if (! is_array($rawHeader)) {
                return $result;
            }

            $columnMap = $this->mapHeaders($rawHeader);
            if (! in_array('nombre', $columnMap, true) && ! in_array('telefono', $columnMap, true)) {
                return $result;
            }

            $prospectModel = new ProspectModel();
            $activityModel = new ActivityModel();
            $maxProspectos = $this->resolveMaxProspectos($tenantId);
            $currentCount  = (new ProspectModel())->forTenant($tenantId)->countAllResults();

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $data = $this->extractRow($row, $columnMap);
                if ($data['nombre'] === '' && $data['telefono'] === null) {
                    $result['skipped']++;
                    continue;
                }

                if ($data['nombre'] === '') {
                    $data['nombre'] = (string) $data['telefono'];
                }

                if ($data['telefono'] !== null) {
                    $exists = (new ProspectModel())
                        ->forTenant($tenantId)
                        ->where('telefono', $data['telefono'])
                        ->first();
                    if ($exists) {
                        $result['duplicates']++;
                        continue;
                    }
                }

                if ($maxProspectos !== null && $currentCount >= $maxProspectos) {
                    $result['limit_reached'] = true;
                    break;
                }

                $prospectId = $prospectModel->insert([
                    'tenant_id' => $tenantId,
                    'nombre'    => mb_substr($data['nombre'], 0, 180),
                    'telefono'  => $data['telefono'] !== null ? mb_substr($data['telefono'], 0, 30) : null,
                    'email'     => $data['email'] !== '' ? mb_substr($data['email'], 0, 150) : null,
                    'web'       => $data['web'] !== '' ? mb_substr($data['web'], 0, 255) : null,
                    'direccion' => $data['direccion'] !== '' ? mb_substr($data['direccion'], 0, 255) : null,
                    'rubro'     => $data['rubro'] !== '' ? mb_substr($data['rubro'], 0, 120) : null,
                    'zona'      => $data['zona'] !== '' ? mb_substr($data['zona'], 0, 150) : null,
                    'fuente'    => $data['fuente'] !== '' ? mb_substr($data['fuente'], 0, 60) : 'CSV',
                    'etapa'     => in_array($data['etapa'], self::STAGES, true) ? $data['etapa'] : 'Nuevo',
                    'notas'     => $data['notas'] !== '' ? $data['notas'] : null,
                ]);

                if ($prospectId) {
                    $activityModel->insert([
                        'tenant_id'   => $tenantId,
                        'prospect_id' => $prospectId,
                        'user_id'     => $userId,
                        'tipo'        => 'creado',
                        'detalle'     => 'Importado desde CSV',
                    ]);
                    $result['imported']++;
                    $currentCount++;
                }
            }
        } finally {
            fclose($handle);
        }

        return $result;
    }

    /**
     * Export tenant prospects to CSV string (filtered optionally by etapa and search query).
     */
    public function exportToCsv(int $tenantId, array $filters = []): string
    {
        $model = (new ProspectModel())->forTenant($tenantId);

        if (! empty($filters['etapa']) && in_array($filters['etapa'], self::STAGES, true)) {
            $model->where('etapa', $filters['etapa']);
        }

        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $model->groupStart()
                ->like('nombre', $q)
                ->orLike('telefono', $q)
                ->groupEnd();
        }

        $rows = $model->orderBy('id', 'DESC')->findAll();

        $temp = fopen('php://temp', 'w+b');
        fwrite($temp, "\xEF\xBB\xBF");
        fputcsv($temp, [
            'ID', 'Nombre', 'Telefono', 'Email', 'Web', 'Direccion',
            'Rubro', 'Zona', 'Fuente', 'Etapa', 'Notas', 'Creado',
        ]);

        foreach ($rows as $r) {
            fputcsv($temp, array_map(self::csvSafe(...), [
                $r['id'],
                $r['nombre'],
                $r['telefono'] ?? '',
                $r['email'] ?? '',
                $r['web'] ?? '',
                $r['direccion'] ?? '',
                $r['rubro'] ?? '',
                $r['zona'] ?? '',
                $r['fuente'] ?? '',
                $r['etapa'],
                $r['notas'] ?? '',
                $r['created_at'] ?? '',
            ]));
        }

        rewind($temp);
        $csv = stream_get_contents($temp) ?: '';
        fclose($temp);

        return $csv;
    }

    /**
     * SEC-2: neutraliza fórmulas (CSV injection). Los nombres vienen del scraping; "=HYPERLINK(...)" se ejecutaría
     * al abrir el export en Excel. Un teléfono "+54 9 11…" o un número negativo se dejan intactos.
     */
    public static function csvSafe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=@\t\r]|^[+-](?![\d\s().-]*$)/', $value) ? "'" . $value : $value;
    }

    private function mapHeaders(array $rawHeader): array
    {
        $map = [];
        foreach ($rawHeader as $idx => $col) {
            $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col) ?? '';
            $key   = mb_strtolower(trim($clean));
            $map[$idx] = self::HEADER_MAP[$key] ?? null;
        }

        return $map;
    }

    private function extractRow(array $row, array $columnMap): array
    {
        $data = [
            'nombre'    => '',
            'telefono'  => null,
            'email'     => '',
            'web'       => '',
            'direccion' => '',
            'rubro'     => '',
            'zona'      => '',
            'fuente'    => '',
            'etapa'     => 'Nuevo',
            'notas'     => '',
        ];

        foreach ($columnMap as $idx => $field) {
            if ($field === null || ! isset($row[$idx])) {
                continue;
            }
            $val = trim((string) $row[$idx]);
            if ($field === 'telefono') {
                $data['telefono'] = self::normalizePhone($val);
            } else {
                $data[$field] = $val;
            }
        }

        return $data;
    }

    private function resolveMaxProspectos(int $tenantId): ?int
    {
        $tenant = (new TenantModel())->find($tenantId);
        if (! $tenant) {
            return null;
        }

        $plan = (new PlanModel())->find($tenant['plan_id']);

        return $plan ? (int) $plan['max_prospectos'] : null;
    }
}
