<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('wa:send-reminders')
    ->everyMinute()
    ->timezone('Asia/Makassar');