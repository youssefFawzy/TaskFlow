<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Category extends BaseModel
{
    private const DEFAULT_CATEGORIES = [
        ['name' => 'Work', 'color' => '#5684f4', 'icon' => '💼'],
        ['name' => 'Personal', 'color' => '#ee60b7', 'icon' => '🏠'],
        ['name' => 'School', 'color' => '#f5c342', 'icon' => '🎓'],
        ['name' => 'Health', 'color' => '#32c98f', 'icon' => '💚'],
        ['name' => 'Other', 'color' => '#38bdf8', 'icon' => '✨'],
    ];

    public static function defaultCategories(): array
    {
        return self::DEFAULT_CATEGORIES;
    }

    public function ensureDefaultsForUser(int $userId): void
    {
        foreach (self::DEFAULT_CATEGORIES as $category) {
            $this->execute(
                'INSERT IGNORE INTO categories (user_id, name, color, icon)
                 VALUES (:user_id, :name, :color, :icon)',
                [
                    'user_id' => $userId,
                    'name' => $category['name'],
                    'color' => $category['color'],
                    'icon' => $category['icon'],
                ]
            );
        }
    }

    public function findVisibleTo(int $userId, bool $isAdmin): array
    {
        $this->ensureDefaultsForUser($userId);

        $categories = $this->fetchAll(
            'SELECT c.id, c.user_id, c.name, c.description, c.color, c.icon, c.created_at,
                    u.name AS owner_name, u.email AS owner_email,
                    (SELECT COUNT(*) FROM tasks t
                     WHERE t.category_id = c.id AND t.user_id = c.user_id) AS task_count,
                    (SELECT COUNT(*) FROM tasks t
                     WHERE t.category_id = c.id AND t.user_id = c.user_id
                       AND t.status = \'completed\') AS completed_count
             FROM categories c
             INNER JOIN users u ON u.id = c.user_id
             WHERE (:is_admin = 1 OR c.user_id = :owner_id)
             ORDER BY c.user_id = :sort_owner DESC, u.name ASC, c.name ASC',
            [
                'is_admin' => $isAdmin ? 1 : 0,
                'owner_id' => $userId,
                'sort_owner' => $userId,
            ]
        );

        $defaultNames = array_column(self::DEFAULT_CATEGORIES, 'name');
        foreach ($categories as &$category) {
            $category['is_default'] = in_array($category['name'], $defaultNames, true);
        }
        unset($category);

        return $categories;
    }

    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT id, user_id, name, description, color, icon, created_at
             FROM categories WHERE id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    public function nameExistsForUser(string $name, int $userId, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM categories
                WHERE user_id = :user_id AND name = :name';
        $parameters = ['user_id' => $userId, 'name' => $name];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :except_id';
            $parameters['except_id'] = $exceptId;
        }

        return $this->fetchOne($sql . ' LIMIT 1', $parameters) !== null;
    }

    public function createForUser(int $userId, string $name, string $icon, string $color): int
    {
        $this->execute(
            'INSERT INTO categories (user_id, name, icon, color)
             VALUES (:user_id, :name, :icon, :color)',
            ['user_id' => $userId, 'name' => $name, 'icon' => $icon, 'color' => $color]
        );

        return $this->lastInsertId();
    }

    public function update(int $id, string $name, string $icon, string $color): void
    {
        $this->execute(
            'UPDATE categories SET name = :name, icon = :icon, color = :color
             WHERE id = :id',
            ['id' => $id, 'name' => $name, 'icon' => $icon, 'color' => $color]
        );
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM categories WHERE id = :id', ['id' => $id]);
    }
}
