<?php

declare(strict_types=1);

require_once __DIR__ . '/TaskSortStrategy.php';

final class SortByPriority implements TaskSortStrategy
{
    private const RANK = ['low' => 1, 'medium' => 2, 'high' => 3];

    public function sort(array $tasks, string $direction = 'asc'): array
    {
        $factor = $direction === 'desc' ? -1 : 1;
        usort($tasks, static function (array $left, array $right) use ($factor): int {
            $rank = (self::RANK[$left['priority'] ?? ''] ?? 0)
                <=> (self::RANK[$right['priority'] ?? ''] ?? 0);
            return $rank !== 0 ? $rank * $factor : ((int) ($left['id'] ?? 0) <=> (int) ($right['id'] ?? 0));
        });

        return $tasks;
    }
}
