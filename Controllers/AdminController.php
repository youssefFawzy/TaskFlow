<?php

declare(strict_types=1);

class AdminController extends Controller
{
    public function index(): void
    {
        if (!Auth::requireAdmin()) {
            return;
        }

        $this->render('admin/index');
    }
}
