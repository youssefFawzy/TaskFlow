<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$projectRoot = dirname(__DIR__, 2);
require_once $projectRoot . '/config/database.php';
require_once $projectRoot . '/Models/BaseModel.php';
require_once $projectRoot . '/Models/User.php';
require_once $projectRoot . '/core/Auth.php';
require_once $projectRoot . '/core/Validator.php';
require_once $projectRoot . '/core/Controller.php';
require_once $projectRoot . '/Controllers/AuthController.php';

ini_set('session.use_cookies', '0');
session_start();

$connection = Database::getInstance()->getConnection();
$connection->beginTransaction();

$suffix = bin2hex(random_bytes(6));
$email = 'auth-' . $suffix . '@example.invalid';
$password = 'AuthenticationFixturePass123!';
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
if (!is_string($passwordHash)) {
    throw new RuntimeException('Unable to prepare the authentication fixture password.');
}

$userId = (new User())->create('Authentication Fixture', $email, $passwordHash);
register_shutdown_function(static function () use ($userId): void {
    $currentId = $_SESSION['user_id'] ?? null;
    $role = $_SESSION['role'] ?? null;
    $authenticated = is_numeric($currentId)
        && (int) $currentId === $userId
        && $role === 'user';
    echo $authenticated
        ? 'AUTH_RESULT=user:' . $userId . "\n"
        : "AUTH_RESULT=unauthenticated\n";
});

$_SERVER['SCRIPT_NAME'] = '/TaskFlow/index.php';
$_POST = [
    '_csrf' => Auth::csrfToken(),
    'email' => $email,
    'password' => $password,
];

(new AuthController())->authenticate();
