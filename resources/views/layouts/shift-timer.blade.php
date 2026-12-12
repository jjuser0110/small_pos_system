{{-- Staff only: log out automatically when the shift window closes (shift end + grace),
     even if the page is left open, the tablet slept, or the tab was in the background.

     - The time left comes from the server, so a wrong PC clock does not matter.
     - It is checked against the wall clock every few seconds and whenever the page wakes up
       (a sleeping device pauses plain timers, which is why staff used to stay logged in).
     - At the end the page simply opens Home: the server sees the shift is over, logs the staff
       member out (closing attendance as "auto") and shows the login page with the reason.
       No form post, so no "Page Expired" error.
     - Any request the server answers with "logged out" also sends the page to the login. --}}
@auth
    @php $shiftWindow = Auth::user()->isStaff() ? Auth::user()->currentShiftWindow() : null; @endphp
    @if($shiftWindow)
        @php $secondsLeft = max(0, (int) now()->diffInSeconds($shiftWindow->logoutAt, false)); @endphp
        <div id="shift-ending-banner" style="display:none;position:fixed;bottom:12px;left:50%;transform:translateX(-50%);z-index:99999;background:#fff3cd;color:#664d03;border:1px solid #ffecb5;border-radius:8px;padding:8px 14px;font:14px sans-serif;box-shadow:0 4px 14px rgba(0,0,0,.15);max-width:92vw;text-align:center">
            {{ __('Your :shift shift ended at :end. You will be logged out at :logout.', [
                'shift' => $shiftWindow->shift, 'end' => $shiftWindow->end->format('H:i'), 'logout' => $shiftWindow->logoutAt->format('H:i'),
            ]) }}
        </div>
        <script>
            (function () {
                var homeUrl = @json(route('home'));
                var loginUrl = @json(route('login'));
                var graceMs = {{ (int) config('fsmart.grace_minutes') * 60 }} * 1000;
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
                    if (left <= 0) { leave(homeUrl); return; }
                    if (left <= graceMs && banner) banner.style.display = 'block';
                }

                check();
                setInterval(check, 5000);
                // a woken tablet / reopened tab checks straight away
                document.addEventListener('visibilitychange', function () { if (!document.hidden) check(); });
                window.addEventListener('focus', check);
                window.addEventListener('pageshow', check);

                // the server already logged this staff member out (shift over, wrong domain): go to the login
                if (window.fetch) {
                    var realFetch = window.fetch.bind(window);
                    window.fetch = function () {
                        return realFetch.apply(null, arguments).then(function (res) {
                            if (res.status === 401 || res.status === 419) leave(loginUrl);
                            return res;
                        });
                    };
                }
                if (window.jQuery) {
                    jQuery(document).ajaxError(function (e, xhr) {
                        if (xhr && (xhr.status === 401 || xhr.status === 419)) leave(loginUrl);
                    });
                }
            })();
        </script>
    @endif
@endauth
