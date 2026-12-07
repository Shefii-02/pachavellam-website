<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// exception pages are saved one HTML file per error and never cleaned up; keep two weeks
Illuminate\Support\Facades\Schedule::call(function () {
    foreach (glob(storage_path('logs/exceptions/*.html')) ?: [] as $path) {
        if (filemtime($path) < now()->subDays(14)->timestamp) {
            @unlink($path);
        }
    }
})->daily()->name('prune-exception-pages');

// request_logs gets a row per request and the admin dashboard aggregates over it; keep 30 days.
// Deleted in small batches so a big backlog doesn't lock the table or time out.
Illuminate\Support\Facades\Schedule::call(function () {
    $cutoff = now()->subDays(30);
    do {
        $deleted = \App\Models\RequestLog::where('created_at', '<', $cutoff)->limit(10000)->delete();
    } while ($deleted > 0);
})->daily()->name('prune-request-logs')->withoutOverlapping();
