<!DOCTYPE html>

<html
  lang="{{ \App\Support\Preferences::htmlLang() }}"
  class="{{ \App\Support\Preferences::dark() ? 'dark-style' : 'light-style' }} layout-wide customizer-hide"
  dir="ltr"
  data-theme="theme-default"
  data-assets-path="../../assets/"
  data-template="vertical-menu-template">
  <head>
    <meta charset="utf-8" />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1.0" />

    <title>FsMart</title>

    <meta name="description" content="" />

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/logo-fsmart.svg') }}?v=2" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
    href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&family=Rubik:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap"
    rel="stylesheet" />

    <!-- Icons -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/boxicons.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/fontawesome.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/flag-icons.css') }}" />

    <!-- Core CSS -->
    @php $themeSuffix = \App\Support\Preferences::dark() ? '-dark' : ''; @endphp
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/rtl/core' . $themeSuffix . '.css') }}?v=3" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/rtl/theme-default' . $themeSuffix . '.css') }}?v=3" />
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}" />

    <!-- Vendors CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/typeahead-js/typeahead.css') }}" />
    <!-- Vendor -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/@form-validation/umd/styles/index.min.css') }}" />

    <!-- Page CSS -->
    <!-- Page -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" />
    <link rel="stylesheet" href="{{ asset('assets/css/fsmart.css') }}?v={{ filemtime(public_path('assets/css/fsmart.css')) }}" />
    <script>
      var assetsPath = "{{ asset('assets/') }}/";
      var templateName = "frest";
      var config = { enableMenuLocalStorage: true };
    </script>
    <!-- Helpers -->
    <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/template-customizer.js') }}"></script>
  </head>

  <body>
    <div class="fs-auth">
      {{-- left: brand panel (desktop and tablet landscape) --}}
      <aside class="fs-auth-hero">
        <div>
          <span class="fs-auth-logo"><img src="{{ \App\Models\Company::currentLogoUrl() }}" alt="FsMart" /></span>
        </div>
        <div>
          <h1>{{ __('Sell faster. Know your stock. See your profit.') }}</h1>
          <p class="lead">{{ __('One simple system for your counters, stock and reports, across every branch and company.') }}</p>
          <ul class="fs-auth-features">
            <li><i class="bx bx-barcode-reader"></i> {{ __('Quick counter with barcode scanning') }}</li>
            <li><i class="bx bx-package"></i> {{ __('Stock, transfers and expiry dates') }}</li>
            <li><i class="bx bx-line-chart"></i> {{ __('Shift reports and profit at a glance') }}</li>
          </ul>
        </div>
        <small>© 2026 {{ __('made with ❤️ by') }} FsMart</small>
      </aside>

      {{-- right: sign in --}}
      <main class="fs-auth-panel">
        <div class="fs-auth-top">
          <a href="{{ route('home') }}" class="fs-auth-mobile-logo"><img src="{{ \App\Models\Company::currentLogoUrl() }}" alt="FsMart" /></a>
          @include('layouts.pref-switch', ['variant' => 'plain'])
        </div>

        <div class="fs-auth-form">
          {{-- the address this login page was opened on, e.g. "Welcome to mixo.my" (www. left out) --}}
          @php $site = preg_replace('/^www\./i', '', request()->getHost()); @endphp
          {{-- the domain is escaped; only the highlight span is HTML --}}
          <h2 class="fs-welcome-title">{!! __('Welcome to :site', ['site' => '<span class="fs-site">' . e($site) . '</span>']) !!} 👋</h2>
          <p class="subtitle">{{ __('Sign in to your account to continue.') }}</p>

          @if ($errors->any())
            <div class="alert alert-danger" id="error-alert">
              @foreach ($errors->all() as $error)
                <div>{{ __($error) }}</div>
              @endforeach
            </div>
          @endif

          <form action="{{ route('login') }}" method="POST" onsubmit="this.querySelector('button[type=submit]').disabled = true">
            @csrf
            <div class="mb-3">
              <label for="username" class="form-label">{{ __('Username') }}</label>
              <div class="input-group">
                <span class="input-group-text"><i class="bx bx-user"></i></span>
                <input type="text" class="form-control" id="username" name="username" value="{{ old('username') }}"
                       placeholder="{{ __('Enter your username') }}" autocomplete="username" autocapitalize="none" autofocus required />
              </div>
            </div>
            <div class="mb-4">
              <label class="form-label" for="password">{{ __('Password') }}</label>
              <div class="input-group input-group-merge">
                <span class="input-group-text"><i class="bx bx-lock-alt"></i></span>
                <input type="password" id="password" class="form-control" name="password" autocomplete="current-password"
                       placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" aria-describedby="password" required />
                <span class="input-group-text cursor-pointer" id="togglePassword" role="button" title="{{ __('Show password') }}"><i class="bx bx-hide"></i></span>
              </div>
            </div>
            <button class="btn btn-primary w-100" type="submit">{{ __('Sign in') }} <i class="bx bx-right-arrow-alt ms-1"></i></button>
          </form>
        </div>

        <div class="fs-auth-foot d-lg-none">© 2026 {{ __('made with ❤️ by') }} FsMart</div>
      </main>
    </div>

    <!-- Core JS -->
    <!-- build:js assets/vendor/js/core.js -->

    <script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/hammer/hammer.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/i18n/i18n.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/typeahead-js/typeahead.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/menu.js') }}"></script>

    <!-- endbuild -->

    <!-- Vendors JS -->
    <script src="{{ asset('assets/vendor/libs/@form-validation/umd/bundle/popular.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/@form-validation/umd/plugin-bootstrap5/index.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/@form-validation/umd/plugin-auto-focus/index.min.js') }}"></script>

    <!-- Main JS -->
    <script src="{{ asset('assets/js/main.js') }}"></script>

    <!-- Page JS -->
    <script>
      // show / hide the password
      document.getElementById('togglePassword').addEventListener('click', function () {
        var input = document.getElementById('password');
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        this.querySelector('i').className = show ? 'bx bx-show' : 'bx bx-hide';
      });
    </script>
  </body>
</html>

