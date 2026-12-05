<?php

namespace App\Libraries;

use App\Models\ActivityModel;
use App\Models\ProductModel;
use App\Models\ProspectModel;
use App\Models\QuoteModel;
use App\Models\WaMessageModel;
use InvalidArgumentException;

/**
 * Cotizaciones (CU-L1): armado desde el catálogo, estados y envío por WhatsApp.
 * Precios y totales SIEMPRE salen de `products` (R-L), nunca del formulario.
 */
class QuoteService
{
    public const STATES = ['borrador', 'enviada', 'aceptada', 'pagada'];
    public const WON    = ['aceptada', 'pagada'];
    public const COLORS = ['borrador' => 'secondary', 'enviada' => 'info', 'aceptada' => 'primary', 'pagada' => 'success'];

    /**
     * Crea una cotización manual en borrador.
     *
     * @param array<int|string, mixed> $qtyByProduct product_id => cantidad (0 = no incluir)
     *
     * @throws InvalidArgumentException con mensaje para el usuario
     */
    public function create(int $tenantId, int $prospectId, array $qtyByProduct, float $discountPct, ?string $paymentUrl): int
    {
        if ($discountPct < 0 || $discountPct > 100) {
            throw new InvalidArgumentException('El descuento debe estar entre 0 y 100 %.');
        }

        $qty = [];
        foreach ($qtyByProduct as $productId => $value) {
            $n = filter_var($value, FILTER_VALIDATE_INT);
            if ($n === false || $n < 0 || $n > 1000) {
                throw new InvalidArgumentException('Las cantidades deben ser enteros entre 0 y 1000.');
            }
            if ($n > 0) {
                $qty[(int) $productId] = $n;
            }
        }
        if ($qty === []) {
            throw new InvalidArgumentException('Agrega al menos un producto con cantidad mayor a 0.');
        }

        $products = (new ProductModel())->forTenant($tenantId)
            ->where('activo', 1)
            ->whereIn('id', array_keys($qty))
            ->findAll();
        if (count($products) !== count($qty)) {
            throw new InvalidArgumentException('Hay productos que no existen o no están activos en tu catálogo.');
        }
        if (count(array_unique(array_column($products, 'moneda'))) > 1) {
            throw new InvalidArgumentException('Todos los productos de una cotización deben tener la misma moneda.');
        }

        $items = [];
        foreach ($products as $p) {
            $q       = $qty[(int) $p['id']];
            $items[] = [
                'product_id' => (int) $p['id'],
                'sku'        => $p['sku'],
                'nombre'     => $p['nombre'],
                'qty'        => $q,
                'precio'     => round((float) $p['precio'], 2),
                'subtotal'   => round((float) $p['precio'] * $q, 2),
                'moneda'     => $p['moneda'],
            ];
        }
        $subtotal = array_sum(array_column($items, 'subtotal'));
        $payUrl   = $paymentUrl ?: (array_values(array_filter(array_column($products, 'payment_url')))[0] ?? null);

        return (int) (new QuoteModel())->insert([
            'tenant_id'     => $tenantId,
            'prospect_id'   => $prospectId,
            'created_by_ai' => 0,
            'items_json'    => json_encode($items, JSON_UNESCAPED_UNICODE),
            'descuento_pct' => $discountPct,
            'total'         => round($subtotal * (1 - $discountPct / 100), 2),
            'estado'        => 'borrador',
            'payment_url'   => $payUrl,
        ]);
    }

    /**
     * Avanza el estado (solo hacia adelante). Aceptada/pagada → prospecto `Ganado` (CU-L1).
     *
     * @param array<string, mixed> $quote
     *
     * @throws InvalidArgumentException
     */
    public function advance(int $tenantId, array $quote, string $estado, ?int $userId): void
    {
        $from = array_search($quote['estado'], self::STATES, true);
        $to   = array_search($estado, self::STATES, true);
        if ($to === false || $from === false || $to <= $from) {
            throw new InvalidArgumentException('Cambio de estado no permitido.');
        }

        (new QuoteModel())->forTenant($tenantId)->update((int) $quote['id'], ['estado' => $estado]);

        if (in_array($estado, self::WON, true)) {
            $prospect = (new ProspectModel())->forTenant($tenantId)->find((int) $quote['prospect_id']);
            if ($prospect && $prospect['etapa'] !== 'Ganado') {
                (new ProspectModel())->forTenant($tenantId)->update((int) $prospect['id'], ['etapa' => 'Ganado']);
                $this->activity($tenantId, (int) $prospect['id'], $userId, 'etapa',
                    "Etapa cambiada de {$prospect['etapa']} a Ganado (cotización #{$quote['id']} {$estado})");
            }
        }
    }

