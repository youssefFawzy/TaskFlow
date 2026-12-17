<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

function printCheck(string $id, string $label, bool $passed): void
{
    global $passedTests, $failedTests;
    $passedTests += $passed ? 1 : 0;
    $failedTests += $passed ? 0 : 1;
    fwrite(STDOUT, ($passed ? 'PASS' : 'FAIL') . ' ' . $id . ' - ' . $label . "\n");
}

$passedTests = 0;
$failedTests = 0;
$projectRoot = dirname(__DIR__);
$environmentFile = $projectRoot . '/.env';
$environmentLoaded = false;
$pdoConnected = false;
$databaseIsTaskFlow = false;
$singletonIsConsistent = false;

try {
    require_once $projectRoot . '/config/database.php';
    $environmentLoaded = is_file($environmentFile)
        && is_readable($environmentFile)
        && is_string(getenv('DB_DATABASE'))
        && getenv('DB_DATABASE') !== '';
    printCheck('TDB-001', '.env file loaded correctly', $environmentLoaded);
} catch (Throwable $exception) {
    printCheck('TDB-001', '.env file loaded correctly', false);
}

$connection = null;

try {
    $database = Database::getInstance();
    $connection = $database->getConnection();
    $pdoConnected = true;
    printCheck('TDB-002', 'PDO successfully connects to MySQL', $pdoConnected);
} catch (Throwable $exception) {
    printCheck('TDB-002', 'PDO successfully connects to MySQL', false);
}

$connectedDatabase = null;
if ($connection instanceof PDO) {
    try {
        $statement = $connection->query('SELECT DATABASE() AS database_name');
        $row = $statement !== false ? $statement->fetch(PDO::FETCH_ASSOC) : false;
        $connectedDatabase = is_array($row) ? ($row['database_name'] ?? null) : null;
        $databaseIsTaskFlow = $connectedDatabase === 'taskflow';
        printCheck('TDB-003', 'Connected database is taskflow', $databaseIsTaskFlow);
    } catch (Throwable $exception) {
        printCheck('TDB-003', 'Connected database is taskflow', false);
    }
} else {
    printCheck('TDB-003', 'Connected database is taskflow', false);
}

if ($connection instanceof PDO) {
    try {
        $secondDatabase = Database::getInstance();
        $sameInstance = $database === $secondDatabase;
        $sameConnection = $database->getConnection() === $secondDatabase->getConnection();
        $singletonIsConsistent = $sameInstance && $sameConnection;
        printCheck('TDB-004', 'Singleton returns the same instance and PDO connection', $singletonIsConsistent);
    } catch (Throwable $exception) {
        printCheck('TDB-004', 'Singleton returns the same instance and PDO connection', false);
    }
} else {
    printCheck('TDB-004', 'Singleton returns the same instance and PDO connection', false);
}

$requiredTables = ['users', 'tasks', 'categories', 'reminders'];
$checksPassed = true;

foreach ($requiredTables as $tableName) {
    $exists = false;

    if ($connection instanceof PDO) {
        try {
            $statement = $connection->prepare(
                'SELECT 1
                 FROM information_schema.tables
                 WHERE table_schema = DATABASE()
                   AND table_name = :table_name
                 LIMIT 1'
            );
            $statement->execute(['table_name' => $tableName]);
            $exists = $statement->fetchColumn() !== false;
        } catch (Throwable $exception) {
            $exists = false;
        }
    }

    $tableTestId = [
        'users' => 'TDB-005',
        'tasks' => 'TDB-006',
        'categories' => 'TDB-007',
        'reminders' => 'TDB-008',
    ][$tableName];
    printCheck($tableTestId, $tableName . ' table exists', $exists);
    $checksPassed = $checksPassed && $exists;
}

$activeAdministratorExists = false;
if ($connection instanceof PDO) {
    try {
        $statement = $connection->prepare(
            'SELECT 1
             FROM users
             WHERE role = :role
               AND is_active = 1
             LIMIT 1'
        );
        $statement->execute(['role' => 'admin']);
        $activeAdministratorExists = $statement->fetchColumn() !== false;
    } catch (Throwable $exception) {
        $activeAdministratorExists = false;
    }
}

printCheck('TDB-009', 'An active administrator account exists', $activeAdministratorExists);

$allChecksPassed = $environmentLoaded
    && $pdoConnected
    && $databaseIsTaskFlow
    && $singletonIsConsistent
    && $checksPassed
    && $activeAdministratorExists;

fwrite(
    STDOUT,
    sprintf(
        "\nTotal tests: %d\nPassed tests: %d\nFailed tests: %d\n",
        $passedTests + $failedTests,
        $passedTests,
        $failedTests
    )
);
exit($allChecksPassed ? 0 : 1);
