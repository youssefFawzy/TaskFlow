<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/Models/Task.php';
require_once dirname(__DIR__) . '/Models/Reminder.php';
require_once dirname(__DIR__) . '/strategies/TaskSortStrategy.php';
require_once dirname(__DIR__) . '/strategies/SortByPriority.php';
require_once dirname(__DIR__) . '/strategies/SortByDeadline.php';
require_once dirname(__DIR__) . '/strategies/SortByCategory.php';

class TaskController extends Controller
{
    private const PRIORITIES = ['low', 'medium', 'high'];
    private const STATUSES = ['pending', 'in_progress', 'completed'];
    private const MAX_DESCRIPTION_LENGTH = 500;

    public function index(): void
    {
        if (!Auth::requireLogin()) {
            return;
        }

        if ($this->isGuest()) {
            $allTasks = $this->guestTasks();
            $categories = [];
        } else {
            $userId = $this->currentUserId();
            $model = new Task();
            $allTasks = $model->findAllForUser($userId);
            $categories = $model->categoriesForUser($userId);
        }

        $filters = $this->taskFilters();
        $tasks = $this->filterTasks($allTasks, $filters);
        $strategies = [
            'deadline' => SortByDeadline::class,
            'priority' => SortByPriority::class,
            'category' => SortByCategory::class,
        ];
        $strategyClass = $strategies[$filters['sort']];
        $tasks = (new $strategyClass())->sort($tasks, $filters['direction']);

        $this->render('tasks/index', [
            'tasks' => $tasks,
            'categories' => $categories,
            'filters' => $filters,
            'stats' => $this->taskStats($allTasks),
        ]);
    }

    public function create(): void
    {
        if (!Auth::requireLogin()) {
            return;
        }

        $this->renderForm($this->emptyTask());
    }

    public function edit(): void
    {
        if (!Auth::requireLogin()) {
            return;
        }

        $task = $this->findRequestedTask();
        if ($task === null) {
            $this->notFound();
            return;
        }

        $task['deadline_local'] = $this->deadlineForInput($task['deadline']);
        $this->renderForm($task);
    }

    public function save(): void
    {
        if (!Auth::requireLogin()) {
            return;
        }
        if (!$this->verifyPost()) {
            return;
        }

        $taskId = $this->postedTaskId();
        $userId = $this->isGuest() ? null : $this->currentUserId();
        $task = $taskId === null
            ? $this->emptyTask()
            : ($this->isGuest()
                ? $this->findGuestTask($taskId)
                : (new Task())->findForUser($taskId, (int) $userId));
        if ($taskId !== null && $task === null) {
            $this->notFound();
            return;
        }

        [$data, $error] = $this->validatedTaskData();
        if ($error !== null) {
            $this->renderForm(array_merge($task ?? $this->emptyTask(), $this->formValues(), [
                'deadline_local' => (string) ($_POST['deadline'] ?? ''),
                'form_error' => $error,
            ]));
            return;
        }

        if ($this->isGuest()) {
            $this->saveGuestTask($taskId, $data, $task);
        } else {
            $connection = Database::getInstance()->getConnection();
            $model = new Task();
            $connection->beginTransaction();
            try {
                if ($taskId === null) {
                    $taskId = $model->createForUser((int) $userId, $data);
                } else {
                    $model->updateForUser($taskId, (int) $userId, $data);
                }

                $reminderAt = $data['status'] === 'completed' ? null : $data['remind_at'];
                (new Reminder())->replacePendingForTaskForUser($taskId, (int) $userId, $reminderAt);
                $connection->commit();
            } catch (Throwable $exception) {
                if ($connection->inTransaction()) {
                    $connection->rollBack();
                }
                throw $exception;
            }
        }

        $this->redirect(Auth::url('tasks'));
    }

