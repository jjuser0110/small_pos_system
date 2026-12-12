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
// salary set now. Shifts that already have pay are left alone, unless --recount.
//   php artisan shifts:fill-pay                      (all staff)
//   php artisan shifts:fill-pay --user=12            (one staff member)
//   php artisan shifts:fill-pay --recount            (also work out again shifts that already have pay,
//                                                     with each staff member's salary set now)
Artisan::command('shifts:fill-pay {--user= : only this staff member (user id)} {--recount : also recalculate shifts that already have pay}', function () {
    $recount = (bool) $this->option('recount');
    if ($recount && !$this->confirm('Recalculate the pay of ALL closed shifts with each staff member\'s current shift salary?', true)) {
        return;
    }
    $filled = 0;
    \App\Models\ShiftClosing::with('user')
        ->whereNotNull('closing_time')
        ->when(!$recount, fn ($q) => $q->whereNull('salary_amount'))
        ->when($this->option('user'), fn ($q, $id) => $q->where('user_id', $id))
        ->orderBy('id')
        ->chunkById(200, function ($shifts) use (&$filled, $recount) {
            foreach ($shifts as $shift) {
                $filled += $shift->fillPay($recount) ? 1 : 0;
            }
        });
    $this->info(($recount ? 'Pay recalculated for ' : 'Pay worked out for ') . "$filled past shift(s).");
})->purpose('Work out pay for closed shifts (only those without pay, or all with --recount)');
