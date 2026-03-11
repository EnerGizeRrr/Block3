<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Laminas\Diactoros\Response\JsonResponse;
use Laminas\Diactoros\ServerRequestFactory;
use Laminas\HttpHandlerRunner\Emitter\SapiEmitter;
use League\Route\Router;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

//Запрос
$request = ServerRequestFactory::fromGlobals();

//Роутер
$router = new Router();

//Эндпоинты
$router->get('/health', function (ServerRequestInterface $request): ResponseInterface {
    return new JsonResponse(['status' => 'ok']);
});

$router->post('/echo', function (ServerRequestInterface $request): ResponseInterface {
    $body = json_decode((string)$request->getBody(), true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        return new JsonResponse(['error' => 'Некорректный JSON'], 400);
    }

    return new JsonResponse($body);
});

$router->get('/headers', function (ServerRequestInterface $request): ResponseInterface {
    $headers = [
        'User-Agent' => $request->getHeaderLine('User-Agent'),
        'Accept' => $request->getHeaderLine('Accept'),
    ];
    if ($request->hasHeader('Authorization')) {
        $headers['Authorization'] = $request->getHeaderLine('Authorization');
    }
    return new JsonResponse($headers);
});

// Ответ
$response = $router->dispatch($request);
(new SapiEmitter())->emit($response);