    public function toggle(): void
    {
        if (!Auth::requireLogin()) {
            return;
        }
        if (!$this->verifyPost()) {
            return;
        }

        $taskId = $this->postedTaskId();
        if ($taskId !== null) {
            if ($this->isGuest()) {
                $this->toggleGuestTask($taskId);
            } else {
                $tasks = new Task();
                $tasks->toggleCompletionForUser($taskId, $this->currentUserId());
                $updatedTask = $tasks->findForUser($taskId, $this->currentUserId());
                if (($updatedTask['status'] ?? null) === 'completed') {
                    (new Reminder())->deletePendingForTaskForUser($taskId, $this->currentUserId());
                }
            }
        }

        $this->redirect(Auth::url('tasks'));
    }

    public function delete(): void
    {
        if (!Auth::requireLogin()) {
            return;
        }
        if (!$this->verifyPost()) {
            return;
        }

        $taskId = $this->postedTaskId();
        if ($taskId !== null) {
            if ($this->isGuest()) {
                $this->deleteGuestTask($taskId);
            } else {
                (new Task())->deleteForUser($taskId, $this->currentUserId());
            }
        }

        $this->redirect(Auth::url('tasks'));
    }

    private function renderForm(array $task): void
    {
        $isGuest = $this->isGuest();
        $reminderAt = is_string($task['remind_at'] ?? null) ? $task['remind_at'] : '';
        $reminder = null;
        if ($reminderAt === '' && !$isGuest && !empty($task['id'])) {
            $reminder = (new Reminder())->findPendingForTaskForUser((int) $task['id'], $this->currentUserId());
        }
        if ($reminder !== null) {
            $reminderAt = $this->deadlineForInput($reminder['remind_at']);
        }

        $this->render('tasks/form', [
            'task' => $task,
            'categories' => $this->isGuest() ? [] : (new Task())->categoriesForUser($this->currentUserId()),
            'reminderAt' => $reminderAt,
            'isGuest' => $isGuest,
            'isEditing' => !empty($task['id']),
        ]);
    }

    private function emptyTask(): array
    {
        return [
            'id' => null,
            'title' => '',
            'description' => '',
            'priority' => 'medium',
            'status' => 'pending',
            'category_id' => null,
            'deadline_local' => '',
            'remind_at' => '',
        ];
    }

    private function formValues(): array
    {
        return [
            'title' => is_string($_POST['title'] ?? null) ? $_POST['title'] : '',
            'description' => is_string($_POST['description'] ?? null) ? $_POST['description'] : '',
            'priority' => is_string($_POST['priority'] ?? null) ? $_POST['priority'] : 'medium',
            'status' => is_string($_POST['status'] ?? null) ? $_POST['status'] : 'pending',
            'category_id' => is_string($_POST['category_id'] ?? null) ? $_POST['category_id'] : '',
            'remind_at' => is_string($_POST['remind_at'] ?? null) ? $_POST['remind_at'] : '',
        ];
    }

    private function validatedTaskData(): array
    {
        $title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
        $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
        $priority = is_string($_POST['priority'] ?? null) ? $_POST['priority'] : '';
        $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
        $deadlineInput = is_string($_POST['deadline'] ?? null) ? $_POST['deadline'] : '';
        $reminderInput = is_string($_POST['remind_at'] ?? null) ? trim($_POST['remind_at']) : '';
        $categoryRaw = $_POST['category_id'] ?? '';

        if ($title === '' || $this->characterLength($title) > 255) {
            return [null, 'Enter a task title between 1 and 255 characters.'];
        }
        if ($description !== '' && $this->characterLength($description) > self::MAX_DESCRIPTION_LENGTH) {
            return [null, 'Description cannot exceed 500 characters.'];
        }
        if (!in_array($priority, self::PRIORITIES, true)) {
            return [null, 'Choose a valid task priority.'];
        }
        if (!in_array($status, self::STATUSES, true)) {
            return [null, 'Choose a valid task status.'];
        }

        $deadline = $this->parseDeadline($deadlineInput);
        if ($deadline === null) {
            return [null, 'Choose a valid deadline date and time.'];
        }

        $remindAt = null;
        if ($reminderInput !== '') {
            $remindAt = $this->parseDeadline($reminderInput);
            if ($remindAt === null) {
                return [null, 'Choose a valid reminder date and time.'];
            }
            if ($remindAt > $deadline) {
                return [null, 'The reminder must be scheduled at or before the task deadline.'];
            }
            if ($this->isGuest()) {
                return [null, 'Sign in to set persistent task reminders.'];
            }
        }

        $categoryId = null;
        if ($categoryRaw !== '') {
            if (!is_string($categoryRaw) || !ctype_digit($categoryRaw) || (int) $categoryRaw < 1) {
                return [null, 'Choose a valid category.'];
            }
            $categoryId = (int) $categoryRaw;
            if ($this->isGuest() || !(new Task())->categoryBelongsToUser($categoryId, $this->currentUserId())) {
                return [null, 'That category is not available to your account.'];
            }
        }

        return [[
            'title' => $title,
            'description' => $description === '' ? null : $description,
            'priority' => $priority,
            'status' => $status,
            'category_id' => $categoryId,
            'deadline' => $deadline,
            'remind_at' => $remindAt,
        ], null];
    }

