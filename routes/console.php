<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::useCache('file');

Schedule::call(function (): void {
    $cache = Cache::store('file');
    $lock = $cache->lock('supabase.database-activity-check', 30);

    if (! $lock->get()) {
        return;
    }

    try {
        $nextRunAt = $cache->get('supabase.database-activity-check.next-run');

        if (is_numeric($nextRunAt) && now()->timestamp < (int) $nextRunAt) {
            return;
        }

        DB::select('select 1');

        $cache->put(
            'supabase.database-activity-check.next-run',
            now()->addDays(3)->timestamp,
            now()->addDays(4),
        );
    } finally {
        $lock->release();
    }
})->everyMinute()
    ->name('supabase.database-activity-check');
