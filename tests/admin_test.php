<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/Models/BaseModel.php';
require_once dirname(__DIR__) . '/Models/User.php';
require_once dirname(__DIR__) . '/Models/Report.php';

$db = Database::getInstance()->getConnection();
$dashboard = (new Report())->dashboard();
$users = (new User())->findAllWithTaskStats();
$checks = [
    [
        'id' => 'ADM-001',
        'label' => 'Admin dashboard report contains aggregate values',
        'passed' => isset($dashboard['users']['total'], $dashboard['tasks']['total'], $dashboard['categories']),
    ],
    [
        'id' => 'ADM-002',
        'label' => 'Admin user directory includes task statistics',
        'passed' => is_array($users)
            && (count($users) === 0 || array_key_exists('task_count', $users[0])),
    ],
    [
        'id' => 'ADM-003',
        'label' => 'Database connection uses the taskflow schema',
        'passed' => $db->query('SELECT DATABASE()')->fetchColumn() === 'taskflow',
    ],
];

$passedCount = 0;
foreach ($checks as $check) {
    $passedCount += $check['passed'] ? 1 : 0;
    printf(
        "%s %s - %s\n",
        $check['passed'] ? 'PASS' : 'FAIL',
        $check['id'],
        $check['label']
    );
}

$failedCount = count($checks) - $passedCount;
printf(
    "\nTotal tests: %d\nPassed tests: %d\nFailed tests: %d\n",
    count($checks),
    $passedCount,
    $failedCount
);
exit($failedCount === 0 ? 0 : 1);
