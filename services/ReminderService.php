<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/Models/Reminder.php';

final class ReminderService
{
    public function deliverDueForUser(int $userId, ?DateTimeImmutable $now = null): array
    {
        return (new Reminder())->claimDueForUser(
            $userId,
            ($now ?? new DateTimeImmutable())->format('Y-m-d H:i:s')
        );
    }
}
