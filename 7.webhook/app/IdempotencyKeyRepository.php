<?php

declare(strict_types=1);

namespace App;

class IdempotencyKeyRepository
{
    private string $filePath;
    private array $keys = [];

    public function __construct()
    {
        $this->filePath = dirname(__DIR__) . '/storage/idempotency_keys.json';
        if (file_exists($this->filePath)) {
            $json = file_get_contents($this->filePath);
            $this->keys = json_decode($json, true) ?: [];
        }
    }

    public function __destruct()
    {
        file_put_contents($this->filePath, json_encode($this->keys, JSON_PRETTY_PRINT));
    }

    public function find(string $key): ?array
    {
        return $this->keys[$key] ?? null;
    }

    /**
     * @param string $key
     * @param string $requestBody
     * @param int $responseCode
     * @param array<string, mixed> $responseBody
     * @return void
     */
    public function save(string $key, string $requestBody, int $responseCode, array $responseBody): void
    {
        $this->keys[$key] = [
            'request_hash' => md5($requestBody),
            'response' => [
                'code' => $responseCode,
                'body' => $responseBody,
            ],
        ];
    }
}