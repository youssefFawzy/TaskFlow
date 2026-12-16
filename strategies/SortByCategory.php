<?php

declare(strict_types=1);

require_once __DIR__ . '/TaskSortStrategy.php';

final class SortByCategory implements TaskSortStrategy
{
    public function sort(array $tasks, string $direction = 'asc'): array
    {
        $factor = $direction === 'desc' ? -1 : 1;
        usort($tasks, static function (array $left, array $right) use ($factor): int {
            $leftCategory = trim((string) ($left['category_name'] ?? ''));
            $rightCategory = trim((string) ($right['category_name'] ?? ''));
            if ($leftCategory === '' || $rightCategory === '') {
                if ($leftCategory === '' && $rightCategory === '') {
                    return (int) ($left['id'] ?? 0) <=> (int) ($right['id'] ?? 0);
                }
                return $leftCategory === '' ? 1 : -1;
            }

            $result = strcasecmp($leftCategory, $rightCategory) * $factor;
            return $result !== 0 ? $result : ((int) ($left['id'] ?? 0) <=> (int) ($right['id'] ?? 0));
        });

        return $tasks;
    }
}
