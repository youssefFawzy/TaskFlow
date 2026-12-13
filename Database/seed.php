<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This seeder can only be run from the PHP command line.\n");
}

function seedTaskFlowAdministrator(PDO $connection, string $password): bool
{
    if (strlen($password) < 8 || strlen($password) > 72) {
        throw new InvalidArgumentException('The administrator password must be 8-72 bytes.');
    }

    $email = 'admin@taskflow.com';
    $lookup = $connection->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $lookup->execute(['email' => $email]);
    if ($lookup->fetch() !== false) {
        return false;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if (!is_string($passwordHash)) {
        throw new RuntimeException('Unable to hash the administrator password.');
    }

    $insert = $connection->prepare(
        'INSERT INTO users (name, email, password, role, is_active)
         VALUES (:name, :email, :password, :role, :is_active)'
    );
    $insert->execute([
        'name' => 'TaskFlow Admin',
        'email' => $email,
        'password' => $passwordHash,
        'role' => 'admin',
        'is_active' => 1,
    ]);

    return true;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    return;
}

require_once dirname(__DIR__) . '/config/database.php';

$password = getenv('TASKFLOW_ADMIN_SEED_PASSWORD');
if (!is_string($password) || $password === '') {
    fwrite(STDERR, "Set TASKFLOW_ADMIN_SEED_PASSWORD before running the seeder.\n");
    exit(1);
}

$connection = Database::getInstance()->getConnection();
if (seedTaskFlowAdministrator($connection, $password)) {
    fwrite(STDOUT, "Created the development administrator account.\n");
} else {
    fwrite(STDOUT, "An account with admin@taskflow.com already exists; no changes were made.\n");
}