    private function parseDeadline(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        return $date->format('Y-m-d H:i:s');
    }

    private function deadlineForInput(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        try {
            return (new DateTimeImmutable($value))->format('Y-m-d\TH:i');
        } catch (Exception) {
            return '';
        }
    }

    private function findRequestedTask(): ?array
    {
        $rawId = $_GET['id'] ?? null;
        if (!is_string($rawId) || !ctype_digit($rawId) || (int) $rawId < 1) {
            return null;
        }

        return $this->isGuest()
            ? $this->findGuestTask((int) $rawId)
            : (new Task())->findForUser((int) $rawId, $this->currentUserId());
    }

    private function taskFilters(): array
    {
        $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        if (strlen($query) > 200) {
            $query = substr($query, 0, 200);
        }

        $category = is_string($_GET['category'] ?? null) ? $_GET['category'] : 'all';
        if ($category !== 'all' && (!ctype_digit($category) || (int) $category < 1)) {
            $category = 'all';
        }

        $priority = is_string($_GET['priority'] ?? null) ? $_GET['priority'] : 'all';
        if ($priority !== 'all' && !in_array($priority, self::PRIORITIES, true)) {
            $priority = 'all';
        }

        $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : 'all';
        if ($status !== 'all' && $status !== 'overdue' && !in_array($status, self::STATUSES, true)) {
            $status = 'all';
        }

        $sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'deadline';
        if (!in_array($sort, ['deadline', 'priority', 'category'], true)) {
            $sort = 'deadline';
        }

        $direction = ($_GET['direction'] ?? null) === 'desc' ? 'desc' : 'asc';

        return [
            'q' => $query,
            'category' => $category,
            'priority' => $priority,
            'status' => $status,
            'sort' => $sort,
            'direction' => $direction,
        ];
    }

    private function filterTasks(array $tasks, array $filters): array
    {
        $query = strtolower($filters['q']);

        return array_values(array_filter($tasks, function (array $task) use ($filters, $query): bool {
            if ($query !== '') {
                $searchable = strtolower((string) ($task['title'] ?? '') . ' ' . (string) ($task['description'] ?? ''));
                if (strpos($searchable, $query) === false) {
                    return false;
                }
            }
            if ($filters['category'] !== 'all' &&
                (string) ($task['category_id'] ?? '') !== $filters['category']) {
                return false;
            }
            if ($filters['priority'] !== 'all' && ($task['priority'] ?? '') !== $filters['priority']) {
                return false;
            }
            if ($filters['status'] === 'overdue') {
                return $this->isTaskOverdue($task);
            }
            return $filters['status'] === 'all' || ($task['status'] ?? '') === $filters['status'];
        }));
    }

    private function isTaskOverdue(array $task): bool
    {
        if (empty($task['deadline']) || ($task['status'] ?? '') === 'completed') {
            return false;
        }

        try {
            return new DateTimeImmutable((string) $task['deadline']) < new DateTimeImmutable();
        } catch (Exception) {
            return false;
        }
    }

