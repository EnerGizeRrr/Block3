<?php

declare(strict_types=1);

namespace App;

class WebhookSender
{
    private string $logFile;

    public function __construct()
    {
        $this->logFile = dirname(__DIR__) . '/var/webhook.log';
    }


    public function send(string $url, array $payload): bool
    {
        $options = [
            'http' => [
                'header' => "Content-type: application/json\r\n",
                'method' => 'POST',
                'content' => json_encode($payload),
                'ignore_errors' => true,
                'timeout' => 2,
            ],
        ];

        $context = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);

        if ($result === false) {
            $error = error_get_last();
            $logMessage = sprintf("[%s] Ошибка соединения с веб-хуком: %s\n", date('Y-m-d H:i:s'), $error['message'] ?? 'Неизвестная ошибка');
            file_put_contents($this->logFile, $logMessage, FILE_APPEND);
            return false;
        }

        $decodedResult = json_decode($result, true);

        if (($decodedResult['status'] ?? null) === 'received') {
            return true;
        }

        $logMessage = sprintf("[%s] Неожиданный ответ от веб-хука. URL: %s, Ответ: %s\n", date('Y-m-d H:i:s'), $url, $result);
        file_put_contents($this->logFile, $logMessage, FILE_APPEND);

        return false;
    }
}