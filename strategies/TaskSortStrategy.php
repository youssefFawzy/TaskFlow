<?php

declare(strict_types=1);

interface TaskSortStrategy
{
    /** @param array<int, array<string, mixed>> $tasks */
    public function sort(array $tasks, string $direction = 'asc'): array;
}
