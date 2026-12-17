<?php

declare(strict_types=1);

header('Content-Type: text/html; charset=UTF-8');

$projectRoot = __DIR__;

require_once $projectRoot . '/config/database.php';
require_once $projectRoot . '/Models/BaseModel.php';
require_once $projectRoot . '/Models/User.php';
require_once $projectRoot . '/core/Auth.php';
require_once $projectRoot . '/core/Validator.php';
require_once $projectRoot . '/core/Controller.php';
require_once $projectRoot . '/core/Router.php';

Auth::startSession();

foreach (glob($projectRoot . '/Controllers/*.php') as $controllerFile) {
    require_once $controllerFile;
}

$router = new Router();
$router->get('/', [HomeController::class, 'index']);
$router->get('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'register']);
$router->post('/login', [AuthController::class, 'authenticate']);
$router->post('/register', [AuthController::class, 'createAccount']);
$router->post('/guest', [AuthController::class, 'guest']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/tasks', [TaskController::class, 'index']);
$router->get('/tasks/create', [TaskController::class, 'create']);
$router->get('/tasks/edit', [TaskController::class, 'edit']);
$router->post('/tasks/save', [TaskController::class, 'save']);
$router->post('/tasks/toggle', [TaskController::class, 'toggle']);
$router->post('/tasks/delete', [TaskController::class, 'delete']);
$router->get('/categories', [CategoryController::class, 'index']);
$router->post('/categories/create', [CategoryController::class, 'create']);
$router->post('/categories/update', [CategoryController::class, 'update']);
$router->post('/categories/delete', [CategoryController::class, 'delete']);
$router->get('/calendar', [CalendarController::class, 'index']);
$router->get('/calendar/tasks', [CalendarController::class, 'tasks']);
$router->post('/reminders/save', [ReminderController::class, 'save']);
$router->post('/reminders/delete', [ReminderController::class, 'delete']);
$router->post('/reminders/check', [ReminderController::class, 'checkDue']);
$router->get('/profile', [ProfileController::class, 'index']);
$router->post('/profile', [ProfileController::class, 'update']);
$router->get('/admin', [AdminController::class, 'index']);
$router->get('/admin/dashboard', [AdminController::class, 'dashboard']);
$router->get('/admin/tasks', [AdminController::class, 'tasks']);
$router->get('/admin/report', [AdminController::class, 'report']);
$router->post('/admin/users/create', [AdminController::class, 'createUser']);
$router->post('/admin/users/update', [AdminController::class, 'updateUser']);
$router->post('/admin/users/active', [AdminController::class, 'setActive']);
$router->post('/admin/users/delete', [AdminController::class, 'deleteUser']);
$router->dispatch();
