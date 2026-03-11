<?php

declare(strict_types=1);

namespace App\Handlers;

use App\TaskRepository;
use Laminas\Diactoros\Response\JsonResponse;
use League\Route\Http\Exception\NotFoundException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class GetTaskHandler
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

        return new JsonResponse($task);
    }
}