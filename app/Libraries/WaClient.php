<?php

namespace App\Libraries;

use Throwable;

/**
 * HTTP client for the internal Node.js WhatsApp (Baileys) microservice.
 */
class WaClient
{
    private string $baseUrl;
    private string $token;

    public function __construct(?string $baseUrl = null, ?string $token = null)
    {
        $this->baseUrl = rtrim($baseUrl ?? (string) env('ARM_WHATSAPP_URL', 'http://127.0.0.1:3102'), '/');
        $this->token   = $token ?? (string) env('ARM_INTERNAL_TOKEN', '');
    }

    /**
     * Query WhatsApp session state and QR data-URL for a tenant.
     *
     * @return array{ok: bool, data: mixed, error: ?string, offline: bool}
     */
    public function getSession(int $tenantId): array
    {
        return $this->request('GET', '/session/' . $tenantId);
    }

    /**
     * Disconnect/logout the tenant's WhatsApp session.
     *
     * @return array{ok: bool, data: mixed, error: ?string, offline: bool}
     */
    public function logoutSession(int $tenantId): array
    {
        return $this->request('POST', '/session/' . $tenantId . '/logout');
    }

    /**
     * Send a 1-to-1 WhatsApp message to a prospect.
     *
     * @param array<string, mixed> $payload
     *
     * @return array{ok: bool, data: mixed, error: ?string, offline: bool}
     */
    public function sendMessage(array $payload): array
    {
        return $this->request('POST', '/send', $payload);
    }

    /**
     * Get unread WhatsApp conversation count for a tenant.
     *
     * @return array{ok: bool, data: mixed, error: ?string, offline: bool}
     */
    public function getUnread(int $tenantId): array
    {
        return $this->request('GET', '/chats/' . $tenantId . '/unread');
    }

    /**
     * Execute an internal HTTP request with short timeouts so offline Node never crashes PHP.
     *
     * @param array<string, mixed>|null $payload
     *
     * @return array{ok: bool, data: mixed, error: ?string, offline: bool}
     */
    protected function request(string $method, string $path, ?array $payload = null): array
    {
        try {
            $client  = \Config\Services::curlrequest([
                'timeout'         => 5,
                'connect_timeout' => 2,
                'http_errors'     => false,
            ]);
            $options = [
                'headers' => [
                    'X-Internal-Token' => $this->token,
                    'Accept'           => 'application/json',
                ],
            ];
            if ($payload !== null) {
                $options['json'] = $payload;
            }

            $response = $client->request($method, $this->baseUrl . $path, $options);
            $status   = $response->getStatusCode();
            $decoded  = json_decode((string) $response->getBody(), true);

            if ($status >= 200 && $status < 300 && is_array($decoded)) {
                if (array_key_exists('ok', $decoded)) {
                    if ($decoded['ok'] === true) {
                        return [
                            'ok'      => true,
                            'data'    => $decoded['data'] ?? $decoded,
                            'error'   => null,
                            'offline' => false,
                        ];
                    }

                    return [
                        'ok'      => false,
                        'data'    => $decoded['data'] ?? null,
                        'error'   => (string) ($decoded['error'] ?? 'Error desconocido del servicio WhatsApp.'),
                        'offline' => false,
                    ];
                }

                return [
                    'ok'      => true,
                    'data'    => $decoded,
                    'error'   => null,
                    'offline' => false,
                ];
            }

            $errorMsg = is_array($decoded) && ! empty($decoded['error'])
                ? (string) $decoded['error']
                : 'El servicio de WhatsApp respondió con HTTP ' . $status . '.';

            return [
                'ok'      => false,
                'data'    => null,
                'error'   => $errorMsg,
                'offline' => false,
            ];
        } catch (Throwable $e) {
            return [
                'ok'      => false,
                'data'    => null,
                'error'   => 'Servicio de WhatsApp no disponible: ' . $e->getMessage(),
                'offline' => true,
            ];
        }
    }
}
