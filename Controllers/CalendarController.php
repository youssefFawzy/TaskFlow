<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/Models/Task.php';

class CalendarController extends Controller
{
    public function index(): void
    {
        if (!Auth::requireLogin()) {
            return;
        }

        $this->render('calendar/index');
    }

    public function tasks(): void
    {
        if (!Auth::requireLogin()) {
            return;
        }

        [$start, $endExclusive] = $this->validatedRange();
        if ($start === null || $endExclusive === null) {
            $this->json(['error' => 'Choose a valid date range of up to 62 days.'], 422);
            return;
        }

        $user = Auth::currentUser();
        if ($user !== null && !empty($user['isGuest'])) {
            $tasks = array_values(array_filter(
                $_SESSION['_taskflow_guest_tasks'] ?? [],
                static function ($task) use ($start, $endExclusive): bool {
                    if (!is_array($task) || empty($task['deadline'])) {
                        return false;
                    }
                    $deadline = (string) $task['deadline'];
                    return $deadline >= $start && $deadline < $endExclusive;
                }
            ));
        } else {
            $tasks = (new Task())->findByDeadlineRangeForUser(
                (int) ($user['id'] ?? 0),
                $start,
                $endExclusive
            );
        }

        $this->json(['tasks' => $tasks]);
    }

    private function validatedRange(): array
    {
        $startValue = $_GET['start'] ?? null;
        $endValue = $_GET['end'] ?? null;
        if (!is_string($startValue) || !is_string($endValue)) {
            return [null, null];
        }

        $start = $this->parseDate($startValue);
        $end = $this->parseDate($endValue);
        if ($start === null || $end === null || $end < $start || $start->diff($end)->days > 62) {
            return [null, null];
        }

        return [
            $start->format('Y-m-d 00:00:00'),
            $end->modify('+1 day')->format('Y-m-d 00:00:00'),
        ];
    }

    private function parseDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || $date->format('Y-m-d') !== $value ||
            ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        return $date;
    }

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    }
}
