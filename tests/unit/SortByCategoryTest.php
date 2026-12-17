<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__, 2) . '/strategies/SortByCategory.php';

return [
    [
        'id' => 'CAT-001',
        'class' => 'SortByCategory::sort',
        'scenario' => 'Categories sort alphabetically without case sensitivity',
        'input' => 'zebra(id=1), alpha(id=2), Middle(id=3)',
        'expected' => 'IDs [2, 3, 1]',
        'run' => static function (): bool {
            $tasks = [
                ['id' => 1, 'category_name' => 'zebra'],
                ['id' => 2, 'category_name' => 'alpha'],
                ['id' => 3, 'category_name' => 'Middle'],
            ];
            $sorted = (new SortByCategory())->sort($tasks);
            return array_column($sorted, 'id') === [2, 3, 1];
        },
    ],
    [
        'id' => 'CAT-002',
        'class' => 'SortByCategory::sort',
        'scenario' => 'Descending categories leave blank categories last',
        'input' => 'Alpha(id=1), blank(id=2), Zebra(id=3); direction=desc',
        'expected' => 'IDs [3, 1, 2]',
        'run' => static function (): bool {
            $tasks = [
                ['id' => 1, 'category_name' => 'Alpha'],
                ['id' => 2, 'category_name' => '  '],
                ['id' => 3, 'category_name' => 'Zebra'],
            ];
            $sorted = (new SortByCategory())->sort($tasks, 'desc');
            return array_column($sorted, 'id') === [3, 1, 2];
        },
    ],
    [
        'id' => 'CAT-003',
        'class' => 'SortByCategory::sort',
        'scenario' => 'Equal category names use ascending task ID as tie-breaker',
        'input' => 'same category at IDs 8, 2, 4',
        'expected' => 'IDs [2, 4, 8]',
        'run' => static function (): bool {
            $tasks = [
                ['id' => 8, 'category_name' => 'Work'],
                ['id' => 2, 'category_name' => 'work'],
                ['id' => 4, 'category_name' => 'WORK'],
            ];
            $sorted = (new SortByCategory())->sort($tasks);
            return array_column($sorted, 'id') === [2, 4, 8];
        },
    ],
    [
        'id' => 'CAT-004',
        'class' => 'SortByCategory::sort',
        'scenario' => 'Empty and single-element arrays are preserved',
        'input' => '[] and one categorized task',
        'expected' => '[] and the single task unchanged',
        'run' => static function (): bool {
            $strategy = new SortByCategory();
            $single = [['id' => 9, 'category_name' => 'Work']];
            return $strategy->sort([]) === []
                && $strategy->sort($single) === $single;
        },
    ],
    [
        'id' => 'CAT-005',
        'class' => 'SortByCategory::sort',
        'scenario' => 'Missing categories are grouped last and ordered by task ID',
        'input' => 'Alpha(id=1), missing(id=8), blank(id=2)',
        'expected' => 'IDs [1, 2, 8]',
        'run' => static function (): bool {
            $tasks = [
                ['id' => 8, 'category_name' => null],
                ['id' => 1, 'category_name' => 'Alpha'],
                ['id' => 2, 'category_name' => ''],
            ];
            $sorted = (new SortByCategory())->sort($tasks);
            return array_column($sorted, 'id') === [1, 2, 8];
        },
    ],
];
