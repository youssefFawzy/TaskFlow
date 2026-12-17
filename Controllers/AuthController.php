<?php

declare(strict_types=1);

class AuthController extends Controller
{
    public function login(): void
    {
        $user = Auth::currentUser();
        if ($user !== null && empty($user['isGuest'])) {
            $this->redirect(Auth::url($user['role'] === 'admin' ? 'admin' : 'tasks'));
        }

        $this->render('auth/login', [
            'email' => $this->rememberedEmail(),
            'rememberedEmail' => $this->rememberedEmail(),
            'redirect' => $this->requestedRedirectPath($_GET['redirect'] ?? null) ?? '',
        ]);
    }

    public function register(): void
    {
        $user = Auth::currentUser();
        if ($user !== null && empty($user['isGuest'])) {
            $this->redirect(Auth::url($user['role'] === 'admin' ? 'admin' : 'tasks'));
        }

        $this->render('auth/register', [
            'redirect' => $this->requestedRedirectPath($_GET['redirect'] ?? null) ?? '',
        ]);
    }

    public function authenticate(): void
    {
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->renderLoginError('Your session expired. Please try again.', '', false);
            return;
        }

        $validator = new Validator();
        $email = $validator->email($_POST['email'] ?? null);
        $password = $validator->requiredString(
            $_POST['password'] ?? null,
            'Password',
            1,
            128,
            false
        );

        if ($validator->hasErrors()) {
            http_response_code(422);
            $emailInput = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
            $this->renderLoginError($validator->firstError(), $emailInput, isset($_POST['remember']));
            return;
        }

        try {
            $user = (new User())->findByEmail($email);
        } catch (PDOException $exception) {
            error_log('TaskFlow login database error: ' . $exception->getMessage());
            http_response_code(503);
            $this->renderLoginError(
                'The database is unavailable. Start MySQL and try again.',
                $email,
                isset($_POST['remember'])
            );
            return;
        }

        if ($user === null || !(bool) $user['is_active'] ||
            !password_verify($password, $user['password'])) {
            http_response_code(422);
            $this->renderLoginError('The email or password is incorrect.', $email, isset($_POST['remember']));
            return;
        }

        Auth::login((int) $user['id'], $user['role']);
        $this->rememberEmail($email, isset($_POST['remember']));
        $destination = $this->requestedRedirectPath($_POST['redirect'] ?? null);
        if ($destination === 'admin' && $user['role'] !== 'admin') {
            $destination = null;
        }

        $destination ??= $user['role'] === 'admin' ? 'admin' : 'tasks';
        $this->redirect(Auth::url($destination));
    }

    public function createAccount(): void
    {
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->renderRegisterError('Your session expired. Please try again.');
            return;
        }

        $validator = new Validator();
        $name = $validator->requiredString($_POST['name'] ?? null, 'Name', 2, 100);
        $email = $validator->email($_POST['email'] ?? null);
        $password = $validator->password($_POST['password'] ?? null);
        $validator->mustMatch(
            $password,
            $_POST['confirm'] ?? null,
            'Password and confirmation'
        );

        if ($validator->hasErrors()) {
            http_response_code(422);
            $this->renderRegisterError(
                $validator->firstError(),
                is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '',
                is_string($_POST['email'] ?? null) ? trim($_POST['email']) : ''
            );
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if (!is_string($passwordHash)) {
            http_response_code(500);
            $this->renderRegisterError('The account could not be created. Please try again.');
            return;
        }

        try {
            $userId = (new User())->create($name, $email, $passwordHash);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                http_response_code(422);
                $this->renderRegisterError(
                    'An account with that email address already exists.',
                    $name,
                    $email
                );
                return;
            }

            error_log('TaskFlow registration database error: ' . $exception->getMessage());
            http_response_code(503);
            $this->renderRegisterError('The database is unavailable. Start MySQL and try again.', $name, $email);
            return;
        }

        Auth::login($userId, 'user');
        $destination = $this->requestedRedirectPath($_POST['redirect'] ?? null);
        if ($destination === 'admin') {
            $destination = null;
        }
        $this->redirect(Auth::url($destination ?? 'tasks'));
    }

    public function guest(): void
    {
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->renderLoginError('Your session expired. Please try again.', '', false);
            return;
        }

        Auth::loginAsGuest();
        $destination = $this->requestedRedirectPath($_POST['redirect'] ?? null);
        if ($destination === 'admin') {
            $destination = null;
        }
        $this->redirect(Auth::url($destination ?? 'tasks'));
    }

    public function logout(): void
    {
        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->renderLoginError('Your session expired. Please try again.', '', false);
            return;
        }

        Auth::logout();
        $this->redirect(Auth::url('login'));
    }

    private function renderLoginError(
        ?string $error,
        string $email,
        bool $remembered
    ): void {
        $this->render('auth/login', [
            'error' => $error,
            'email' => $email,
            'rememberedEmail' => $remembered ? $email : '',
            'redirect' => $this->requestedRedirectPath($_POST['redirect'] ?? $_GET['redirect'] ?? null) ?? '',
        ]);
    }

    private function renderRegisterError(
        string $error,
        string $name = '',
        string $email = ''
    ): void {
        $this->render('auth/register', [
            'error' => $error,
            'name' => $name,
            'email' => $email,
            'redirect' => $this->requestedRedirectPath($_POST['redirect'] ?? null) ?? '',
        ]);
    }

    private function rememberedEmail(): string
    {
        $email = $_COOKIE['taskflow_remembered_email'] ?? '';

        return is_string($email) ? $email : '';
    }

    private function rememberEmail(string $email, bool $remember): void
    {
        $secure = isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        setcookie('taskflow_remembered_email', $remember ? $email : '', [
            'expires' => $remember ? time() + (30 * 24 * 60 * 60) : time() - 3600,
            'path' => Auth::basePath() . '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function requestedRedirectPath(mixed $path): ?string
    {
        if (!is_string($path)) {
            return null;
        }

        $path = trim($path, '/');
        $allowedPaths = ['tasks', 'tasks/create', 'categories', 'calendar', 'profile', 'admin'];

        return in_array($path, $allowedPaths, true) ? $path : null;
    }
}
