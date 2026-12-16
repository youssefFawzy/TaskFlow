<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/Models/User.php';

final class Auth
{
    private static bool $currentUserResolved = false;
    private static ?array $currentUser = null;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');

        $secure = isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => self::basePath() . '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function currentUser(): ?array
    {
        if (self::$currentUserResolved) {
            return self::$currentUser;
        }

        self::$currentUserResolved = true;
        $userId = $_SESSION['user_id'] ?? null;
        $role = $_SESSION['role'] ?? null;

        if ($userId === 'guest' && $role === 'guest') {
            self::$currentUser = [
                'id' => 'guest',
                'name' => 'Guest User',
                'email' => '',
                'role' => 'guest',
                'isGuest' => true,
                'createdAt' => null,
            ];
            return self::$currentUser;
        }

        if (!is_numeric($userId) || !in_array($role, ['user', 'admin'], true)) {
            return null;
        }

        $user = (new User())->findById((int) $userId);
        if ($user === null || !(bool) $user['is_active']) {
            self::clearAuthentication();
            return null;
        }

        if (!in_array($user['role'], ['user', 'admin'], true)) {
            self::clearAuthentication();
            return null;
        }

        $_SESSION['role'] = $user['role'];
        self::$currentUser = [
            'id' => (string) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'isGuest' => false,
            'createdAt' => $user['created_at'],
        ];

        return self::$currentUser;
    }

    public static function login(int $userId, string $role): void
    {
        if (!in_array($role, ['user', 'admin'], true)) {
            throw new InvalidArgumentException('Unsupported account role.');
        }

        session_regenerate_id(true);
        $_SESSION = [
            'user_id' => $userId,
            'role' => $role,
        ];
        self::resetCurrentUserCache();
    }

    public static function loginAsGuest(): void
    {
        session_regenerate_id(true);
        $_SESSION = [
            'user_id' => 'guest',
            'role' => 'guest',
        ];
        self::resetCurrentUserCache();
    }

    public static function refreshSession(): void
    {
        session_regenerate_id(true);
        unset($_SESSION['_csrf_token']);
        self::resetCurrentUserCache();
    }

    public static function logout(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];
        $parameters = session_get_cookie_params();
        if (ini_get('session.use_cookies')) {
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $parameters['path'],
                'domain' => $parameters['domain'],
                'secure' => $parameters['secure'],
                'httponly' => $parameters['httponly'],
                'samesite' => $parameters['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
        self::resetCurrentUserCache();
    }

    public static function csrfToken(): string
    {
        if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(mixed $token): bool
    {
        return is_string($token)
            && isset($_SESSION['_csrf_token'])
            && is_string($_SESSION['_csrf_token'])
            && hash_equals($_SESSION['_csrf_token'], $token);
    }

    public static function requireLogin(bool $allowGuest = true): bool
    {
        $user = self::currentUser();
        if ($user === null || (!$allowGuest && $user['isGuest'])) {
            $requestedPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
            $basePath = self::basePath();
            if (is_string($requestedPath) && $basePath !== '' &&
                str_starts_with($requestedPath, $basePath . '/')) {
                $requestedPath = substr($requestedPath, strlen($basePath) + 1);
            }

            $redirect = is_string($requestedPath) ? $requestedPath : '';
            $query = $redirect !== '' ? '?redirect=' . rawurlencode($redirect) : '';
            header('Location: ' . self::url('login' . $query));
            exit;
        }

        return true;
    }

    public static function requireAdmin(): bool
    {
        if (!self::requireLogin(false)) {
            return false;
        }

        $user = self::currentUser();
        if ($user === null || $user['role'] !== 'admin') {
            http_response_code(403);
            require dirname(__DIR__) . '/Views/errors/403.php';
            return false;
        }

        return true;
    }

    public static function url(string $path): string
    {
        return self::basePath() . '/' . ltrim($path, '/');
    }

    public static function basePath(): string
    {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

        return $basePath === '.' || $basePath === '/' ? '' : $basePath;
    }

    public static function resetCurrentUserCache(): void
    {
        self::$currentUserResolved = false;
        self::$currentUser = null;
    }

    private static function clearAuthentication(): void
    {
        unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['_csrf_token']);
        session_regenerate_id(true);
        self::resetCurrentUserCache();
    }
}
