<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/Models/Category.php';

class AdminController extends Controller
{
    public function index(): void
    {
        if (!Auth::requireAdmin()) {
            return;
        }

        $user = Auth::currentUser();
        $categories = (new Category())->findVisibleTo((int) $user['id'], true);
        $this->render('admin/index', ['categories' => $categories]);
    }
}