    /**
     * Envía el resumen por WhatsApp, lo registra en el chat y marca la cotización como enviada.
     *
     * @param array<string, mixed> $quote
     *
     * @return string|null mensaje de error del servicio de WhatsApp, o null si salió
     *
     * @throws InvalidArgumentException si el prospecto no tiene un WhatsApp válido (error del usuario → 422)
     */
    public function send(int $tenantId, array $quote, ?int $userId, WaClient $wa): ?string
    {
        $prospect = (new ProspectModel())->forTenant($tenantId)->find((int) $quote['prospect_id']);
        if (! $prospect || (int) ($prospect['wa_valid'] ?? 0) !== 1 || trim((string) $prospect['telefono']) === '') {
            throw new InvalidArgumentException('El prospecto no tiene un WhatsApp válido.');
        }

        $body   = $this->summary($tenantId, $quote);
        $result = $wa->sendMessage([
            'tenant_id'   => $tenantId,
            'to'          => $prospect['telefono'],
            'tipo'        => 'text',
            'body'        => $body,
            'prospect_id' => (int) $prospect['id'],
        ]);
        if (! ($result['ok'] ?? false)) {
            return ($result['offline'] ?? false)
                ? 'El servicio de WhatsApp no está disponible en este momento.'
                : 'WhatsApp rechazó el envío (' . ($result['error'] ?? 'error') . ').';
        }

        (new WaMessageModel())->insert([
            'tenant_id'   => $tenantId,
            'prospect_id' => (int) $prospect['id'],
            'user_id'     => $userId,
            'direccion'   => 'out',
            'tipo'        => 'text',
            'cuerpo'      => $body,
            'estado'      => 'sent',
            'wa_msg_id'   => is_array($result['data'] ?? null) ? ($result['data']['wa_msg_id'] ?? null) : null,
        ]);
        $this->activity($tenantId, (int) $prospect['id'], $userId, 'wa_sent', 'Cotización #' . $quote['id'] . ' enviada por WhatsApp');
        (new AiHandoff())->pauseForHumanReply($tenantId, $prospect, $userId);

        if ($quote['estado'] === 'borrador') {
            (new QuoteModel())->forTenant($tenantId)->update((int) $quote['id'], ['estado' => 'enviada']);
        }

        return null;
    }

    /**
     * @param array<string, mixed> $quote
     *
     * @return list<array<string, mixed>>
     */
    public function items(array $quote): array
    {
        $items = json_decode((string) $quote['items_json'], true);

        return is_array($items) ? array_values($items) : [];
    }

    /**
     * Moneda de la cotización (las de la IA no guardan moneda por ítem: se toma del producto).
     *
     * @param array<string, mixed> $quote
     */
    public function currency(int $tenantId, array $quote): string
    {
        $first = $this->items($quote)[0] ?? [];
        if (! empty($first['moneda'])) {
            return (string) $first['moneda'];
        }
        $product = isset($first['product_id']) ? (new ProductModel())->forTenant($tenantId)->find((int) $first['product_id']) : null;

        return (string) ($product['moneda'] ?? '');
    }

    /**
     * @param array<string, mixed> $quote
     */
    public function summary(int $tenantId, array $quote): string
    {
        $cur   = $this->currency($tenantId, $quote);
        $lines = ['Cotización #' . $quote['id']];
        foreach ($this->items($quote) as $i) {
            $lines[] = sprintf('• %d x %s: %s %s', $i['qty'], $i['nombre'], number_format((float) $i['subtotal'], 2, '.', ''), $cur);
        }
        if ((float) $quote['descuento_pct'] > 0) {
            $lines[] = 'Descuento ' . rtrim(rtrim((string) $quote['descuento_pct'], '0'), '.') . '%';
        }
        $lines[] = 'Total: ' . number_format((float) $quote['total'], 2, '.', '') . ' ' . $cur;
        if (! empty($quote['payment_url'])) {
            $lines[] = 'Pagar: ' . $quote['payment_url'];
        }

        return implode("\n", $lines);
    }

    private function activity(int $tenantId, int $prospectId, ?int $userId, string $tipo, string $detalle): void
    {
        (new ActivityModel())->insert([
            'tenant_id'   => $tenantId,
            'prospect_id' => $prospectId,
            'user_id'     => $userId,
            'tipo'        => $tipo,
            'detalle'     => $detalle,
        ]);
    }
}
