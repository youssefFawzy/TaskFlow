<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class User extends BaseModel
{
    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT id, name, email, password, role, is_active, created_at
             FROM users
             WHERE id = :id
             LIMIT 1',
            ['id' => $id]
        );
    }

    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne(
            'SELECT id, name, email, password, role, is_active, created_at
             FROM users
             WHERE email = :email
             LIMIT 1',
            ['email' => $email]
        );
    }

    public function create(string $name, string $email, string $passwordHash): int
    {
        $this->execute(
            'INSERT INTO users (name, email, password)
             VALUES (:name, :email, :password)',
            [
                'name' => $name,
                'email' => $email,
                'password' => $passwordHash,
            ]
        );

        return $this->lastInsertId();
    }

    public function updateProfile(int $id, string $name, string $email): void
    {
        $this->execute(
            'UPDATE users
             SET name = :name, email = :email
             WHERE id = :id',
            [
                'name' => $name,
                'email' => $email,
                'id' => $id,
            ]
        );
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $this->execute(
            'UPDATE users
             SET password = :password
             WHERE id = :id',
            [
                'password' => $passwordHash,
                'id' => $id,
            ]
        );
    }

    public function findAllWithTaskStats(): array
    {
        return $this->fetchAll(
            'SELECT u.id, u.name, u.email, u.role, u.is_active, u.created_at,
                    COUNT(t.id) AS task_count,
                    COALESCE(SUM(t.status = \'completed\'), 0) AS completed_count
             FROM users u LEFT JOIN tasks t ON t.user_id = u.id
             GROUP BY u.id, u.name, u.email, u.role, u.is_active, u.created_at
             ORDER BY u.created_at DESC, u.id DESC'
        );
    }

    public function createByAdmin(string $name, string $email, string $passwordHash, string $role): int
    {
        $this->execute('INSERT INTO users (name,email,password,role) VALUES (:name,:email,:password,:role)',
            ['name'=>$name,'email'=>$email,'password'=>$passwordHash,'role'=>$role]);
        return $this->lastInsertId();
    }

    public function updateByAdmin(int $id, string $name, string $email, string $role): void
    {
        $this->execute('UPDATE users SET name=:name,email=:email,role=:role WHERE id=:id',
            ['name'=>$name,'email'=>$email,'role'=>$role,'id'=>$id]);
    }

    public function updateActive(int $id, bool $active): void
    {
        $this->execute('UPDATE users SET is_active=:active WHERE id=:id', ['active'=>$active ? 1 : 0,'id'=>$id]);
    }

    public function deleteAccount(int $id): void
    {
        $this->execute('DELETE FROM users WHERE id=:id', ['id'=>$id]);
    }

    public function countAdmins(): int
    {
        return (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM users WHERE role='admin' AND is_active=1")['total'] ?? 0);
    }
}
