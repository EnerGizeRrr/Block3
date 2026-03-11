<?php

declare(strict_types=1);

use App\Handlers\CreateTaskHandler;
use App\Handlers\DeleteTaskHandler;
use App\Handlers\GetTaskHandler;
use App\Handlers\ListTasksHandler;
use App\Handlers\UpdateTaskHandler;
use App\TaskRepository;
use Laminas\Diactoros\Response\JsonResponse;
use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequestFactory;
use Laminas\HttpHandlerRunner\Emitter\SapiEmitter;
use League\Route\Http\Exception\HttpException;
use League\Route\Http\Exception\NotFoundException;
use League\Route\Router;
use League\Route\Strategy\JsonStrategy;

require_once dirname(__DIR__) . '/vendor/autoload.php';


// Репа
$taskRepository = new TaskRepository();

$request = ServerRequestFactory::fromGlobals(
    $_SERVER, $_GET, $_POST, $_COOKIE, $_FILES
);

$responseFactory = new ResponseFactory();

// Роутер
$strategy = new JsonStrategy($responseFactory);


$router = new Router();
$router->setStrategy($strategy);

// Эндпоинты

$router->post('/tasks', new CreateTaskHandler($taskRepository));

$router->get('/tasks', new ListTasksHandler($taskRepository));

$router->get('/tasks/{id:number}', new GetTaskHandler($taskRepository));

$router->patch('/tasks/{id:number}', new UpdateTaskHandler($taskRepository));

$router->delete('/tasks/{id:number}', new DeleteTaskHandler($taskRepository));

//Обработка ответа и ответ
try {
    $response = $router->dispatch($request);
} catch (Throwable $e) {
    if ($e instanceof HttpException) {
        $response = new JsonResponse(['error' => $e->getMessage()], $e->getStatusCode());
    } else {
        $response = new JsonResponse(['error' => 'Внутренняя ошибка сервера'], 500);
    }
}

(new SapiEmitter())->emit($response);
