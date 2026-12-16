<?php

declare(strict_types=1);

require_once __DIR__ . '/TaskSortStrategy.php';

final class SortByDeadline implements TaskSortStrategy
{
    public function sort(array $tasks, string $direction = 'asc'): array
    {
        $factor = $direction === 'desc' ? -1 : 1;
        usort($tasks, static function (array $left, array $right) use ($factor): int {
            $leftDeadline = $left['deadline'] ?? null;
            $rightDeadline = $right['deadline'] ?? null;
            if (empty($leftDeadline) || empty($rightDeadline)) {
                if (empty($leftDeadline) && empty($rightDeadline)) {
                    return (int) ($left['id'] ?? 0) <=> (int) ($right['id'] ?? 0);
                }
                return empty($leftDeadline) ? 1 : -1;
            }

            $result = strcmp((string) $leftDeadline, (string) $rightDeadline) * $factor;
            return $result !== 0 ? $result : ((int) ($left['id'] ?? 0) <=> (int) ($right['id'] ?? 0));
        });

        return $tasks;
    }
}
