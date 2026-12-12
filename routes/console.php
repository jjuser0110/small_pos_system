<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Shifts that closed before their staff had a shift salary: work out their pay with the
// salary set now. Shifts that already have pay are never changed.
//   php artisan shifts:fill-pay            (all staff)
//   php artisan shifts:fill-pay --user=12  (one staff member)
Artisan::command('shifts:fill-pay {--user= : only this staff member (user id)}', function () {
    $filled = 0;
    \App\Models\ShiftClosing::with('user')
        ->whereNotNull('closing_time')->whereNull('salary_amount')
        ->when($this->option('user'), fn ($q, $id) => $q->where('user_id', $id))
        ->orderBy('id')
        ->chunkById(200, function ($shifts) use (&$filled) {
            foreach ($shifts as $shift) {
                $filled += $shift->fillPay() ? 1 : 0;
            }
        });
    $this->info("Pay worked out for $filled past shift(s).");
})->purpose('Work out pay for closed shifts that have none, using the staff shift salary');
