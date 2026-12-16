<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/services/ReminderService.php';
require_once dirname(__DIR__) . '/Models/Task.php';

class ReminderController extends Controller
{
    public function save(): void
    {
        if (!$this->authorizeMutation()) {
            return;
        }

        $user = Auth::currentUser();
        $taskId = $this->postedTaskId();
        $task = $taskId === null ? null : (new Task())->findForUser($taskId, (int) $user['id']);
        if ($task === null) {
            $this->json(['error' => 'Task not found.'], 404);
            return;
        }
        if ($task['status'] === 'completed') {
            $this->json(['error' => 'Completed tasks cannot have a pending reminder.'], 422);
            return;
        }

        $value = is_string($_POST['remind_at'] ?? null) ? trim($_POST['remind_at']) : '';
        $remindAt = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($remindAt === false || $remindAt->format('Y-m-d\\TH:i') !== $value ||
            ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            $this->json(['error' => 'Choose a valid reminder date and time.'], 422);
            return;
        }
        if ($task['deadline'] !== null && $remindAt > new DateTimeImmutable((string) $task['deadline'])) {
            $this->json(['error' => 'The reminder must be scheduled at or before the task deadline.'], 422);
            return;
        }

        (new Reminder())->replacePendingForTaskForUser(
            $taskId,
            (int) $user['id'],
            $remindAt->format('Y-m-d H:i:s')
        );
        $this->json(['success' => true, 'message' => 'Reminder saved.']);
    }

    public function delete(): void
    {
        if (!$this->authorizeMutation()) {
            return;
        }

        $user = Auth::currentUser();
        $taskId = $this->postedTaskId();
        if ($taskId === null || (new Task())->findForUser($taskId, (int) $user['id']) === null) {
            $this->json(['error' => 'Task not found.'], 404);
            return;
        }

        (new Reminder())->deletePendingForTaskForUser($taskId, (int) $user['id']);
        $this->json(['success' => true, 'message' => 'Reminder removed.']);
    }

    public function checkDue(): void
    {
        if (!Auth::requireLogin()) {
            return;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            $this->json(['error' => 'Your session expired. Refresh the page and try again.'], 403);
            return;
        }

        $user = Auth::currentUser();
        if ($user === null || !empty($user['isGuest'])) {
            $this->json(['reminders' => []]);
            return;
        }

        try {
            $reminders = (new ReminderService())->deliverDueForUser((int) $user['id']);
            $this->json(['reminders' => $reminders]);
        } catch (Throwable $exception) {
            error_log('TaskFlow reminder delivery error: ' . $exception->getMessage());
            $this->json(['error' => 'Reminders could not be checked.'], 503);
        }
    }

    private function authorizeMutation(): bool
    {
        if (!Auth::requireLogin(false)) {
            return false;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            $this->json(['error' => 'Your session expired. Refresh the page and try again.'], 403);
            return false;
        }

        return true;
    }

    private function postedTaskId(): ?int
    {
        $value = $_POST['task_id'] ?? null;
        if (!is_string($value) || !ctype_digit($value) || (int) $value < 1) {
            return null;
        }

        return (int) $value;
    }

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    }
}
