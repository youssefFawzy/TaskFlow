<?php

declare(strict_types=1);

class CalendarController extends Controller
{
    public function index(): void
    {
        $this->render('calendar/index');
    }
}
