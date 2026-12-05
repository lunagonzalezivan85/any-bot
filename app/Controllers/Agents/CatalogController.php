<?php

namespace App\Controllers\Agents;

use App\Libraries\CatalogCsv;
use App\Libraries\CsvHandler;
use App\Libraries\TenantContext;
use App\Models\ProductModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Catálogo de productos/servicios del tenant (CU-J1).
 */
class CatalogController extends BaseAgentsController
{
    private const RULES = [
        'sku'         => 'permit_empty|max_length[60]|alpha_dash',
        'nombre'      => 'required|min_length[2]|max_length[180]',
        'descripcion' => 'permit_empty|max_length[5000]',
        'precio'      => 'required|decimal|greater_than_equal_to[0]',
        'moneda'      => 'required|regex_match[/^[A-Z]{3}$/]',
        'stock'       => 'permit_empty|integer',
        'payment_url' => 'permit_empty|max_length[500]|valid_url_strict[https,http]',
    ];

    public function index(): string
    {
        $tenantId = TenantContext::requireId();

        return view('agents/catalog', [
            'title'     => 'Catálogo — ARM',
            'activeNav' => 'catalog',
            'products'  => (new ProductModel())->forTenant($tenantId)->orderBy('activo', 'ASC')->orderBy('nombre')->findAll(),
        ]);
    }

    public function create(): ResponseInterface
    {
        if (! $this->validate(self::RULES)) {
            return $this->respondError('catalog', $this->firstValidationError());
        }
        $tenantId = TenantContext::requireId();
        $data     = $this->productData();
        if ($this->skuTaken($tenantId, $data['sku'])) {
            return $this->respondError('catalog', 'Ya existe un producto con ese SKU.');
        }

        $id = (new ProductModel())->insert(['tenant_id' => $tenantId, 'activo' => 1] + $data);

        return $this->respondSuccess('catalog', 'Producto creado.', ['id' => $id]);
    }

    public function update(int $id): ResponseInterface
    {
        $model = new ProductModel();
        if (! $this->findOwnedRecord($model, $id)) {
            return $this->respondError('catalog', 'Producto no encontrado.', 404);
        }
        if (! $this->validate(self::RULES)) {
            return $this->respondError('catalog', $this->firstValidationError());
        }
        $data = $this->productData();
        if ($this->skuTaken(TenantContext::requireId(), $data['sku'], $id)) {
            return $this->respondError('catalog', 'Ya existe un producto con ese SKU.');
        }

        $model->update($id, $data);

        return $this->respondSuccess('catalog', 'Producto actualizado.', ['id' => $id]);
    }

    /**
     * Activa/desactiva; aprobar un borrador extraído de la web = activarlo.
     */
    public function toggle(int $id): ResponseInterface
    {
        $model   = new ProductModel();
        $product = $this->findOwnedRecord($model, $id);
        if (! $product) {
            return $this->respondError('catalog', 'Producto no encontrado.', 404);
        }

        $activo = (int) $product['activo'] === 1 ? 0 : 1;
        $model->update($id, ['activo' => $activo]);

        return $this->respondSuccess('catalog', $activo ? 'Producto activado.' : 'Producto desactivado.', ['id' => $id, 'activo' => $activo]);
    }

    public function delete(int $id): ResponseInterface
    {
        $model = new ProductModel();
        if (! $this->findOwnedRecord($model, $id)) {
            return $this->respondError('catalog', 'Producto no encontrado.', 404);
        }

        $model->delete($id);

        return $this->respondSuccess('catalog', 'Producto eliminado.', ['id' => $id]);
    }

    public function import(): ResponseInterface
    {
        $file = $this->request->getFile('csv_file');
        if ($error = (new CsvHandler())->validateUpload($file)) {
            return $this->respondError('catalog', $error);
        }

        $res = (new CatalogCsv())->import($file->getTempName(), TenantContext::requireId());

        return $this->respondSuccess('catalog', sprintf(
            'Importación completada: %d nuevos, %d actualizados por SKU, %d filas omitidas.',
            $res['inserted'],
            $res['updated'],
            $res['skipped']
        ), $res);
    }

    /**
     * @return array<string, mixed>
     */
    private function productData(): array
    {
        $post  = fn (string $key): string => trim((string) $this->request->getPost($key));
        $stock = $post('stock');

        return [
            'sku'         => $post('sku') ?: null,
            'nombre'      => $post('nombre'),
            'descripcion' => $post('descripcion') ?: null,
            'precio'      => $post('precio'),
            'moneda'      => $post('moneda'),
            'stock'       => $stock === '' ? null : (int) $stock,
            'payment_url' => $post('payment_url') ?: null,
        ];
    }

    private function skuTaken(int $tenantId, ?string $sku, ?int $exceptId = null): bool
    {
        if ($sku === null) {
            return false;
        }
        $query = (new ProductModel())->forTenant($tenantId)->where('sku', $sku);
        if ($exceptId !== null) {
            $query->where('id !=', $exceptId);
        }

        return $query->countAllResults() > 0;
    }
}
