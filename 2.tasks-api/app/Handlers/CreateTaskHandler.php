<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Task;
use App\TaskRepository;
use Laminas\Diactoros\Response\JsonResponse;
use League\Route\Http\Exception\UnprocessableEntityException;
use League\Route\Http\Exception\BadRequestException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class CreateTaskHandler
{
    public function __construct(private readonly TaskRepository $repository)
    {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $body = (string)$request->getBody();
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new BadRequestException('Неверный формат JSON.');
        }

        $title = trim($data['title'] ?? '');
        if (empty($title)) {
            throw new UnprocessableEntityException('Заголовок не может быть пустым.');
        }

        $status = $data['status'] ?? Task::STATUS_NEW;
        if (!in_array($status, Task::ALLOWED_STATUSES, true)) {
            throw new UnprocessableEntityException('Недопустимое значение статуса.');
        }

        $task = new Task(
            $title,
            $data['description'] ?? null,
            $status
        );

        $this->repository->save($task);

        return (new JsonResponse($task, 201))
            ->withHeader('Location', '/tasks/' . $task->id);
    }
}