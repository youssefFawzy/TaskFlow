<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__, 2) . '/strategies/SortByPriority.php';

return [
    [
        'id' => 'PRI-001',
        'class' => 'SortByPriority::sort',
        'scenario' => 'Priorities sort low to high by default',
        'input' => 'high(id=1), low(id=2), medium(id=3)',
        'expected' => 'IDs [2, 3, 1]',
        'run' => static function (): bool {
            $tasks = [
                ['id' => 1, 'priority' => 'high'],
                ['id' => 2, 'priority' => 'low'],
                ['id' => 3, 'priority' => 'medium'],
            ];
            $sorted = (new SortByPriority())->sort($tasks);
            return array_column($sorted, 'id') === [2, 3, 1];
        },
    ],
    [
        'id' => 'PRI-002',
        'class' => 'SortByPriority::sort',
        'scenario' => 'Descending direction sorts high to low',
        'input' => 'low(id=1), high(id=2), medium(id=3); direction=desc',
        'expected' => 'IDs [2, 3, 1]',
        'run' => static function (): bool {
            $tasks = [
                ['id' => 1, 'priority' => 'low'],
                ['id' => 2, 'priority' => 'high'],
                ['id' => 3, 'priority' => 'medium'],
            ];
            $sorted = (new SortByPriority())->sort($tasks, 'desc');
            return array_column($sorted, 'id') === [2, 3, 1];
        },
    ],
    [
        'id' => 'PRI-003',
        'class' => 'SortByPriority::sort',
        'scenario' => 'Equal priorities use ascending task ID as tie-breaker',
        'input' => 'medium(id=8), medium(id=2), medium(id=4)',
        'expected' => 'IDs [2, 4, 8]',
        'run' => static function (): bool {
            $tasks = [
                ['id' => 8, 'priority' => 'medium'],
                ['id' => 2, 'priority' => 'medium'],
                ['id' => 4, 'priority' => 'medium'],
            ];
            $sorted = (new SortByPriority())->sort($tasks);
            return array_column($sorted, 'id') === [2, 4, 8];
        },
    ],
    [
        'id' => 'PRI-004',
        'class' => 'SortByPriority::sort',
        'scenario' => 'Empty and single-element arrays are preserved',
        'input' => '[] and one high-priority task',
        'expected' => '[] and the single task unchanged',
        'run' => static function (): bool {
            $strategy = new SortByPriority();
            $single = [['id' => 9, 'priority' => 'high']];
            return $strategy->sort([]) === []
                && $strategy->sort($single) === $single;
        },
    ],
    [
        'id' => 'PRI-005',
        'class' => 'SortByPriority::sort',
        'scenario' => 'Missing or unknown priorities receive the lowest rank',
        'input' => 'high(id=1), unknown(id=5), missing(id=3)',
        'expected' => 'IDs [3, 5, 1]',
        'run' => static function (): bool {
            $tasks = [
                ['id' => 1, 'priority' => 'high'],
                ['id' => 5, 'priority' => 'urgent'],
                ['id' => 3],
            ];
            $sorted = (new SortByPriority())->sort($tasks);
            return array_column($sorted, 'id') === [3, 5, 1];
        },
    ],
];
