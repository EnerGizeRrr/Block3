<?php

declare(strict_types=1);

namespace App\Middleware;

use Laminas\Diactoros\Response\EmptyResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class CorsMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Обрабатываем preflight-запрос до передачи его дальше
        if ($request->getMethod() === 'OPTIONS') {
            return (new EmptyResponse(204))
                ->withHeader('Access-Control-Allow-Origin', 'http://localhost:5173')
                ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PATCH, DELETE, OPTIONS')
                ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, Idempotency-Key');
        }
 
        // Для остальных запросов передаем их дальше и добавляем заголовок к ответу
        $response = $handler->handle($request);
 
        return $response->withHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
    }
}