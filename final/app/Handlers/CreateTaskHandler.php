<?php

declare(strict_types=1);

namespace App\Handlers;

use App\IdempotencyKeyRepository;
use App\Task;
use App\TaskRepository;
use Laminas\Diactoros\Response\JsonResponse;
use League\Route\Http\Exception\BadRequestException;
use League\Route\Http\Exception\ConflictException;
use League\Route\Http\Exception\UnprocessableEntityException;
use Ramsey\Uuid\Uuid;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class CreateTaskHandler
{
    public function __construct(
        private readonly TaskRepository $taskRepository,
        private readonly IdempotencyKeyRepository $idempotencyKeyRepository
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $idempotencyKey = $request->getHeaderLine('Idempotency-Key');
        $requestBody = (string)$request->getBody();

        if ($idempotencyKey) {
            $storedKey = $this->idempotencyKeyRepository->find($idempotencyKey);
            if ($storedKey !== null) {
                if ($storedKey['request_hash'] !== md5($requestBody)) {
                    throw new ConflictException('Тело запроса не соответствует этому ключу идемпотентности.');
                }
                return new JsonResponse(
                    $storedKey['response']['body'],
                    $storedKey['response']['code']
                );
            }
        }

        $data = json_decode($requestBody, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new BadRequestException('Некорректный JSON.');
        }

        $title = isset($data['title']) ? trim((string)$data['title']) : '';
        if (empty($title)) {
            throw new UnprocessableEntityException('Заголовок не может быть пустым.');
        }

        $description = $data['description'] ?? null;

        $status = $data['status'] ?? Task::STATUS_NEW;
        if (!in_array($status, Task::ALLOWED_STATUSES, true)) {
            throw new UnprocessableEntityException('Недопустимое значение статуса.');
        }

        $task = new Task(            
            title: $title,
            description: $description,
            status: $status
        );

        $this->taskRepository->save($task);

        $responseBody = $task->jsonSerialize();
        $responseCode = 201;
        $response = new JsonResponse($responseBody, $responseCode);

        if ($idempotencyKey) {
            $this->idempotencyKeyRepository->save($idempotencyKey, $requestBody, $responseCode, $responseBody);
        }

        return $response;
    }
}