<?php
use Illuminate\Support\Facades\Schedule;
Schedule::command('cpnz:expire')->everyMinute()->withoutOverlapping();
