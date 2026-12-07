<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Otomatis lepaskan hold booking online (> 15 menit belum bayar DP) setiap menit
Schedule::call(function () {
    DB::statement('CALL sp_release_expired_online_holds()');
})->everyMinute()->name('rev-release-expired-holds');

// Otomatis akumulasi denda keterlambatan harian pada sewa overdue setiap jam
Schedule::call(function () {
    DB::statement('CALL sp_apply_daily_overdue_penalties()');
})->hourly()->name('rev-apply-overdue-penalties');

// Otomatis tandai pesanan No-Show (DP hangus & lepas stok) setelah hari pengambilan terlewat
Schedule::call(function () {
    DB::statement('CALL sp_release_no_show_bookings()');
})->hourly()->name('rev-release-no-show-bookings');
