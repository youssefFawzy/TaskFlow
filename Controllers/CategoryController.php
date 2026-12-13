<?php

declare(strict_types=1);

class CategoryController extends Controller
{
    public function index(): void
    {
        $this->render('categories/index');
    }
}
