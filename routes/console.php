<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('password-recovery:prune', function () {
    $cutoff = now()->subDays(config('password-recovery.retention_days'));
    DB::table('password_reset_codes')->where('expires_at', '<', $cutoff)->delete();
    DB::table('password_recovery_limits')->where('updated_at', '<', $cutoff)->delete();
    DB::table('password_recovery_events')->where('created_at', '<', now()->subDays(config('password-recovery.audit_retention_days')))->delete();
})->purpose('Elimina solicitudes de recuperación y auditorías fuera de su periodo de retención');

Schedule::command('password-recovery:prune')->daily()->withoutOverlapping();
