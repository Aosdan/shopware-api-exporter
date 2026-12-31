<?php

declare(strict_types=1);

namespace ShopwareExporter;

/**
 * Minimal Shopware 6 Admin API client.
 *
 * Authenticates with the OAuth2 client_credentials grant (integration access
 * keys from the Shopware admin) and reads products through the search
 * endpoint. No external dependencies: plain cURL + JSON.
 */
final class ShopwareClient
{
    private ?string $accessToken = null;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly int $timeoutSeconds = 30,
    ) {
    }

    /**
     * Fetch products, following pagination until $limit rows are collected
     * (or all products when $limit is null).
     *
     * @return list<array<string, mixed>> raw product entities
     */
    public function fetchProducts(?int $limit = null, int $pageSize = 100): array
    {
        $products = [];
        $page = 1;

        do {
            $remaining = $limit === null ? $pageSize : $limit - count($products);
            if ($remaining <= 0) {
                break;
            }

            $response = $this->request('POST', '/api/search/product', [
                'page' => $page,
                'limit' => min($pageSize, $remaining),
                'includes' => [
                    'product' => ['id', 'productNumber', 'name', 'stock', 'active', 'price', 'ean', 'manufacturer'],
                    'product_manufacturer' => ['name'],
                ],
                'associations' => ['manufacturer' => []],
                'sort' => [['field' => 'productNumber', 'order' => 'ASC']],
            ]);

            $batch = $response['data'] ?? [];
            if (!is_array($batch) || $batch === []) {
                break;
            }

            $products = [...$products, ...$batch];
            $page++;
        } while (count($batch) === min($pageSize, $remaining));

        return $limit === null ? $products : array_slice($products, 0, $limit);
    }

    private function authenticate(): string
    {
        if ($this->accessToken !== null) {
            return $this->accessToken;
        }

        $response = $this->rawRequest('POST', '/api/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ], authenticated: false);

        $token = $response['access_token'] ?? null;
        if (!is_string($token) || $token === '') {
            throw new ShopwareApiException('OAuth token response did not contain an access_token.');
        }

        return $this->accessToken = $token;
    }

    /** @param array<string, mixed> $payload @return array<string, mixed> */
    private function request(string $method, string $path, array $payload): array
    {
        try {
            return $this->rawRequest($method, $path, $payload, authenticated: true);
        } catch (ShopwareApiException $e) {
            // Token expired mid-run: re-authenticate once and retry.
            if ($e->statusCode !== 401) {
                throw $e;
            }
            $this->accessToken = null;
            return $this->rawRequest($method, $path, $payload, authenticated: true);
        }
    }

    /** @param array<string, mixed> $payload @return array<string, mixed> */
    private function rawRequest(string $method, string $path, array $payload, bool $authenticated): array
    {
        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        if ($authenticated) {
            $headers[] = 'Authorization: Bearer ' . $this->authenticate();
        }

        $ch = curl_init(rtrim($this->baseUrl, '/') . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
        ]);

        $body = curl_exec($ch);
        if ($body === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new ShopwareApiException('cURL error: ' . $error);
        }

        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        $decoded = json_decode((string) $body, true);
        if ($status < 200 || $status >= 300) {
            $detail = is_array($decoded)
                ? ($decoded['errors'][0]['detail'] ?? $decoded['error_description'] ?? 'unknown error')
                : 'non-JSON response';
            throw new ShopwareApiException("Shopware API {$method} {$path} failed ({$status}): {$detail}", $status);
        }

        if (!is_array($decoded)) {
            throw new ShopwareApiException("Shopware API {$method} {$path} returned invalid JSON.");
        }

        return $decoded;
    }
}
