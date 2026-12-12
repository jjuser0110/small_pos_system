<?php

namespace App\Http\Middleware;

use App\Models\ShiftClosing;
use App\Models\StaffAttendance;
use App\Support\ShiftWindow;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Staff may only be logged in on their company's domain and inside their
 * shift window (15 min before start to 15 min after end). Anyone outside
 * that is logged out and their attendance is closed as "auto".
 *
 * When the shift is over, the open shift is CLOSED like the Closing button
 * (at the shift's logout time) and its shift report is shown to print -
 * this is the backstop for a tablet that slept through the end of the shift.
 */
class CheckStaffAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if ($user && $user->isStaff()) {
            $problem = $user->staffAccessProblem($request->getHost());

            if ($problem) {
                StaffAttendance::closeStale($user);
                $open = StaffAttendance::where('user_id', $user->id)->whereNull('clock_out')->latest('id')->first();
                $open?->update(['clock_out' => now(), 'clock_out_reason' => 'auto']);

                // shift over: close the open shift so its report can be printed
                $closedShift = $user->isWithinShift() ? null : $this->closeOpenShift($user);
                $locale = $user->locale;

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                if ($locale) {
                    $request->session()->put('locale', $locale);
                }

                if ($closedShift) {
                    // shown once by shift_closing.last_slip (the id never comes from the browser)
                    $request->session()->put('closed_shift_slip', $closedShift->id);
                    if ($request->expectsJson()) {
                        return response()->json(['status' => 'error', 'message' => $problem, 'logged_out' => true,
                            'redirect' => route('shift_closing.last_slip')], 401);
                    }
                    return redirect()->route('shift_closing.last_slip');
                }

                if ($request->expectsJson()) {
                    return response()->json(['status' => 'error', 'message' => $problem, 'logged_out' => true], 401);
                }
                return redirect()->route('login')->withErrors($problem);
            }
        }

        return $next($request);
    }

    /** Close the staff member's open shift at its logout time (not later), like the Closing button. */
    private function closeOpenShift($user): ?ShiftClosing
    {
        $shift = ShiftClosing::openFor($user);
        if (!$shift) {
            return null;
        }
        $window = $shift->work_date
            ? ShiftWindow::forDate($shift->shift ?? $user->shift ?? 'AM', \Carbon\Carbon::parse($shift->work_date)->toDateString())
            : null;
        $closeAt = $window && $window->logoutAt->lessThan(now()) ? $window->logoutAt : now();
        $shift->update(['closing_time' => $closeAt]);

        return $shift;
    }
}
