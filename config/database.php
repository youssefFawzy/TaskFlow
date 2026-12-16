<?php

declare(strict_types=1);

$environmentFile = dirname(__DIR__) . '/.env';
if (is_file($environmentFile)) {
    $environmentLines = file($environmentFile, FILE_IGNORE_NEW_LINES);
    if ($environmentLines === false) {
        throw new RuntimeException('Unable to read the project .env file.');
    }

    foreach ($environmentLines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }

        $separator = strpos($line, '=');
        if ($separator === false) {
            throw new RuntimeException('Invalid .env entry: expected KEY=value.');
        }

        $name = trim(substr($line, 0, $separator));
        $value = trim(substr($line, $separator + 1));
        if (!preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $name)) {
            throw new RuntimeException('Invalid .env entry name.');
        }

        if (
            strlen($value) >= 2
            && (($value[0] === '"' && substr($value, -1) === '"')
                || ($value[0] === "'" && substr($value, -1) === "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        if (getenv($name) === false) {
            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
        }
    }
}

$applicationTimezone = getenv('APP_TIMEZONE');
$applicationTimezone = is_string($applicationTimezone) && $applicationTimezone !== ''
    ? $applicationTimezone
    : 'Africa/Cairo';
if (!date_default_timezone_set($applicationTimezone)) {
    date_default_timezone_set('Africa/Cairo');
}

final class Database
{
    private static ?self $instance = null;
    private PDO $connection;

    private function __construct()
    {
        $host = getenv('DB_HOST') ?: 'localhost';
        $port = getenv('DB_PORT') ?: '3306';
        $database = getenv('DB_DATABASE') ?: 'taskflow';
        $username = getenv('DB_USERNAME') ?: 'root';
        $password = getenv('DB_PASSWORD') ?: '';
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );

        $this->connection = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $timezoneOffset = (new DateTimeImmutable())->format('P');
        $this->connection->exec('SET time_zone = ' . $this->connection->quote($timezoneOffset));
    }

    private function __clone()
    {
    }

    public function __wakeup(): void
    {
        throw new LogicException('The database connection cannot be unserialized.');
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }
}
