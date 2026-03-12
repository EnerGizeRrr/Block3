<?php

declare(strict_types=1);


require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\WebhookQueue;
use App\WebhookSender;

echo "Запуск обработчика веб-хуков...\n";

$queue = new WebhookQueue();
$sender = new WebhookSender();

define('MAX_ATTEMPTS', 3);
define('RETRY_INTERVAL_SECONDS', 10); 

while (true) {
    $job = $queue->pop();

    if ($job === null) {
        sleep(5);
        continue;
    }

    echo sprintf("[%s] Обработка задачи для URL: %s\n", date('Y-m-d H:i:s'), $job['url']);

    $isSent = $sender->send($job['url'], $job['payload']);

    if ($isSent) {
        echo sprintf("[%s] Успешно отправлено.\n", date('Y-m-d H:i:s'));
        continue;
    }

    $job['attempts']++;
    echo sprintf("[%s] Ошибка отправки. Попытка #%d.\n", date('Y-m-d H:i:s'), $job['attempts']);

    if ($job['attempts'] < MAX_ATTEMPTS) {
        $nextAttemptTime = time() + RETRY_INTERVAL_SECONDS;
        $queue->requeue($job, $nextAttemptTime);
        echo sprintf("[%s] Задача возвращена в очередь. Следующая попытка через %d секунд.\n", date('Y-m-d H:i:s'), RETRY_INTERVAL_SECONDS);
    } else {
        $queue->moveToDeadLetter($job);
        echo sprintf(
            "[%s] Превышен лимит попыток. Задача перемещена в 'dead-letter' очередь.\n",
            date('Y-m-d H:i:s')
        );
    }
    sleep(1);
}