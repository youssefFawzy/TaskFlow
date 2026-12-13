<?php

declare(strict_types=1);

class TaskController extends Controller
{
    public function index(): void
    {
        $this->render('tasks/index');
    }

    public function create(): void
    {
        $this->render('tasks/form');
    }
}
