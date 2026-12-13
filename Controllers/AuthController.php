<?php

declare(strict_types=1);

class AuthController extends Controller
{
    public function login(): void
    {
        $this->render('auth/login');
    }

    public function register(): void
    {
        $this->render('auth/register');
    }
}
