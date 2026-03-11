<?php

declare(strict_types=1);

namespace App\Handlers;

use App\TaskRepository;
use Laminas\Diactoros\Response\EmptyResponse;
use League\Route\Http\Exception\NotFoundException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class DeleteTaskHandler
{
    public function __construct(private readonly TaskRepository $repository)
    {
    }

    public function __invoke(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $isDeleted = $this->repository->delete((int)$args['id']);

        if (!$isDeleted) {
            throw new NotFoundException('Задача не найдена.');
        }

        return new EmptyResponse(204);
    }
}
