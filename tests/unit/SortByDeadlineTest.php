<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__, 2) . '/strategies/SortByDeadline.php';

return [
    [
        'id' => 'DDL-001',
        'class' => 'SortByDeadline::sort',
        'scenario' => 'Deadlines sort earliest first and missing values stay last',
        'input' => 'late(id=1), missing(id=2), early(id=3)',
        'expected' => 'IDs [3, 1, 2]',
        'run' => static function (): bool {
            $tasks = [
                ['id' => 1, 'deadline' => '2030-06-02 10:00:00'],
                ['id' => 2, 'deadline' => null],
                ['id' => 3, 'deadline' => '2030-06-01 10:00:00'],
            ];
            $sorted = (new SortByDeadline())->sort($tasks);
            return array_column($sorted, 'id') === [3, 1, 2];
        },
    ],
    [
        'id' => 'DDL-002',
        'class' => 'SortByDeadline::sort',
        'scenario' => 'Descending deadlines still leave missing values last',
        'input' => 'early(id=1), missing(id=2), late(id=3); direction=desc',
        'expected' => 'IDs [3, 1, 2]',
        'run' => static function (): bool {
            $tasks = [
                ['id' => 1, 'deadline' => '2030-06-01 10:00:00'],
                ['id' => 2, 'deadline' => ''],
                ['id' => 3, 'deadline' => '2030-06-02 10:00:00'],
            ];
            $sorted = (new SortByDeadline())->sort($tasks, 'desc');
            return array_column($sorted, 'id') === [3, 1, 2];
        },
    ],
    [
        'id' => 'DDL-003',
        'class' => 'SortByDeadline::sort',
        'scenario' => 'Equal deadline values use ascending task ID as tie-breaker',
        'input' => 'same deadline at IDs 8, 2, 4',
        'expected' => 'IDs [2, 4, 8]',
        'run' => static function (): bool {
            $deadline = '2030-06-01 10:00:00';
            $tasks = [
                ['id' => 8, 'deadline' => $deadline],
                ['id' => 2, 'deadline' => $deadline],
                ['id' => 4, 'deadline' => $deadline],
            ];
            $sorted = (new SortByDeadline())->sort($tasks);
            return array_column($sorted, 'id') === [2, 4, 8];
        },
    ],
    [
        'id' => 'DDL-004',
        'class' => 'SortByDeadline::sort',
        'scenario' => 'Empty and single-element arrays are preserved',
        'input' => '[] and one task without a deadline',
        'expected' => '[] and the single task unchanged',
        'run' => static function (): bool {
            $strategy = new SortByDeadline();
            $single = [['id' => 9, 'deadline' => null]];
            return $strategy->sort([]) === []
                && $strategy->sort($single) === $single;
        },
    ],
    [
        'id' => 'DDL-005',
        'class' => 'SortByDeadline::sort',
        'scenario' => 'Multiple missing deadlines use ascending task ID',
        'input' => 'missing deadline at IDs 8, 2, 4',
        'expected' => 'IDs [2, 4, 8]',
        'run' => static function (): bool {
            $tasks = [
                ['id' => 8, 'deadline' => null],
                ['id' => 2, 'deadline' => ''],
                ['id' => 4],
            ];
            $sorted = (new SortByDeadline())->sort($tasks);
            return array_column($sorted, 'id') === [2, 4, 8];
        },
    ],
];
