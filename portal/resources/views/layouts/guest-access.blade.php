<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0a2540">
    <title>@yield('title', 'Account access') | MC BioTechnical Solutions Inc.</title>
    <link rel="icon" href="{{ asset('images/brand/favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/guest-access.css'])
    @isset($slot)
        @livewireStyles
    @endisset
</head>
<body class="guest-access">
    <x-boot-skeleton variant="auth" label="Loading account access" />
    <a class="ga-skip" href="#main">Skip to content</a>

    <header class="ga-header">
        <div class="ga-container ga-header__inner">
            <a class="ga-brand" href="{{ route('home') }}" aria-label="MCBIO Service Portal home">
                <img src="{{ asset('images/brand/mcbio-logo.png') }}" alt="MC BioTechnical Solutions Inc." width="1024" height="252" fetchpriority="high">
            </a>
            <nav class="ga-header__nav" aria-label="Account links">
                @guest
                    @unless(request()->routeIs('login'))
                        <a href="{{ route('login') }}">Sign in</a>
                    @endunless
                @endguest
                <a href="{{ route('help') }}">Help &amp; Support</a>
            </nav>
        </div>
    </header>

    <main id="main" class="ga-main" tabindex="-1">
        <div class="ga-container">
            @yield('content', $slot ?? '')
        </div>
    </main>

    <footer class="ga-footer">
        <div class="ga-container ga-footer__inner">
            <span>MC BioTechnical Solutions Inc.</span>
            <nav aria-label="Footer">
                <a href="{{ route('help') }}">Help &amp; support</a>
                <a href="{{ route('password.request') }}">Forgot password</a>
            </nav>
        </div>
    </footer>

    <script>
        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!form.matches || !form.matches('form[data-single-submit]')) return;
            if (form.dataset.gaSubmitting === '1') {
                event.preventDefault();
                event.stopImmediatePropagation();
                return;
            }
            var button = form.querySelector('button[type="submit"]');
            if (!button || button.disabled) return;
            form.dataset.gaSubmitting = '1';
            button.dataset.gaLocked = '1';
            button.dataset.gaOriginalLabel = button.textContent.trim();
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            if (button.dataset.busyLabel) button.textContent = button.dataset.busyLabel;
        }, true);

        window.addEventListener('pageshow', function (event) {
            if (!event.persisted) return;
            document.querySelectorAll('form[data-ga-submitting="1"]').forEach(function (form) {
                delete form.dataset.gaSubmitting;
            });
            document.querySelectorAll('button[data-ga-locked="1"]').forEach(function (button) {
                button.disabled = false;
                button.removeAttribute('aria-busy');
                if (button.dataset.gaOriginalLabel) button.textContent = button.dataset.gaOriginalLabel;
                delete button.dataset.gaLocked;
                delete button.dataset.gaOriginalLabel;
            });
        });
    </script>
    @isset($slot)
        @livewireScripts
    @endisset
</body>
</html>
