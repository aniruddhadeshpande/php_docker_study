<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function publishProductCreated(array $product): array
{
    $host = envValue('RABBITMQ_HOST', 'rabbitmq');
    $managementPort = envValue('RABBITMQ_MANAGEMENT_PORT', '15672');
    $user = envValue('RABBITMQ_USER', 'guest');
    $pass = envValue('RABBITMQ_PASS', 'guest');
    $queue = envValue('RABBITMQ_QUEUE', 'product.created');

    $baseUrl = sprintf('http://%s:%s/api', $host, $managementPort);
    $encodedQueue = rawurlencode($queue);

    $declareQueue = rabbitmqApiRequest(
        'PUT',
        $baseUrl . '/queues/%2F/' . $encodedQueue,
        [
            'durable' => true,
            'auto_delete' => false,
            'arguments' => new stdClass(),
        ],
        $user,
        $pass
    );

    if (!$declareQueue['ok']) {
        return [
            'ok' => false,
            'message' => 'Queue declare failed: ' . $declareQueue['message'],
        ];
    }

    $publish = rabbitmqApiRequest(
        'POST',
        $baseUrl . '/exchanges/%2F/amq.default/publish',
        [
            'properties' => new stdClass(),
            'routing_key' => $queue,
            'payload' => json_encode($product, JSON_UNESCAPED_UNICODE),
            'payload_encoding' => 'string',
        ],
        $user,
        $pass
    );

    if (!$publish['ok']) {
        return [
            'ok' => false,
            'message' => 'Publish failed: ' . $publish['message'],
        ];
    }

    $routed = $publish['body']['routed'] ?? false;

    if (!$routed) {
        return [
            'ok' => false,
            'message' => 'RabbitMQ publish returned not routed.',
        ];
    }

    return [
        'ok' => true,
        'message' => 'Queued product.created event.',
    ];
}

function rabbitmqApiRequest(string $method, string $url, array $payload, string $user, string $pass): array
{
    $ch = curl_init($url);

    if ($ch === false) {
        return ['ok' => false, 'message' => 'cURL init failed.', 'status' => 0, 'body' => []];
    }

    $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_USERPWD => $user . ':' . $pass,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 5,
        CURLOPT_POSTFIELDS => $jsonPayload,
    ]);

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
