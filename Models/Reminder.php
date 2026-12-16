<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Reminder extends BaseModel
{
    public function findPendingForTaskForUser(int $taskId, int $userId): ?array
    {
        return $this->fetchOne(
            'SELECT r.id, r.task_id, r.remind_at, r.is_sent
             FROM reminders r
             INNER JOIN tasks t ON t.id = r.task_id
             WHERE r.task_id = :task_id AND t.user_id = :user_id AND r.is_sent = 0
             ORDER BY r.remind_at ASC, r.id ASC
             LIMIT 1',
            ['task_id' => $taskId, 'user_id' => $userId]
        );
    }

    public function replacePendingForTaskForUser(int $taskId, int $userId, ?string $remindAt): bool
    {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $ownedTask = $this->fetchOne(
                'SELECT id FROM tasks WHERE id = :task_id AND user_id = :user_id LIMIT 1',
                ['task_id' => $taskId, 'user_id' => $userId]
            );
            if ($ownedTask === null) {
                if ($ownsTransaction) {
                    $this->db->commit();
                }
                return false;
            }

            $this->execute(
                'DELETE r FROM reminders r
                 INNER JOIN tasks t ON t.id = r.task_id
                 WHERE r.task_id = :task_id AND t.user_id = :user_id AND r.is_sent = 0',
                ['task_id' => $taskId, 'user_id' => $userId]
            );
            if ($remindAt !== null) {
                $this->execute(
                    'INSERT INTO reminders (task_id, remind_at)
                     SELECT t.id, :remind_at FROM tasks t
                     WHERE t.id = :task_id AND t.user_id = :user_id',
                    ['remind_at' => $remindAt, 'task_id' => $taskId, 'user_id' => $userId]
                );
            }

            if ($ownsTransaction) {
                $this->db->commit();
            }
            return true;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function deletePendingForTaskForUser(int $taskId, int $userId): void
    {
        $this->execute(
            'DELETE r FROM reminders r
             INNER JOIN tasks t ON t.id = r.task_id
             WHERE r.task_id = :task_id AND t.user_id = :user_id AND r.is_sent = 0',
            ['task_id' => $taskId, 'user_id' => $userId]
        );
    }

    public function claimDueForUser(int $userId, string $now): array
    {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $due = $this->fetchAll(
                'SELECT r.id, r.task_id, r.remind_at, t.title, t.deadline, t.priority,
                        t.status, c.name AS category_name
                 FROM reminders r
                 INNER JOIN tasks t ON t.id = r.task_id
                 LEFT JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id
                 WHERE t.user_id = :user_id AND t.status <> \'completed\'
                   AND r.is_sent = 0 AND r.remind_at <= :now
                 ORDER BY r.remind_at ASC, r.id ASC
                 FOR UPDATE',
                ['user_id' => $userId, 'now' => $now]
            );

            if ($due !== []) {
                $parameters = ['user_id' => $userId];
                $placeholders = [];
                foreach ($due as $index => $reminder) {
                    $key = 'reminder_' . $index;
                    $placeholders[] = ':' . $key;
                    $parameters[$key] = (int) $reminder['id'];
                }

                $this->execute(
                    'UPDATE reminders r
                     INNER JOIN tasks t ON t.id = r.task_id
                     SET r.is_sent = 1
                     WHERE t.user_id = :user_id AND r.is_sent = 0
                       AND r.id IN (' . implode(', ', $placeholders) . ')',
                    $parameters
                );
            }

            if ($ownsTransaction) {
                $this->db->commit();
            }

            return $due;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}
