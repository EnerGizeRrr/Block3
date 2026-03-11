<?php

declare(strict_types=1);

namespace App\Middleware;

use League\Route\Http\Exception\ForbiddenException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class AuthMiddleware implements MiddlewareInterface
{
    /**
     * @var string
     */
    private string $apiToken;

    public function __construct(string $apiToken)
    {
        $this->apiToken = $apiToken;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if (empty($authHeader)) {
            $response = new \Laminas\Diactoros\Response\JsonResponse(['error' => 'Отсутствует заголовок Authorization'], 401);
            return $response->withHeader('WWW-Authenticate', 'Bearer');
        }

        if (preg_match('/^Bearer\s+(.*)$/i', $authHeader, $matches) !== 1) {
            $response = new \Laminas\Diactoros\Response\JsonResponse(['error' => 'Неверный формат заголовка Authorization'], 401);
            return $response->withHeader('WWW-Authenticate', 'Bearer');
        }

        $token = $matches[1];

        if ($token !== $this->apiToken) {
            throw new ForbiddenException('Неверный API токен');
        }

        return $handler->handle($request);
    }
}