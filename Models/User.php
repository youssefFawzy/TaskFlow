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
}