    private function taskStats(array $tasks): array
    {
        $completed = 0;
        $pending = 0;
        $overdue = 0;
        foreach ($tasks as $task) {
            if (($task['status'] ?? '') === 'completed') {
                $completed++;
            } elseif (($task['status'] ?? '') === 'pending') {
                $pending++;
            }
            if ($this->isTaskOverdue($task)) {
                $overdue++;
            }
        }

        return [
            'total' => count($tasks),
            'completed' => $completed,
            'pending' => $pending,
            'overdue' => $overdue,
        ];
    }

    private function postedTaskId(): ?int
    {
        $rawId = $_POST['id'] ?? null;
        if (!is_string($rawId) || !ctype_digit($rawId) || (int) $rawId < 1) {
            return null;
        }

        return (int) $rawId;
    }

    private function verifyPost(): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !Auth::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->render('errors/403');
            return false;
        }

        return true;
    }

    private function currentUserId(): int
    {
        return (int) (Auth::currentUser()['id'] ?? 0);
    }

    private function isGuest(): bool
    {
        return (Auth::currentUser()['isGuest'] ?? false) === true;
    }

    private function guestTasks(): array
    {
        $tasks = $_SESSION['_taskflow_guest_tasks'] ?? [];
        return is_array($tasks) ? $tasks : [];
    }

    private function findGuestTask(int $id): ?array
    {
        foreach ($this->guestTasks() as $task) {
            if (is_array($task) && (int) ($task['id'] ?? 0) === $id) {
                return $task;
            }
        }

        return null;
    }

    private function saveGuestTask(?int $id, array $data, array $existingTask): void
    {
        $tasks = $this->guestTasks();
        $now = date('Y-m-d H:i:s');
        if ($id === null) {
            $ids = array_map(static fn (array $task): int => (int) ($task['id'] ?? 0), array_filter($tasks, 'is_array'));
            $id = $ids === [] ? 1 : max($ids) + 1;
            $existingTask = [
                'id' => $id,
                'user_id' => 'guest',
                'created_at' => $now,
                'completed_at' => null,
            ];
        }

        $task = array_merge($existingTask, $data, [
            'id' => $id,
            'user_id' => 'guest',
            'updated_at' => $now,
            'completed_at' => $data['status'] === 'completed'
                ? ($existingTask['completed_at'] ?? $now)
                : null,
            'category_name' => null,
            'category_color' => null,
            'category_icon' => null,
        ]);

        $tasks = array_values(array_filter($tasks, static fn ($item): bool =>
            !is_array($item) || (int) ($item['id'] ?? 0) !== $id
        ));
        $tasks[] = $task;
        $_SESSION['_taskflow_guest_tasks'] = $tasks;
    }

    private function toggleGuestTask(int $id): void
    {
        $tasks = $this->guestTasks();
        foreach ($tasks as &$task) {
            if (!is_array($task) || (int) ($task['id'] ?? 0) !== $id) {
                continue;
            }

            $completed = ($task['status'] ?? 'pending') !== 'completed';
            $task['status'] = $completed ? 'completed' : 'pending';
            $task['completed_at'] = $completed ? date('Y-m-d H:i:s') : null;
            $task['updated_at'] = date('Y-m-d H:i:s');
            break;
        }
        unset($task);
        $_SESSION['_taskflow_guest_tasks'] = $tasks;
    }

    private function deleteGuestTask(int $id): void
    {
        $_SESSION['_taskflow_guest_tasks'] = array_values(array_filter(
            $this->guestTasks(),
            static fn ($task): bool => !is_array($task) || (int) ($task['id'] ?? 0) !== $id
        ));
    }

    private function characterLength(string $value): int
    {
        $length = preg_match_all('/./us', $value);
        return $length === false ? PHP_INT_MAX : $length;
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->render('errors/404');
    }
}
