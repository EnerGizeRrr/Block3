<?php

declare(strict_types=1);

namespace App;

class WebhookQueue
{
    private string $queueFile;
    private string $deadLetterFile;

    public function __construct()
    {
        $storagePath = dirname(__DIR__) . '/storage/';
        $this->queueFile = $storagePath . 'webhook_queue.json';
        $this->deadLetterFile = $storagePath . 'webhook_dead.json';
    }

    public function push(string $url, array $payload): void
    {
        $queue = $this->readAndLock($this->queueFile);

        $queue[] = [
            'url' => $url,
            'payload' => $payload,
            'attempts' => 0,
            'next_attempt_at' => time(), 
        ];

        $this->writeAndUnlock($this->queueFile, $queue);
    }


    public function pop(): ?array
    {
        $queue = $this->readAndLock($this->queueFile);
        $now = time();

        foreach ($queue as $key => $job) {
            if ($job['next_attempt_at'] <= $now) {
                unset($queue[$key]);
                $this->writeAndUnlock($this->queueFile, array_values($queue));
                return $job;
            }
        }

        $this->writeAndUnlock($this->queueFile, $queue);
        return null;
    }


    public function requeue(array $job, int $nextAttemptTime): void
    {
        $queue = $this->readAndLock($this->queueFile);
        $job['next_attempt_at'] = $nextAttemptTime;
        $queue[] = $job;
        $this->writeAndUnlock($this->queueFile, $queue);
    }


    public function moveToDeadLetter(array $job): void
    {
        $dead = $this->readAndLock($this->deadLetterFile);
        $dead[] = $job;
        $this->writeAndUnlock($this->deadLetterFile, $dead);
    }

    private function readAndLock(string $file): array
    {
        $handle = fopen($file, 'c+');
        flock($handle, LOCK_EX);
        $content = stream_get_contents($handle);
        rewind($handle); 
        return json_decode($content ?: '[]', true);
    }

    private function writeAndUnlock(string $file, array $data): void
    {
        $handle = fopen($file, 'w'); 
        fwrite($handle, json_encode($data, JSON_PRETTY_PRINT));
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}