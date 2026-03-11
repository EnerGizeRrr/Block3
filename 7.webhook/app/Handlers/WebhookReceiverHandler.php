<?php

declare(strict_types=1);

namespace App\Handlers;

use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class WebhookReceiverHandler
{
    public function __construct(private readonly array $config)
    {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $payload = (string)$request->getBody();

        $logFile = dirname(__DIR__, 2) . '/var/webhook.log';

        $logMessage = sprintf(
            "[%s] Получен веб-хук: %s\n",
            date('Y-m-d H:i:s'),
            $payload
        );
        file_put_contents($logFile, $logMessage, FILE_APPEND);

        return new JsonResponse(['status' => 'received']);
    }
}