<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Task;
use App\TaskRepository;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class ListTasksHandler
{
    public function __construct(private readonly TaskRepository $repository)
    {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $params = $request->getQueryParams();

        $status = $params['status'] ?? null;
        if ($status !== null && !in_array($status, Task::ALLOWED_STATUSES, true)) {
            $status = null;
        }

        $limit = (int)($params['limit'] ?? 10);
        $limit = max(1, min(100, $limit)); 

        $cursor = isset($params['cursor']) ? (int)$params['cursor'] : null;

        return new JsonResponse($this->repository->findAll($status, $limit, $cursor));
    }
}