<?php

namespace App\Libraries;

use Throwable;

/**
 * HTTP client for the internal agents engine (services/agents, contrato API_AGENTES §2–§3).
 */
class AgentsClient
{
    private string $baseUrl;
    private string $token;

    public function __construct(?string $baseUrl = null, ?string $token = null)
    {
        $this->baseUrl = rtrim($baseUrl ?? (string) env('ARM_AGENTS_URL', 'http://127.0.0.1:3103'), '/');
        $this->token   = $token ?? (string) env('ARM_INTERNAL_TOKEN', '');
    }

    /**
     * @return array{ok: bool, data: mixed, error: ?string}
     */
    public function sandbox(int $tenantId, int $agentId, string $prompt): array
    {
        return $this->request('/sandbox', [
            'tenant_id'   => $tenantId,
            'ai_agent_id' => $agentId,
            'prompt_test' => $prompt,
        ], 25);
    }

    /**
     * @return array{ok: bool, data: mixed, error: ?string}
     */
    public function ingestDoc(int $tenantId, int $docId): array
    {
        return $this->request('/knowledge/ingest-doc', ['tenant_id' => $tenantId, 'doc_id' => $docId], 10);
    }

    /**
     * @return array{ok: bool, data: mixed, error: ?string}
     */
    public function extractUrl(int $tenantId, string $url): array
    {
        return $this->request('/knowledge/extract-url', ['tenant_id' => $tenantId, 'url' => $url], 90);
    }

    /**
     * POST interno; nunca lanza: si el motor está caído devuelve ok=false con un mensaje legible.
     *
     * @param array<string, mixed> $payload
     *
     * @return array{ok: bool, data: mixed, error: ?string}
     */
    protected function request(string $path, array $payload, int $timeout): array
    {
        @set_time_limit($timeout + 10);
        try {
            $response = \Config\Services::curlrequest([
                'timeout'         => $timeout,
                'connect_timeout' => 2,
                'http_errors'     => false,
            ], null, null, false)->request('POST', $this->baseUrl . $path, [
                'headers' => ['X-Internal-Token' => $this->token, 'Accept' => 'application/json'],
                'json'    => $payload,
            ]);
            $status  = $response->getStatusCode();
            $decoded = json_decode((string) $response->getBody(), true);

            if ($status >= 200 && $status < 300 && ($decoded['ok'] ?? false) === true) {
                return ['ok' => true, 'data' => $decoded['data'] ?? null, 'error' => null];
            }

            return [
                'ok'    => false,
                'data'  => null,
                'error' => is_array($decoded) && ! empty($decoded['error'])
                    ? (string) $decoded['error']
                    : 'El motor de agentes respondió con HTTP ' . $status . '.',
            ];
        } catch (Throwable) {
            return ['ok' => false, 'data' => null, 'error' => 'El motor de agentes IA no está disponible. Inténtalo más tarde.'];
        }
    }
}
