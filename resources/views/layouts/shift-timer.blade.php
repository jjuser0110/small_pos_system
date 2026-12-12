{{-- Staff only: at the end of the shift window (shift end + grace) the shift is CLOSED like the
     Closing button: the shift report prints, then "All done" opens the login.

     - The time left comes from the server, so a wrong PC clock does not matter.
     - It is checked against the wall clock every few seconds and whenever the page wakes up
       (a sleeping device pauses plain timers).
     - About a minute before the logout time the page opens Closing by itself (it must still be
       inside the shift window to close it). During the grace period a banner offers to close now.
     - If the page was asleep / closed past the end, the server closes the shift on the next
       request and shows the report instead (see CheckStaffAccess); any request the server answers
       with "logged out" goes there too. --}}
@auth
    @php $shiftWindow = Auth::user()->isStaff() ? Auth::user()->currentShiftWindow() : null; @endphp
    @if($shiftWindow)
        @php $secondsLeft = max(0, (int) now()->diffInSeconds($shiftWindow->logoutAt, false)); @endphp
        <div id="shift-ending-banner" style="display:none;position:fixed;bottom:12px;left:50%;transform:translateX(-50%);z-index:99999;background:#fff3cd;color:#664d03;border:1px solid #ffecb5;border-radius:10px;padding:10px 14px;font:14px 'Segoe UI',sans-serif;box-shadow:0 4px 14px rgba(0,0,0,.15);max-width:92vw;text-align:center">
            {{ __('Your :shift shift ended at :end. At :logout the shift closes and the shift report prints.', [
                'shift' => $shiftWindow->shift, 'end' => $shiftWindow->end->format('H:i'), 'logout' => $shiftWindow->logoutAt->format('H:i'),
            ]) }}
            <a href="{{ route('shift_closing') }}" style="display:inline-block;margin:6px 0 0 8px;padding:6px 12px;border-radius:8px;background:#16a34a;color:#fff;font-weight:700;text-decoration:none">
                {{ __('Close shift & print now') }}
            </a>
        </div>
        <script>
            (function () {
                var closeUrl = @json(route('shift_closing'));
                var lastSlipUrl = @json(route('shift_closing.last_slip'));
                var graceMs = {{ (int) config('fsmart.grace_minutes') * 60 }} * 1000;
                var earlyMs = 60 * 1000;   // close a minute early, while still inside the shift window
                // deadline on this device's clock, measured from the server's "seconds left"
                var deadline = Date.now() + {{ $secondsLeft }} * 1000;
                var banner = document.getElementById('shift-ending-banner');
                var leaving = false;

                function leave(url) {
                    if (leaving) return;
                    leaving = true;
                    window.location.replace(url);
                }
                function check() {
                    var left = deadline - Date.now();
                    if (left <= earlyMs) { leave(closeUrl); return; }
                    if (left <= graceMs && banner) banner.style.display = 'block';
                }

                check();
                setInterval(check, 5000);
                // a woken tablet / reopened tab checks straight away
                document.addEventListener('visibilitychange', function () { if (!document.hidden) check(); });
                window.addEventListener('focus', check);
                window.addEventListener('pageshow', check);

                // the server already ended this session (shift over, wrong domain): show the report if a shift was closed
                if (window.fetch) {
                    var realFetch = window.fetch.bind(window);
                    window.fetch = function () {
                        return realFetch.apply(null, arguments).then(function (res) {
                            if (res.status === 401 || res.status === 419) leave(lastSlipUrl);
                            return res;
                        });
                    };
                }
                if (window.jQuery) {
                    jQuery(document).ajaxError(function (e, xhr) {
                        if (xhr && (xhr.status === 401 || xhr.status === 419)) leave(lastSlipUrl);
                    });
                }
            })();
        </script>
    @endif
@endauth
