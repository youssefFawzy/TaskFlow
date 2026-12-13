<?php

declare(strict_types=1);

class CalendarController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $this->render('calendar/index');
    }
}
