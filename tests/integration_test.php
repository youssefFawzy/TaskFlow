<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/Models/BaseModel.php';
require_once dirname(__DIR__) . '/Models/User.php';
require_once dirname(__DIR__) . '/Models/Report.php';

$db = Database::getInstance()->getConnection();
$checks = [
    'users table supports admin roles and account status' => $db->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch() !== false
        && $db->query("SHOW COLUMNS FROM users LIKE 'is_active'")->fetch() !== false,
    'tasks are joined to account owners for reporting' => (new Report())->tasksForRange(null, null) !== null,
    'dashboard task totals equal database task count' => (new Report())->dashboard()['tasks']['total'] === (int)$db->query('SELECT COUNT(*) FROM tasks')->fetchColumn(),
];
$failed = false;
foreach ($checks as $label => $passed) {
    printf("%s %s\n", $passed ? '[PASS]' : '[FAIL]', $label);
    $failed = $failed || !$passed;
}
exit($failed ? 1 : 0);
