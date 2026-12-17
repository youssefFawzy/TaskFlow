<?php

declare(strict_types=1);

class ProfileController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $user = Auth::currentUser();
        $formValues = $_SESSION['profile_form_values'] ?? [];

        $this->render('profile/index', [
            'profileUser' => $user,
            'formValues' => $formValues,
            'error' => $_SESSION['profile_error'] ?? null,
            'success' => $_SESSION['profile_success'] ?? null,
        ]);

        unset(
            $_SESSION['profile_error'],
            $_SESSION['profile_success'],
            $_SESSION['profile_form_values']
        );
    }

    public function update(): void
    {
        Auth::requireLogin(false);

        if (!Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            $this->setError('Your session expired. Please try again.');
            $this->redirect(Auth::url('profile'));
        }

        $action = $_POST['action'] ?? '';
        if ($action === 'update_profile') {
            $this->updateProfile();
            return;
        }

        if ($action === 'change_password') {
            $this->changePassword();
            return;
        }

        if ($action === 'delete_account') {
            $this->deleteAccount();
            return;
        }

        http_response_code(400);
        $this->setError('Choose a valid profile action.');
        $this->redirect(Auth::url('profile'));
    }

    private function updateProfile(): void
    {
        $user = Auth::currentUser();
        if ($user === null) {
            $this->redirect(Auth::url('login'));
        }

        $validator = new Validator();
        $name = $validator->requiredString($_POST['name'] ?? null, 'Name', 2, 100);
        $email = $validator->email($_POST['email'] ?? null);

        if ($validator->hasErrors()) {
            $_SESSION['profile_form_values'] = [
                'name' => is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '',
                'email' => is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '',
            ];
            $this->setError($validator->firstError());
            $this->redirect(Auth::url('profile'));
        }

        try {
            (new User())->updateProfile((int) $user['id'], $name, $email);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $_SESSION['profile_form_values'] = ['name' => $name, 'email' => $email];
                $this->setError('An account with that email address already exists.');
                $this->redirect(Auth::url('profile'));
            }

            error_log('TaskFlow profile update database error: ' . $exception->getMessage());
            $this->setError('Your profile could not be updated. Please try again.');
            $this->redirect(Auth::url('profile'));
        }

        unset($_SESSION['profile_form_values']);
        $_SESSION['profile_success'] = 'Your profile has been updated.';
        $this->redirect(Auth::url('profile'));
    }

    private function changePassword(): void
    {
        $user = Auth::currentUser();
        if ($user === null) {
            $this->redirect(Auth::url('login'));
        }

        $validator = new Validator();
        $currentPassword = $validator->requiredString(
            $_POST['current_password'] ?? null,
            'Current password',
            1,
            128,
            false
        );
        $newPassword = $validator->password($_POST['new_password'] ?? null);
        $validator->mustMatch(
            $newPassword,
            $_POST['confirm_password'] ?? null,
            'New password and confirmation'
        );

        if ($validator->hasErrors()) {
            $this->setError($validator->firstError());
            $this->redirect(Auth::url('profile'));
        }

        $storedUser = (new User())->findById((int) $user['id']);
        if ($storedUser === null || !password_verify($currentPassword, $storedUser['password'])) {
            $this->setError('The current password is incorrect.');
            $this->redirect(Auth::url('profile'));
        }

        if (password_verify($newPassword, $storedUser['password'])) {
            $this->setError('Choose a new password different from your current password.');
            $this->redirect(Auth::url('profile'));
        }

        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        if (!is_string($passwordHash)) {
            $this->setError('Your password could not be changed. Please try again.');
            $this->redirect(Auth::url('profile'));
        }

        try {
            (new User())->updatePassword((int) $user['id'], $passwordHash);
        } catch (PDOException $exception) {
            error_log('TaskFlow password update database error: ' . $exception->getMessage());
            $this->setError('Your password could not be changed. Please try again.');
            $this->redirect(Auth::url('profile'));
        }

        Auth::refreshSession();
        $_SESSION['profile_success'] = 'Your password has been changed.';
        $this->redirect(Auth::url('profile'));
    }

    private function deleteAccount(): void
    {
        $user = Auth::currentUser();
        if ($user === null) {
            $this->redirect(Auth::url('login'));
        }

        if ($user['role'] === 'admin') {
            $this->setError('Administrator accounts cannot be deleted from the profile page.');
            $this->redirect(Auth::url('profile'));
        }

        $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($userId === false || $userId <= 0) {
            $this->redirect(Auth::url('login'));
        }

        $validator = new Validator();
        $currentPassword = $validator->requiredString(
            $_POST['current_password'] ?? null,
            'Current password',
            1,
            128,
            false
        );

        if ($validator->hasErrors()) {
            $this->setError($validator->firstError());
            $this->redirect(Auth::url('profile'));
        }

        try {
            $model = new User();
            $storedUser = $model->findById($userId);
            if ($storedUser === null) {
                $this->redirect(Auth::url('login'));
            }

            if (!password_verify($currentPassword, $storedUser['password'])) {
                $this->setError('The current password is incorrect.');
                $this->redirect(Auth::url('profile'));
            }

            $model->deleteAccount($userId);
        } catch (PDOException $exception) {
            error_log('TaskFlow account deletion database error: ' . $exception->getMessage());
            $this->setError('Your account could not be deleted. Please try again.');
            $this->redirect(Auth::url('profile'));
        }

        Auth::logout();
        $this->redirect(Auth::url('login'));
    }

    private function setError(?string $message): void
    {
        $_SESSION['profile_error'] = $message ?? 'Please check the information and try again.';
    }
}
