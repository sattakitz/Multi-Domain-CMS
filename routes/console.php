<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ตรวจสอบและเผยแพร่บทความที่ตั้งเวลาไว้โดยอัตโนมัติทุกนาที
Schedule::command('cms:publish-scheduled')->everyMinute()->withoutOverlapping();
