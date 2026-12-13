<?php

declare(strict_types=1);

class TaskController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $this->render('tasks/index');
    }

    public function create(): void
    {
        Auth::requireLogin();
        $this->render('tasks/form');
    }
}
