<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/Models/BaseModel.php';
require_once dirname(__DIR__) . '/Models/User.php';
require_once dirname(__DIR__) . '/Models/Report.php';

$db = Database::getInstance()->getConnection();
$checks = [];
$checks['admin report returns real aggregate values'] = (new Report())->dashboard();
$checks['user directory returns task statistics'] = (new User())->findAllWithTaskStats();
$checks['database connection uses taskflow schema'] = $db->query('SELECT DATABASE()')->fetchColumn() === 'taskflow';

$failed = false;
foreach ($checks as $label => $result) {
    $passed = $label === 'admin report returns real aggregate values'
        ? isset($result['users']['total'], $result['tasks']['total'], $result['categories'])
        : ($label === 'user directory returns task statistics'
            ? (is_array($result) && (count($result) === 0 || array_key_exists('task_count', $result[0])))
            : $result);
    printf("%s %s\n", $passed ? '[PASS]' : '[FAIL]', $label);
    $failed = $failed || !$passed;
}
exit($failed ? 1 : 0);
