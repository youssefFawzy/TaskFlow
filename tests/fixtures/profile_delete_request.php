<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$scenario = $argv[1] ?? '';
$scenarios = ['valid', 'wrong-password', 'bad-csrf', 'guest', 'admin'];
if (!in_array($scenario, $scenarios, true)) {
    fwrite(STDERR, "Unknown profile deletion scenario.\n");
    exit(2);
}

$projectRoot = dirname(__DIR__, 2);
require_once $projectRoot . '/config/database.php';
require_once $projectRoot . '/Models/BaseModel.php';
require_once $projectRoot . '/Models/User.php';
require_once $projectRoot . '/Models/Task.php';
require_once $projectRoot . '/Models/Category.php';
require_once $projectRoot . '/Models/Reminder.php';
require_once $projectRoot . '/core/Auth.php';
require_once $projectRoot . '/core/Validator.php';
require_once $projectRoot . '/core/Controller.php';
require_once $projectRoot . '/Controllers/ProfileController.php';

ini_set('session.use_cookies', '0');
session_start();

$connection = Database::getInstance()->getConnection();
$connection->beginTransaction();

$suffix = bin2hex(random_bytes(6));
$password = 'DeleteFixturePassword123!';
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
if (!is_string($passwordHash)) {
    throw new RuntimeException('Unable to prepare the deletion fixture password.');
}

$users = new User();
$role = $scenario === 'admin' ? 'admin' : 'user';
$userId = $users->createByAdmin(
    'Profile Deletion Fixture',
    'profile-delete-' . $suffix . '@example.invalid',
    $passwordHash,
    $role
);
$categoryId = (new Category())->createForUser(
    $userId,
    'Profile Delete Category',
    'trash',
    '#ef4444'
);
$taskId = (new Task())->createForUser($userId, [
    'category_id' => $categoryId,
    'title' => 'Profile deletion cascade fixture',
    'description' => 'Transactional test fixture.',
    'priority' => 'low',
    'status' => 'pending',
    'deadline' => '2030-06-01 10:00:00',
]);
(new Reminder())->replacePendingForTaskForUser($taskId, $userId, '2030-05-01 09:00:00');

register_shutdown_function(static function () use ($connection, $userId, $taskId): void {
    try {
        $statement = $connection->prepare(
            'SELECT
                (SELECT COUNT(*) FROM users WHERE id = :user_id) AS user_count,
                (SELECT COUNT(*) FROM categories WHERE user_id = :category_owner_id) AS category_count,
                (SELECT COUNT(*) FROM tasks WHERE user_id = :task_owner_id) AS task_count,
                (SELECT COUNT(*) FROM reminders WHERE task_id = :task_id) AS reminder_count'
        );
        $statement->execute([
            'user_id' => $userId,
            'category_owner_id' => $userId,
            'task_owner_id' => $userId,
            'task_id' => $taskId,
        ]);
        $counts = $statement->fetch();
        $deleted = is_array($counts)
            && (int) $counts['user_count'] === 0
            && (int) $counts['category_count'] === 0
            && (int) $counts['task_count'] === 0
            && (int) $counts['reminder_count'] === 0;
        $error = is_string($_SESSION['profile_error'] ?? null) ? $_SESSION['profile_error'] : '';
        echo 'PROFILE_DELETE_RESULT=' . ($deleted ? 'deleted' : 'present')
            . '|ERROR=' . base64_encode($error) . "\n";
    } catch (Throwable $exception) {
        echo 'PROFILE_DELETE_RESULT=error:' . get_class($exception) . "\n";
    }
});

if ($scenario === 'guest') {
    Auth::loginAsGuest();
} else {
    Auth::login($userId, $role);
}

$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['SCRIPT_NAME'] = '/TaskFlow/index.php';
$_POST = [
    '_csrf' => $scenario === 'bad-csrf' ? 'invalid-token' : Auth::csrfToken(),
    'action' => 'delete_account',
    'current_password' => $scenario === 'wrong-password' ? 'IncorrectPassword123!' : $password,
];

(new ProfileController())->update();
