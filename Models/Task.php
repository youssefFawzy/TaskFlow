<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/Category.php';

class Task extends BaseModel
{
    public function findAllForUser(int $userId): array
    {
        return $this->fetchAll(
            'SELECT t.id, t.user_id, t.category_id, t.title, t.description,
                    t.priority, t.status, t.deadline, t.completed_at,
                    t.created_at, t.updated_at, c.name AS category_name,
                    c.color AS category_color, c.icon AS category_icon
             FROM tasks t
             LEFT JOIN categories c
               ON c.id = t.category_id AND c.user_id = t.user_id
             WHERE t.user_id = :user_id',
            ['user_id' => $userId]
        );
    }

    public function findForUser(int $id, int $userId): ?array
    {
        return $this->fetchOne(
            'SELECT t.id, t.user_id, t.category_id, t.title, t.description,
                    t.priority, t.status, t.deadline, t.completed_at,
                    t.created_at, t.updated_at, c.name AS category_name,
                    c.color AS category_color, c.icon AS category_icon
             FROM tasks t
             LEFT JOIN categories c
               ON c.id = t.category_id AND c.user_id = t.user_id
             WHERE t.id = :id AND t.user_id = :user_id
             LIMIT 1',
            ['id' => $id, 'user_id' => $userId]
        );
    }

    public function findByDeadlineRangeForUser(int $userId, string $start, string $endExclusive): array
    {
        return $this->fetchAll(
            'SELECT t.id, t.user_id, t.category_id, t.title, t.description,
                    t.priority, t.status, t.deadline, t.completed_at,
                    t.created_at, t.updated_at, c.name AS category_name,
                    c.color AS category_color, c.icon AS category_icon
             FROM tasks t
             LEFT JOIN categories c
               ON c.id = t.category_id AND c.user_id = t.user_id
             WHERE t.user_id = :user_id
               AND t.deadline >= :start_at AND t.deadline < :end_at
             ORDER BY t.deadline ASC, t.id ASC',
            [
                'user_id' => $userId,
                'start_at' => $start,
                'end_at' => $endExclusive,
            ]
        );
    }

    public function categoriesForUser(int $userId): array
    {
        return (new Category($this->db))->findVisibleTo($userId, false);
    }

    public function categoryBelongsToUser(int $categoryId, int $userId): bool
    {
        return $this->fetchOne(
            'SELECT id FROM categories
             WHERE id = :id AND user_id = :user_id
             LIMIT 1',
            ['id' => $categoryId, 'user_id' => $userId]
        ) !== null;
    }

    public function createForUser(int $userId, array $data): int
    {
        $this->execute(
            'INSERT INTO tasks (user_id, category_id, title, description, priority, status, deadline)
             VALUES (:user_id, :category_id, :title, :description, :priority, :status, :deadline)',
            [
                'user_id' => $userId,
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => $data['priority'],
                'status' => $data['status'],
                'deadline' => $data['deadline'],
            ]
        );

        return $this->lastInsertId();
    }

    public function updateForUser(int $id, int $userId, array $data): bool
    {
        return $this->execute(
            'UPDATE tasks
             SET category_id = :category_id,
                 title = :title,
                 description = :description,
                 priority = :priority,
                 status = :status,
                 deadline = :deadline,
                 completed_at = CASE
                     WHEN :completed_status = \'completed\' THEN COALESCE(completed_at, CURRENT_TIMESTAMP)
                     ELSE NULL
                 END
             WHERE id = :id AND user_id = :user_id',
            [
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => $data['priority'],
                'status' => $data['status'],
                'deadline' => $data['deadline'],
                'completed_status' => $data['status'],
                'id' => $id,
                'user_id' => $userId,
            ]
        ) > 0;
    }

    public function toggleCompletionForUser(int $id, int $userId): bool
    {
        return $this->execute(
            'UPDATE tasks
             SET completed_at = IF(status = \'completed\', NULL, CURRENT_TIMESTAMP),
                 status = IF(status = \'completed\', \'pending\', \'completed\')
             WHERE id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $userId]
        ) > 0;
    }

    public function deleteForUser(int $id, int $userId): bool
    {
        return $this->execute(
            'DELETE FROM tasks WHERE id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $userId]
        ) > 0;
    }
}
