<?php

namespace App\Libraries;

use App\Models\ProductModel;

/**
 * Importa productos desde CSV al catálogo del tenant (CU-J1): upsert por SKU, filas sin nombre se omiten.
 */
class CatalogCsv
{
    private const HEADER_MAP = [
        'sku' => 'sku', 'codigo' => 'sku', 'código' => 'sku', 'code' => 'sku',
        'nombre' => 'nombre', 'name' => 'nombre', 'producto' => 'nombre', 'servicio' => 'nombre',
        'descripcion' => 'descripcion', 'descripción' => 'descripcion', 'description' => 'descripcion',
        'precio' => 'precio', 'price' => 'precio',
        'moneda' => 'moneda', 'currency' => 'moneda',
        'stock' => 'stock', 'disponibilidad' => 'stock',
        'payment_url' => 'payment_url', 'link' => 'payment_url', 'url' => 'payment_url', 'link_pago' => 'payment_url',
    ];

    /**
     * @return array{inserted: int, updated: int, skipped: int}
     */
    public function import(string $filePath, int $tenantId): array
    {
        $result = ['inserted' => 0, 'updated' => 0, 'skipped' => 0];
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new \RuntimeException('No se pudo abrir el archivo CSV.');
        }

        try {
            $first     = preg_replace('/^\xEF\xBB\xBF/', '', (string) fgets($handle)) ?? '';
            $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            $columns   = array_map(
                static fn ($h) => self::HEADER_MAP[mb_strtolower(trim((string) $h))] ?? null,
                str_getcsv($first, $delimiter, '"', '')
            );
            if (! in_array('nombre', $columns, true)) {
                return $result;
            }

            $model = new ProductModel();
            while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $data = $this->rowToProduct($row, $columns);
                if ($data === null) {
                    $result['skipped']++;
                    continue;
                }

                $existing = $data['sku'] !== null
                    ? (new ProductModel())->forTenant($tenantId)->where('sku', $data['sku'])->first()
                    : null;

                if ($existing) {
                    $model->update($existing['id'], $data);
                    $result['updated']++;
                } else {
                    $model->insert(['tenant_id' => $tenantId, 'activo' => 1] + $data);
                    $result['inserted']++;
                }
            }
        } finally {
            fclose($handle);
        }

        return $result;
    }

    /**
     * @param list<string|null> $row
     * @param list<string|null> $columns
     *
     * @return array<string, mixed>|null
     */
    private function rowToProduct(array $row, array $columns): ?array
    {
        $v = [];
        foreach ($columns as $i => $field) {
            if ($field !== null) {
                $v[$field] = (string) ($row[$i] ?? '');
            }
        }

        return self::normalize($v);
    }

    /**
     * Sanea un producto (fila CSV o borrador extraído de la web); null si no es utilizable.
     *
     * @param array<string, mixed> $v
     *
     * @return array<string, mixed>|null
     */
    public static function normalize(array $v): ?array
    {
        $v      = array_map(static fn ($x) => is_scalar($x) ? trim((string) $x) : '', $v);
        $nombre = mb_substr($v['nombre'] ?? '', 0, 180);
        $precio = self::parsePrice($v['precio'] ?? '');
        if ($nombre === '' || $precio === null) {
            return null;
        }

        $moneda = strtoupper($v['moneda'] ?? '');
        $url    = $v['payment_url'] ?? '';
        $stock  = $v['stock'] ?? '';

        return [
            'sku'         => ($v['sku'] ?? '') !== '' ? mb_substr($v['sku'], 0, 60) : null,
            'nombre'      => $nombre,
            'descripcion' => ($v['descripcion'] ?? '') !== '' ? $v['descripcion'] : null,
            'precio'      => $precio,
            'moneda'      => preg_match('/^[A-Z]{3}$/', $moneda) ? $moneda : 'USD',
            'stock'       => preg_match('/^-?\d+$/', $stock) ? (int) $stock : null,
            'payment_url' => preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL) ? mb_substr($url, 0, 500) : null,
        ];
    }

    /**
     * "1.500,50" / "1,500.50" / "$ 99" → float ≥ 0; vacío → 0; texto o negativo → null.
     * Con ambos separadores, el último es el decimal. Con uno solo: miles si se repite o le siguen
     * exactamente 3 dígitos ("1.500", "2,990", "1.000.000"), si no es decimal ("12,5").
     */
    public static function parsePrice(string $raw): ?float
    {
        if (trim($raw) === '') {
            return 0.0;
        }
        $num = preg_replace('/[^\d,.]/', '', $raw) ?? '';
        if (! preg_match('/\d/', $num) || str_contains($raw, '-')) {
            return null;
        }

        $seps = preg_replace('/\d/', '', $num) ?? '';
        if ($seps !== '' && count(array_unique(str_split($seps))) === 1
            && (strlen($seps) > 1 || preg_match('/[.,]\d{3}$/', $num))) {
            return round((float) str_replace($seps[0], '', $num), 2);
        }

        $dec = max(strrpos($num, ','), strrpos($num, '.'));
        if ($dec !== false) {
            $num = str_replace([',', '.'], '', substr($num, 0, $dec)) . '.' . substr($num, $dec + 1);
        }

        return is_numeric($num) ? round((float) $num, 2) : null;
    }
}
