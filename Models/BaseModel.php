<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

abstract class BaseModel
{
    protected PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    protected function fetchOne(string $sql, array $parameters = []): ?array
    {
        $statement = $this->executeQuery($sql, $parameters);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    protected function fetchAll(string $sql, array $parameters = []): array
    {
        return $this->executeQuery($sql, $parameters)->fetchAll();
    }

    protected function execute(string $sql, array $parameters = []): int
    {
        $statement = $this->executeQuery($sql, $parameters);

        return $statement->rowCount();
    }

    protected function lastInsertId(): int
    {
        return (int) $this->db->lastInsertId();
    }

    private function executeQuery(string $sql, array $parameters): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);

        return $statement;
    }
}
