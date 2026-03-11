<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Task;
use App\TaskRepository;
use League\Route\Http\Exception\BadRequestException;
use Laminas\Diactoros\Response\JsonResponse;
use League\Route\Http\Exception\NotFoundException;
use League\Route\Http\Exception\UnprocessableEntityException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class UpdateTaskHandler
{
    public function __construct(private readonly TaskRepository $repository)
    {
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
            throw new BadRequestException('Неверный формат JSON.');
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
            $task->status = $data['status'];
        }

        $this->repository->save($task);

        return new JsonResponse($task);
    }
}