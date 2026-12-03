<?php

namespace App\Libraries;

use Throwable;

/**
 * HTTP client for the internal Node.js scraper microservice.
 */
class ScraperClient
{
    private string $baseUrl;
    private string $token;

    public function __construct(?string $baseUrl = null, ?string $token = null)
    {
        $this->baseUrl = rtrim($baseUrl ?? (string) env('ARM_SCRAPER_URL', 'http://127.0.0.1:3101'), '/');
        $this->token   = $token ?? (string) env('ARM_INTERNAL_TOKEN', '');
    }

    /**
     * Dispatch an asynchronous scraping job to the Node service.
     *
     * @param list<string> $fuentes
     *
     * @return array{ok: bool, data: mixed, error: ?string}
     */
    public function dispatch(int $searchId, string $rubro, string $zona, array $fuentes, int $maxResults = 60): array
    {
        return $this->request('POST', '/scrape', [
            'search_id'   => $searchId,
            'rubro'       => $rubro,
            'zona'        => $zona,
            'fuentes'     => array_values($fuentes),
            'max_results' => $maxResults,
        ]);
    }

    /**
     * Query the current scraping job status from the Node service.
     *
     * @return array{ok: bool, data: mixed, error: ?string}
     */
    public function status(int $searchId): array
    {
        return $this->request('GET', '/scrape/' . $searchId . '/status');
    }

    /**
     * Execute an internal HTTP request with short timeouts so offline Node never breaks PHP.
     *
     * @param array<string, mixed>|null $payload
     *
     * @return array{ok: bool, data: mixed, error: ?string}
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

            if ($status >= 200 && $status < 300 && is_array($decoded) && ($decoded['ok'] ?? false) === true) {
                return [
                    'ok'    => true,
                    'data'  => $decoded['data'] ?? null,
                    'error' => null,
                ];
            }

            $errorMsg = is_array($decoded) && ! empty($decoded['error'])
                ? (string) $decoded['error']
                : 'El servicio de scraping respondió con HTTP ' . $status . '.';

            return ['ok' => false, 'data' => null, 'error' => $errorMsg];
        } catch (Throwable $e) {
            return [
                'ok'    => false,
                'data'  => null,
                'error' => 'Servicio de scraping no disponible: ' . $e->getMessage(),
            ];
        }
    }
}
