<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('invoices:generate')->monthlyOn(1, '06:00');
Schedule::command('invoices:apply-late-fees')->dailyAt('07:00');
Schedule::command('invoices:send-reminders')->weeklyOn(1, '09:00');
Schedule::command('emergencies:escalate')->everyFiveMinutes();
