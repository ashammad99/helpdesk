<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tickets:auto-close')->dailyAt('02:00')->withoutOverlapping();
