<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$testFiles = glob(__DIR__ . '/unit/*Test.php') ?: [];
sort($testFiles, SORT_STRING);
$results = [];
$seenIds = [];

foreach ($testFiles as $testFile) {
    try {
        $cases = require $testFile;
        if (!is_array($cases)) {
            throw new RuntimeException('Test file must return an array of test cases.');
        }
    } catch (Throwable $exception) {
        $results[] = [
            'id' => basename($testFile),
            'passed' => false,
            'message' => 'Unable to load tests: ' . $exception->getMessage(),
        ];
        continue;
    }

    foreach ($cases as $case) {
        $id = is_array($case) && is_string($case['id'] ?? null) ? $case['id'] : 'UNKNOWN';
        if (isset($seenIds[$id])) {
            $results[] = ['id' => $id, 'passed' => false, 'message' => 'Duplicate test ID.'];
            continue;
        }
        $seenIds[$id] = true;

        try {
            if (!is_callable($case['run'] ?? null)) {
                throw new RuntimeException('Test case does not provide a callable run function.');
            }
            $passed = (bool) ($case['run'])();
            $results[] = [
                'id' => $id,
                'passed' => $passed,
                'message' => $passed ? 'Expected result observed.' : 'Actual result did not match expected result.',
            ];
        } catch (Throwable $exception) {
            $results[] = [
                'id' => $id,
                'passed' => false,
                'message' => 'Test threw ' . get_class($exception) . ': ' . $exception->getMessage(),
            ];
        }
    }
}

$passedCount = 0;
foreach ($results as $result) {
    $passed = $result['passed'];
    $passedCount += $passed ? 1 : 0;
    printf(
        "%s %s - %s\n",
        $passed ? 'PASS' : 'FAIL',
        $result['id'],
        $result['message']
    );
}

$totalCount = count($results);
$failedCount = $totalCount - $passedCount;
printf(
    "\nTotal tests: %d\nPassed tests: %d\nFailed tests: %d\n",
    $totalCount,
    $passedCount,
    $failedCount
);

exit($failedCount === 0 && $totalCount > 0 ? 0 : 1);
