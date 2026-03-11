<?php

declare(strict_types=1);

use App\WebhookSender;

require __DIR__ . '/../vendor/autoload.php';

// Загрузка конфигурации
$config = require __DIR__ . '/../config/config.php';

const MAX_ATTEMPTS = 3;
const RETRY_INTERVAL_SECONDS = 5;

$webhookSender = new WebhookSender();

$queueFile = dirname(__DIR__) . '/storage/webhook_attempts.json';

if (!file_exists($queueFile)) {
    exit(0);
}

$content = file_get_contents($queueFile);
$attempts = json_decode($content, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo "КРИТИЧЕСКАЯ ОШИБКА: Не удалось прочитать или декодировать файл очереди '{$queueFile}'. Ошибка: " . json_last_error_msg() . "\n";
    exit(1);
}

if (empty($attempts)) {
    echo "Нет ожидающих веб-хуков для повторной отправки.\n";
    exit(0);
}

echo sprintf("Найдено %d ожидающих веб-хуков для повторной отправки...\n", count($attempts));

foreach ($attempts as $key => &$attempt) {
    echo "Повторная отправка веб-хука... (Попытка {$attempt['attempts']})\n";

    $isSent = $webhookSender->send($attempt['url'], $attempt['payload']);

    if ($isSent) {
        echo "Веб-хук успешно отправлен. Удаление из очереди.\n";
        unset($attempts[$key]); 
    } else {
        if ($attempt['attempts'] >= MAX_ATTEMPTS) {
            $logMessage = sprintf(
                "[%s] Веб-хук не удалось отправить после %d попыток. Задача отменена. Данные: %s\n",
                date('Y-m-d H:i:s'),
                MAX_ATTEMPTS,
                json_encode($attempt['payload'])
            );
            file_put_contents(dirname(__DIR__) . '/var/webhook.log', $logMessage, FILE_APPEND);
            unset($attempts[$key]); 
            echo "Достигнуто максимальное количество попыток. Задача отменена. Подробности в лог-файле.\n";
        } else {
            $attempt['attempts']++;
            echo "Ошибка. Повторная попытка будет позже.\n";
        }
    }
}

$result = file_put_contents($queueFile, json_encode(array_values($attempts), JSON_PRETTY_PRINT), LOCK_EX);

if ($result === false) {
    echo "КРИТИЧЕСКАЯ ОШИБКА: Не удалось записать изменения в файл очереди '{$queueFile}'. Проверьте права доступа.\n";
    exit(1);
}

echo "Готово.\n";