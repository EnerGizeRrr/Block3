<?php

declare(strict_types=1);

use App\Middleware\CorsMiddleware;
use App\Middleware\AuthMiddleware;
use App\Handlers\CreateTaskHandler;
use App\Handlers\DeleteTaskHandler;
use App\Handlers\GetTaskHandler;
use App\Handlers\ListTasksHandler;
use App\IdempotencyKeyRepository;
use App\Handlers\WebhookReceiverHandler;
use App\Handlers\UpdateTaskHandler;
use App\TaskRepository;use App\WebhookQueue;
use App\WebhookSender;
use Laminas\Diactoros\Response\JsonResponse;
use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequestFactory;
use Laminas\HttpHandlerRunner\Emitter\SapiEmitter;
use League\Route\Http\Exception\HttpException;
use League\Route\Http\Exception\NotFoundException;
use League\Route\Router;
use League\Route\Strategy\ApplicationStrategy;
use League\Route\Strategy\JsonStrategy;

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Загрузка конфигурации
$config = require dirname(__DIR__) . '/config/config.php';

// Репа
$taskRepository = new TaskRepository();
$idempotencyKeyRepository = new IdempotencyKeyRepository();
$webhookQueue = new WebhookQueue();

$request = ServerRequestFactory::fromGlobals(
    $_SERVER, $_GET, $_POST, $_COOKIE, $_FILES
);

$responseFactory = new ResponseFactory();

// Роутер Json
$strategy = new JsonStrategy($responseFactory);


$router = new Router();
$router->setStrategy($strategy);

// Middleware для аутентификации
$authMiddleware = new AuthMiddleware($config['API_TOKEN']);

// Middleware для CORS
$corsMiddleware = new CorsMiddleware();
$router->middleware($corsMiddleware);

$router->get('/tasks', new ListTasksHandler($taskRepository));
$router->get('/tasks/{id}', new GetTaskHandler($taskRepository));

$router->post('/webhook-receiver', new WebhookReceiverHandler($config));

$router->options('/tasks/{any:.*}', fn() => new \Laminas\Diactoros\Response());

// Защищенные эндпоинты
$router->group('/tasks', function ($router) use ($taskRepository, $idempotencyKeyRepository, $config, $webhookQueue) {
    $router->post('/', new CreateTaskHandler($taskRepository, $idempotencyKeyRepository));
    $router->patch('/{id}', new UpdateTaskHandler($taskRepository, $config, $webhookQueue));
    $router->delete('/{id}', new DeleteTaskHandler($taskRepository));
})->middleware($authMiddleware)
;
try {
    $response = $router->dispatch($request);
} catch (HttpException $e) {
    $response = new JsonResponse(['error' => $e->getMessage()], $e->getStatusCode());
} catch (Throwable $e) {
    $response = new JsonResponse(['error' => 'Внутренняя ошибка сервера'], 500);
}

(new SapiEmitter())->emit($response);
