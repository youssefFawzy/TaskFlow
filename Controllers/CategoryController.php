<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/Models/Category.php';

class CategoryController extends Controller
{
    public function index(): void
    {
        if (!Auth::requireLogin(false)) {
            return;
        }

        $user = Auth::currentUser();
        $categories = (new Category())->findVisibleTo(
            (int) $user['id'],
            $user['role'] === 'admin'
        );
        $this->render('categories/index', ['categories' => $categories]);
    }

    public function create(): void
    {
        if (!$this->authorizeWrite()) {
            return;
        }

        [$name, $icon, $color, $error] = $this->validatedFields();
        if ($error !== null) {
            $this->json(['error' => $error], 422);
            return;
        }

        $user = Auth::currentUser();
        $userId = (int) $user['id'];
        $model = new Category();
        if ($model->nameExistsForUser($name, $userId)) {
            $this->json(['error' => 'A category with that name already exists for your account.'], 409);
            return;
        }

        try {
            $id = $model->createForUser($userId, $name, $icon, $color);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $this->json(['error' => 'A category with that name already exists for your account.'], 409);
                return;
            }
            error_log('TaskFlow category creation error: ' . $exception->getMessage());
            $this->json(['error' => 'The category could not be saved. Please try again.'], 503);
            return;
        }

        $this->json(['success' => true, 'id' => $id, 'message' => 'Category created.']);
    }

    public function update(): void
    {
        if (!$this->authorizeWrite()) {
            return;
        }

        $id = $this->postedId();
        $model = new Category();
        $category = $id === null ? null : $model->findById($id);
        $user = Auth::currentUser();
        if ($category === null || !$this->canManage($category, $user)) {
            $this->json(['error' => 'Category not found.'], 404);
            return;
        }

        [$name, $icon, $color, $error] = $this->validatedFields();
        if ($error !== null) {
            $this->json(['error' => $error], 422);
            return;
        }
        if ($model->nameExistsForUser($name, (int) $category['user_id'], $id)) {
            $this->json(['error' => 'A category with that name already exists for its owner.'], 409);
            return;
        }

        try {
            $model->update($id, $name, $icon, $color);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $this->json(['error' => 'A category with that name already exists for its owner.'], 409);
                return;
            }
            error_log('TaskFlow category update error: ' . $exception->getMessage());
            $this->json(['error' => 'The category could not be updated. Please try again.'], 503);
            return;
        }

        $this->json(['success' => true, 'message' => 'Category updated.']);
    }

    public function delete(): void
    {
        if (!$this->authorizeWrite()) {
            return;
        }

        $id = $this->postedId();
        $model = new Category();
        $category = $id === null ? null : $model->findById($id);
        if ($category === null || !$this->canManage($category, Auth::currentUser())) {
            $this->json(['error' => 'Category not found.'], 404);
            return;
        }

        $model->delete($id);
        $this->json(['success' => true, 'message' => 'Category deleted.']);
    }

    private function authorizeWrite(): bool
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

    private function validatedFields(): array
    {
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $icon = is_string($_POST['icon'] ?? null) ? trim($_POST['icon']) : '';
        $color = is_string($_POST['color'] ?? null) ? $_POST['color'] : '';
        $nameLength = preg_match_all('/./us', $name);
        $iconLength = preg_match_all('/./us', $icon);

        if ($name === '' || $nameLength === false || $nameLength > 100) {
            return [null, null, null, 'Category name must be between 1 and 100 characters.'];
        }
        if ($iconLength === false || $iconLength > 50) {
            return [null, null, null, 'Category icon must be 50 characters or fewer.'];
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            return [null, null, null, 'Choose a valid category color.'];
        }

        return [$name, $icon === '' ? '✨' : $icon, $color, null];
    }

    private function postedId(): ?int
    {
        $rawId = $_POST['id'] ?? null;
        if (!is_string($rawId) || !ctype_digit($rawId) || (int) $rawId < 1) {
            return null;
        }

        return (int) $rawId;
    }

    private function canManage(array $category, ?array $user): bool
    {
        if ($user === null || !empty($user['isGuest'])) {
            return false;
        }

        return $user['role'] === 'admin' || (int) $category['user_id'] === (int) $user['id'];
    }

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    }
}
