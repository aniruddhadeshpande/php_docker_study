<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ensureOpenSearchIndex(): array
{
    static $ensured = false;

    if ($ensured) {
        return ['ok' => true, 'message' => 'Index already ensured.'];
    }

    $index = envValue('OPENSEARCH_INDEX', 'products');
    $response = opensearchRequest('PUT', '/' . rawurlencode($index), [
        'mappings' => [
            'properties' => [
                'id' => ['type' => 'long'],
                'name' => ['type' => 'text'],
                'description' => ['type' => 'text'],
                'price' => ['type' => 'float'],
                'created_at' => ['type' => 'date'],
            ],
        ],
    ]);

    if ($response['ok']) {
        $ensured = true;
        return ['ok' => true, 'message' => 'Index created.'];
    }

    $errorType = $response['body']['error']['type'] ?? '';
    if ($response['status'] === 400 && $errorType === 'resource_already_exists_exception') {
        $ensured = true;
        return ['ok' => true, 'message' => 'Index already exists.'];
    }

    return ['ok' => false, 'message' => 'Index ensure failed: ' . $response['message']];
}

function indexProduct(array $product): array
{
    $ensure = ensureOpenSearchIndex();
    if (!$ensure['ok']) {
        return $ensure;
    }

    $index = envValue('OPENSEARCH_INDEX', 'products');
    $id = (int) ($product['id'] ?? 0);

    if ($id < 1) {
        return ['ok' => false, 'message' => 'Invalid product id for indexing.'];
    }

    $payload = [
        'id' => $id,
        'name' => (string) ($product['name'] ?? ''),
        'description' => (string) ($product['description'] ?? ''),
        'price' => (float) ($product['price'] ?? 0),
        'created_at' => (string) ($product['created_at'] ?? date('c')),
    ];

    $response = opensearchRequest('PUT', '/' . rawurlencode($index) . '/_doc/' . $id, $payload);

    if (!$response['ok']) {
        return ['ok' => false, 'message' => 'Indexing failed: ' . $response['message']];
    }

    return ['ok' => true, 'message' => 'Indexed product.'];
}

function deleteIndexedProduct(int $id): array
{
    $ensure = ensureOpenSearchIndex();
    if (!$ensure['ok']) {
        return $ensure;
    }

    $index = envValue('OPENSEARCH_INDEX', 'products');
    $response = opensearchRequest('DELETE', '/' . rawurlencode($index) . '/_doc/' . $id);

    if ($response['ok'] || $response['status'] === 404) {
        return ['ok' => true, 'message' => 'Index delete OK or already missing.'];
    }

    return ['ok' => false, 'message' => 'Index delete failed: ' . $response['message']];
}

function searchProducts(string $query): array
{
    $query = trim($query);
    if ($query === '') {
        return ['ok' => true, 'message' => 'Empty query.', 'data' => []];
    }

    $ensure = ensureOpenSearchIndex();
    if (!$ensure['ok']) {
        return ['ok' => false, 'message' => $ensure['message'], 'data' => []];
    }

    $index = envValue('OPENSEARCH_INDEX', 'products');
    $response = opensearchRequest('POST', '/' . rawurlencode($index) . '/_search', [
        'query' => [
            'multi_match' => [
                'query' => $query,
                'fields' => ['name^2', 'description'],
            ],
        ],
        'size' => 20,
    ]);

    if (!$response['ok']) {
        return ['ok' => false, 'message' => 'Search failed: ' . $response['message'], 'data' => []];
    }

    $hits = $response['body']['hits']['hits'] ?? [];
    $results = [];

    foreach ($hits as $hit) {
        $source = $hit['_source'] ?? [];
        if (!is_array($source)) {
            continue;
        }
        $results[] = [
            'id' => (int) ($source['id'] ?? 0),
            'name' => (string) ($source['name'] ?? ''),
            'description' => (string) ($source['description'] ?? ''),
            'price' => (float) ($source['price'] ?? 0),
            'created_at' => (string) ($source['created_at'] ?? ''),
        ];
    }

    return ['ok' => true, 'message' => 'Search succeeded.', 'data' => $results];
}

function opensearchRequest(string $method, string $path, ?array $payload = null): array
{
    $host = envValue('OPENSEARCH_HOST', 'opensearch');
    $port = envValue('OPENSEARCH_PORT', '9200');
    $url = sprintf('http://%s:%s%s', $host, $port, $path);

    $ch = curl_init($url);

    if ($ch === false) {
        return ['ok' => false, 'message' => 'cURL init failed.', 'status' => 0, 'body' => []];
    }

    $headers = ['Content-Type: application/json'];
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 5,
    ];

    if ($payload !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    curl_setopt_array($ch, $options);

    $rawBody = curl_exec($ch);
    $curlError = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($rawBody === false) {
        return ['ok' => false, 'message' => 'Request failed: ' . $curlError, 'status' => $status, 'body' => []];
    }

    $decoded = json_decode($rawBody, true);

    if ($status < 200 || $status >= 300) {
        return [
            'ok' => false,
            'message' => 'HTTP ' . $status,
            'status' => $status,
            'body' => is_array($decoded) ? $decoded : ['raw' => $rawBody],
        ];
    }

    return [
        'ok' => true,
        'message' => 'OK',
        'status' => $status,
        'body' => is_array($decoded) ? $decoded : [],
    ];
}
