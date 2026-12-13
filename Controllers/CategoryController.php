<?php

declare(strict_types=1);

class CategoryController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $this->render('categories/index');
    }
}
