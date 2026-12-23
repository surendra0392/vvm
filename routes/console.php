<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('content:publish-scheduled')
    ->everyMinute()
    ->withoutOverlapping(5);

Schedule::command('crm:send-follow-up-reminders')
    ->hourly()
    ->withoutOverlapping(15);
