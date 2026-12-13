<?php

declare(strict_types=1);

header('Content-Type: text/html; charset=UTF-8');

$projectRoot = __DIR__;

require_once $projectRoot . '/core/Controller.php';
require_once $projectRoot . '/core/Router.php';

foreach (glob($projectRoot . '/Models/*.php') as $modelFile) {
    require_once $modelFile;
}

foreach (glob($projectRoot . '/Controllers/*.php') as $controllerFile) {
    require_once $controllerFile;
}

$router = new Router();
$router->get('/', [HomeController::class, 'index']);
$router->get('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'register']);
$router->get('/tasks', [TaskController::class, 'index']);
$router->get('/tasks/create', [TaskController::class, 'create']);
$router->get('/categories', [CategoryController::class, 'index']);
$router->get('/calendar', [CalendarController::class, 'index']);
$router->get('/profile', [ProfileController::class, 'index']);
$router->get('/admin', [AdminController::class, 'index']);
$router->dispatch();
