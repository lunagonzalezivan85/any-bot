<?php

namespace App\Controllers;

use App\Controllers\Config\BaseConfigController;
use App\Libraries\QuoteService;
use App\Libraries\TenantContext;
use App\Libraries\WaClient;
use App\Models\ProductModel;
use App\Models\ProspectModel;
use App\Models\QuoteModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;

/**
 * Cotizaciones y pedidos (CU-L1): creadas por la IA (TSK-43) o a mano desde el catálogo.
 */
class Quotes extends BaseConfigController
{
    protected $helpers = ['ui'];

    private static ?WaClient $waClientOverride = null;

    /**
     * Reemplaza el cliente de WhatsApp (tests).
     */
    public static function setWaClient(?WaClient $client): void
    {
        self::$waClientOverride = $client;
    }

    public function index(): string
    {
        $tenantId = TenantContext::requireId();
        $estado   = (string) $this->request->getGet('estado');

        $model = (new QuoteModel())->forTenant($tenantId)
            ->select('quotes.*, p.nombre AS prospect_nombre')
            ->join('prospects p', 'p.id = quotes.prospect_id AND p.tenant_id = quotes.tenant_id');
        if (in_array($estado, QuoteService::STATES, true)) {
            $model->where('quotes.estado', $estado);
        }

        $service = new QuoteService();
        $quotes  = array_map(
            static fn (array $q): array => $q + ['moneda' => $service->currency($tenantId, $q), 'n_items' => count($service->items($q))],
            $model->orderBy('quotes.id', 'DESC')->findAll(200)
        );

        return view('quotes/index', [
            'title'  => 'Cotizaciones — ARM',
            'quotes' => $quotes,
            'estado' => $estado,
            'states' => QuoteService::STATES,
        ]);
    }

    public function create(): string
    {
        $tenantId = TenantContext::requireId();

        return view('quotes/form', [
            'title'      => 'Nueva cotización — ARM',
            'prospects'  => (new ProspectModel())->forTenant($tenantId)->select('id, nombre')->orderBy('id', 'DESC')->findAll(500),
            'products'   => (new ProductModel())->forTenant($tenantId)->where('activo', 1)->orderBy('nombre')->findAll(),
            'prospectId' => (int) $this->request->getGet('prospect'),
        ]);
    }

    public function store(): ResponseInterface
    {
        $tenantId = TenantContext::requireId();
        if (! $this->validate([
            'prospect_id'   => 'required|is_natural_no_zero',
            'descuento_pct' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
            'payment_url'   => 'permit_empty|valid_url_strict[https,http]|max_length[500]',
        ])) {
            return $this->respondError('quotes/new', $this->firstValidationError());
        }

        $prospectId = (int) $this->request->getPost('prospect_id');
        if (! (new ProspectModel())->forTenant($tenantId)->find($prospectId)) {
            return $this->respondError('quotes/new', 'Prospecto no encontrado.', 404);
        }

        try {
            $id = (new QuoteService())->create(
                $tenantId,
                $prospectId,
                (array) ($this->request->getPost('qty') ?? []),
                (float) ($this->request->getPost('descuento_pct') ?: 0),
                trim((string) $this->request->getPost('payment_url')) ?: null
            );
        } catch (InvalidArgumentException $e) {
            return $this->respondError('quotes/new?prospect=' . $prospectId, $e->getMessage());
        }

        return $this->respondSuccess('quotes/' . $id, 'Cotización creada en borrador.', ['id' => $id]);
    }

    public function show(int $id): string
    {
        $tenantId = TenantContext::requireId();
        $quote    = $this->findQuote($id);
        $service  = new QuoteService();

        return view('quotes/show', [
            'title'    => 'Cotización #' . $id . ' — ARM',
            'quote'    => $quote,
            'prospect' => (new ProspectModel())->forTenant($tenantId)->find((int) $quote['prospect_id']),
            'items'    => $service->items($quote),
            'currency' => $service->currency($tenantId, $quote),
            'next'     => array_slice(QuoteService::STATES, array_search($quote['estado'], QuoteService::STATES, true) + 1),
        ]);
    }

    public function advance(int $id): ResponseInterface
    {
        $quote = $this->findQuote($id);
        try {
            (new QuoteService())->advance(TenantContext::requireId(), $quote, (string) $this->request->getPost('estado'), TenantContext::userId());
        } catch (InvalidArgumentException $e) {
            return $this->respondError('quotes/' . $id, $e->getMessage());
        }

        return $this->respondSuccess('quotes/' . $id, 'Estado de la cotización actualizado.');
    }

    public function send(int $id): ResponseInterface
    {
        $quote = $this->findQuote($id);

        try {
            $error = (new QuoteService())->send(TenantContext::requireId(), $quote, TenantContext::userId(), self::$waClientOverride ?? new WaClient());
        } catch (InvalidArgumentException $e) {
            return $this->respondError('quotes/' . $id, $e->getMessage());
        }

        return $error === null
            ? $this->respondSuccess('quotes/' . $id, 'Cotización enviada por WhatsApp.')
            : $this->respondError('quotes/' . $id, $error, 502);
    }

    /**
     * @return array<string, mixed>
     */
    private function findQuote(int $id): array
    {
        return $this->findOwnedRecord(new QuoteModel(), $id)
            ?? throw PageNotFoundException::forPageNotFound('Cotización no encontrada.');
    }
}
