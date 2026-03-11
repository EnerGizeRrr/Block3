<?php

declare(strict_types=1);

namespace App\Handlers;

use DateTimeImmutable;

use App\Task;
use App\TaskRepository;
use App\WebhookSender;
use League\Route\Http\Exception\BadRequestException;
use Laminas\Diactoros\Response\JsonResponse;
use League\Route\Http\Exception\NotFoundException;
use League\Route\Http\Exception\UnprocessableEntityException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class UpdateTaskHandler
{
    public function __construct(
        private readonly TaskRepository $repository,
        private readonly array $config,
        private readonly WebhookSender $webhookSender
    ) {
    }

    public function __invoke(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $task = $this->repository->find((int)$args['id']);

        if (!$task) {
            throw new NotFoundException('Задача не найдена.');
        }

        $body = (string)$request->getBody();
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new BadRequestException('Некорректный JSON.');
        }

        if (isset($data['title'])) {
            $task->title = trim((string)$data['title']);
            if (empty($task->title)) {
                throw new UnprocessableEntityException('Заголовок не может быть пустым.');
            }
        }

        if (isset($data['description'])) {
            $task->description = (string)$data['description'];
        }

        if (isset($data['status'])) {
            if (!in_array($data['status'], Task::ALLOWED_STATUSES, true)) {
                throw new UnprocessableEntityException('Недопустимое значение статуса.');
            }
            $oldStatus = $task->status;
            $task->status = $data['status'];

            // Если статус изменился на 'done', отправляем веб-хук
            if ($task->status === Task::STATUS_DONE && $oldStatus !== Task::STATUS_DONE) {
                $this->sendWebhook($task);
            }
        }

        $this->repository->save($task);

        return new JsonResponse($task);
    }

    private function sendWebhook(Task $task): void
    {
        $webhookUrl = $this->config['WEBHOOK_URL'] ?? null;

        if (empty($webhookUrl)) {
            return;
        }

        $payload = [
            'taskId' => $task->id,
            'status' => $task->status,
            'occurredAt' => (new DateTimeImmutable())->format(DATE_ISO8601),
        ];

        $isSent = $this->webhookSender->send($webhookUrl, $payload);

        if (!$isSent) {
            $queueFile = dirname(__DIR__, 2) . '/storage/webhook_attempts.json';
            $queue = json_decode(@file_get_contents($queueFile) ?: '[]', true);

            foreach ($queue as $item) {
                if (($item['payload']['taskId'] ?? null) === $task->id) {
                    return; 
                }
            }

            $queue[] = ['url' => $webhookUrl, 'payload' => $payload, 'attempts' => 1];
            file_put_contents($queueFile, json_encode($queue, JSON_PRETTY_PRINT), LOCK_EX);
        }
    }
}