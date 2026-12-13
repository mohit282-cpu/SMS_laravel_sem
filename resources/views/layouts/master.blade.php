<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="theme-color" media="(prefers-color-scheme: light)" content="#F6FAFD">
    <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#0A1931">
    <meta id="csrf-token" name="csrf-token" content="{{ csrf_token() }}">
    <meta name="author" content="SMS Academy">
    <meta name="description" content="@yield('meta_description', (Qs::getSystemName() ?: config('app.name', 'SMS Academy')) . ' — Academic, Student, Attendance, Examination and Billing Management Portal.')">

    <title> @yield('page_title') | {{ Qs::getSystemName() ?: config('app.name', 'School Management System Academy') }} </title>

    @include('partials.inc_top')
</head>

<body class="{{ in_array(Route::currentRouteName(), ['payments.invoice', 'marks.tabulation', 'marks.show', 'ttr.manage', 'ttr.show']) ? 'sidebar-xs' : '' }}">

<a href="#main-content" class="sr-only sr-only-focusable sms-skip-link">{{ __('Skip to main content') }}</a>
@include('partials.top_menu')
<div class="page-content">
    @include('partials.menu')
    <div class="content-wrapper">
        @include('partials.header')

        <main id="main-content" class="content" tabindex="-1">
            {{-- Flash Alert Area --}}
            @if(session('flash_success'))
                <div class="alert alert-success border-0 alert-dismissible shadow-sm fade show" role="alert">
                    <i class="icon-checkmark-circle mr-2 text-success" style="font-size: 1.15rem;"></i>
                    <span class="font-weight-medium">{{ session('flash_success') }}</span>
                    @if(session('temp_password'))
                        <div class="mt-2 pt-2 border-top small">
                            <strong>{{ __('Temporary Password') }}:</strong>
                            <code class="px-2 py-1 bg-white text-dark rounded border font-weight-bold user-select-all">{{ session('temp_password') }}</code>
                        </div>
                    @endif
                    @if(session('parent_activation_url'))
                        <div class="mt-2 pt-2 border-top small">
                            <strong>{{ __('Parent Activation Link') }}:</strong>
                            <code class="px-2 py-1 bg-white text-dark rounded border font-weight-bold user-select-all">{{ session('parent_activation_url') }}</code>
                        </div>
                    @endif
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @elseif(session('temp_password'))
                <div class="alert alert-info border-0 alert-dismissible shadow-sm fade show" role="alert">
                    <i class="icon-lock mr-2 text-info" style="font-size: 1.15rem;"></i>
                    <strong>{{ __('Temporary Password') }}:</strong>
                    <code class="px-2 py-1 bg-white text-dark rounded border font-weight-bold user-select-all">{{ session('temp_password') }}</code>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if(session('flash_warning'))
                <div class="alert alert-warning border-0 alert-dismissible shadow-sm fade show" role="alert">
                    <i class="icon-warning22 mr-2 text-warning" style="font-size: 1.15rem;"></i>
                    <span class="font-weight-medium">{{ session('flash_warning') }}</span>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if(session('flash_danger') || session('flash_error'))
                <div class="alert alert-danger border-0 alert-dismissible shadow-sm fade show" role="alert">
                    <i class="icon-cross2 mr-2 text-danger" style="font-size: 1.15rem;"></i>
                    <span class="font-weight-medium">{{ session('flash_danger') ?: session('flash_error') }}</span>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            {{-- Validation Error Alert Area --}}
            @if(isset($errors) && $errors->any())
                <div class="alert alert-danger border-0 alert-dismissible shadow-sm fade show" role="alert">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <div>
                        <div class="font-weight-bold mb-1"><i class="icon-warning2 mr-1"></i> {{ __('Please resolve the following:') }}</div>
                        <ul class="mb-0 pl-3">
                            @foreach($errors->all() as $er)
                                <li>{{ $er }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <div id="ajax-alert" style="display: none"></div>

            @include('partials.password_reset_modal')
            @include('partials.confirm_modal')
            @yield('content')
        </main>
        @include('partials.footer')
    </div>
</div>

{{-- Optical Toroidal Lens Refraction Filters for Mobile-Only Liquid Glass Controls --}}
<svg width="0" height="0" style="position:absolute;pointer-events:none;opacity:0;" aria-hidden="true">
    <defs>
        <filter id="sms-liquid-glass-lens" x="-5%" y="-5%" width="110%" height="110%" color-interpolation-filters="sRGB">
            <feImage id="sms-glass-refraction-map" x="0" y="0" width="100%" height="100%" preserveAspectRatio="none" result="lensMap" />
            <feGaussianBlur in="SourceGraphic" stdDeviation="0.4" result="blurred" />
            <feDisplacementMap in="blurred" in2="lensMap" scale="24" xChannelSelector="R" yChannelSelector="G" result="refracted" />
        </filter>
        <filter id="sms-liquid-glass-pill-lens" x="-8%" y="-8%" width="116%" height="116%" color-interpolation-filters="sRGB">
            <feImage id="sms-glass-pill-refraction-map" x="0" y="0" width="100%" height="100%" preserveAspectRatio="none" result="pillMap" />
            <feGaussianBlur in="SourceGraphic" stdDeviation="0.25" result="pillBlur" />
            <feDisplacementMap in="pillBlur" in2="pillMap" scale="32" xChannelSelector="R" yChannelSelector="G" result="pillRefracted" />
        </filter>
    </defs>
</svg>

@include('partials.mobile_dock')
@include('partials.inc_bottom')
<script>
    // Header/empty-state "Create" buttons on list pages activate a tab pane
    // further down via inline onclick "...tab('show')". Bootstrap switches
    // the pane but leaves the viewport at the top, so the button looks dead.
    // Smooth-scroll the activated pane's card into view (below the navbar).
    // In-nav tab clicks are excluded so normal tab switching never jumps.
    // Also guard a[data-toggle="tab"] placed outside a .nav: Bootstrap 4's
    // Tab._activate crashes there, so route it through the real nav link.
    (function () {
        function scrollActivePaneIntoView() {
            setTimeout(function () {
                var pane = document.querySelector('.tab-pane.active');
                if (!pane) return;
                var card = pane.closest('.card') || pane;
                var top = card.getBoundingClientRect().top + window.scrollY - 84;
                top = Math.max(top, 0);
                // NOTE: window.scrollTo is overridden app-wide by a custom
                // selector helper, so animate via jQuery instead.
                if (window.jQuery) {
                    window.jQuery('html, body').animate({ scrollTop: top }, 300);
                } else {
                    document.documentElement.scrollTop = top;
                }
            }, 250);
        }

        document.addEventListener('click', function (e) {
            if (!e.target.closest) return;

            var tabAnchor = e.target.closest('a[data-toggle="tab"]');
            if (tabAnchor && !tabAnchor.closest('.nav, .list-group')) {
                var href = tabAnchor.getAttribute('href') || '';
                if (href.charAt(0) === '#') {
                    var navLink = document.querySelector('.nav a[href="' + href + '"]');
                    if (navLink && window.jQuery) {
                        e.preventDefault();
                        e.stopPropagation();
                        window.jQuery(navLink).tab('show');
                    }
                }
            }

            var el = e.target.closest('[onclick]');
            if (!el || el.closest('.nav, .list-group')) return;
            var onclick = el.getAttribute('onclick') || '';
            if (onclick.indexOf(".tab('show')") === -1 && onclick.indexOf('.tab("show")') === -1) return;
            scrollActivePaneIntoView();
        }, true);
    })();
</script>
@yield('scripts')
</body>
</html>
