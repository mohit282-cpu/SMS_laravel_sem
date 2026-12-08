<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="theme-color" content="#0A1931">
    <title>{{ __('Offline Mode') }} | {{ Qs::getSystemName() ?: config('app.name', 'School Management System Academy') }}</title>

    <link rel="icon" type="image/png" href="{{ Qs::getSiteFavicon() }}">
    <link rel="icon" type="image/png" sizes="512x512" href="{{ Qs::versionedAsset('assets/images/icons/icon-maskable-512x512.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ Qs::versionedAsset('assets/images/icons/icon-192x192.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ Qs::versionedAsset('global_assets/images/favicon.png') }}">
    <link rel="shortcut icon" href="{{ Qs::getSiteFavicon() }}">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/pwa.css') }}?v={{ @filemtime(public_path('assets/css/pwa.css')) }}" rel="stylesheet">

    <style>
        body {
            background: radial-gradient(circle at top right, rgba(74, 127, 167, 0.28), transparent 55%),
                        linear-gradient(145deg, rgba(10, 25, 49, 0.94) 0%, rgba(26, 61, 99, 0.92) 100%);
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'IBM Plex Sans', 'Noto Sans Devanagari', sans-serif;
            margin: 0;
            padding: 16px;
            color: #F6FAFD;
        }
        .offline-card {
            background: linear-gradient(155deg, rgba(10, 25, 49, 0.9), rgba(26, 61, 99, 0.84));
            border: 1px solid rgba(179, 207, 229, 0.34);
            border-radius: 20px;
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.24),
                0 24px 60px rgba(4, 12, 26, 0.52);
            -webkit-backdrop-filter: saturate(185%) blur(20px);
            backdrop-filter: saturate(185%) blur(20px);
            max-width: 440px;
            width: 100%;
            padding: 28px 24px;
            text-align: center;
            animation: fadeIn 0.28s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .icon-wrapper {
            width: 68px;
            height: 68px;
            margin: 0 auto 16px;
            background: rgba(74, 127, 167, 0.22);
            border: 1px solid rgba(179, 207, 229, 0.36);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #F6FAFD;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.28);
        }
        .offline-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(245, 158, 11, 0.16);
            border: 1px solid rgba(251, 191, 36, 0.38);
            color: #FDE68A;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            margin-bottom: 12px;
            letter-spacing: 0.3px;
        }
        .offline-card h2 {
            color: #ffffff;
            font-size: 1.3rem;
        }
        .offline-card .text-muted {
            color: #B3CFE5 !important;
            font-size: 0.9rem;
        }
        .feature-box {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(179, 207, 229, 0.2);
            border-left: 3px solid #4A7FA7;
            padding: 13px 14px;
            border-radius: 12px;
            text-align: left;
            margin: 18px 0;
            font-size: 13px;
            color: #D7E6F5;
        }
        .feature-box strong {
            color: #ffffff;
        }
        .feature-box ul {
            margin: 6px 0 0;
            padding-left: 18px;
        }
        .feature-box li {
            margin-bottom: 4px;
        }
        .offline-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="offline-card">
        <div class="icon-wrapper">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="1" y1="1" x2="23" y2="23"></line>
                <path d="M16.72 11.06A10.94 10.94 0 0 1 19 12.55"></path>
                <path d="M5 12.55a10.94 10.94 0 0 1 5.17-2.39"></path>
                <path d="M10.71 5.05A16 16 0 0 1 22.58 9"></path>
                <path d="M1.42 9a15.91 15.91 0 0 1 4.7-2.88"></path>
                <path d="M8.53 16.11a6 6 0 0 1 6.95 0"></path>
                <line x1="12" y1="20" x2="12.01" y2="20"></line>
            </svg>
        </div>

        <span class="offline-badge">
            {{ __('Offline Mode / अफलाइन मोड') }}
        </span>

        <h3 class="font-weight-bold mb-2">{{ Qs::getSystemName() ?: config('app.name', 'School Management System Academy') }}</h3>
        <p class="text-muted">
            {{ __('You are currently disconnected from the internet. The portal has preserved your offline shell and cached resources.') }}
        </p>

        <div class="feature-box">
            <strong>{{ __('Offline Mode Ready for Teacher, Student & Parent') }}</strong>
            <ul>
                <li>{{ __('Cached Pages: Your Dashboard, Timetable, Homework, Study Materials, Notices, and Fee Ledger remain viewable offline once loaded.') }}</li>
                <li>{{ __('Offline Actions: Teacher attendance drafts and eligible forms are queued locally and synced automatically when internet returns.') }}</li>
                <li>{{ __('Privacy Guard: Cached pages are scoped to your account and cleared automatically on logout.') }}</li>
            </ul>
            <div id="offline-cached-links" class="mt-3" style="display:none;">
                <strong class="d-block mb-2">{{ __('Available Offline Pages:') }}</strong>
                <div id="offline-cached-links-list" class="d-flex flex-wrap" style="gap:6px;"></div>
            </div>
        </div>

        <div class="offline-actions mt-4">
            <button type="button" class="sms-liquid-btn sms-liquid-btn--primary" onclick="checkAndReload()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="1 4 1 10 7 10"></polyline>
                    <polyline points="23 20 23 14 17 14"></polyline>
                    <path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"></path>
                </svg>
                {{ __('Retry Connection / पुनः प्रयास') }}
            </button>
            <a href="{{ url('/') }}" class="sms-liquid-btn">
                {{ __('Go to Home / गृहपृष्ठ') }}
            </a>
        </div>

        <p id="connection-status" class="small text-muted mt-3 mb-0">
            {{ __('Checking network connection...') }}
        </p>
    </div>

    <script>
        function updateStatus() {
            var statusEl = document.getElementById('connection-status');
            if (navigator.onLine) {
                statusEl.innerHTML = '<span class="text-success font-weight-bold">{{ __("Internet connection restored! Reloading...") }}</span>';
                setTimeout(function() {
                    window.location.reload();
                }, 1200);
            } else {
                statusEl.innerHTML = '<span class="text-danger">{{ __("Still offline. Please check your WiFi or mobile network.") }}</span>';
            }
        }

        function checkAndReload() {
            var statusEl = document.getElementById('connection-status');
            statusEl.innerText = '{{ __("Reconnecting...") }}';
            if (navigator.onLine) {
                window.location.reload();
            } else {
                setTimeout(updateStatus, 800);
            }
        }

        window.addEventListener('online', updateStatus);
        window.addEventListener('offline', updateStatus);
        updateStatus();

        // Populate clickable cached offline pages for Teacher / Student / Parent
        if (window.caches) {
            caches.keys().then(function(names) {
                var uid = localStorage.getItem('lav_sms_active_uid');
                var roleCacheName = uid ? ('lav-sms-role-pages-uid-' + uid) : names.find(function(n) { return n.indexOf('lav-sms-role-pages-uid-') === 0; });
                if (!roleCacheName) return;
                caches.open(roleCacheName).then(function(cache) {
                    return cache.keys();
                }).then(function(reqs) {
                    if (!reqs || !reqs.length) return;
                    var wrap = document.getElementById('offline-cached-links');
                    var list = document.getElementById('offline-cached-links-list');
                    if (!wrap || !list) return;
                    reqs.slice(0, 8).forEach(function(r) {
                        var u = new URL(r.url);
                        var a = document.createElement('a');
                        a.href = u.pathname + u.search;
                        a.className = 'btn btn-sm btn-outline-primary';
                        a.textContent = u.pathname === '/dashboard' ? 'Dashboard' : u.pathname.replace(/^\//, '').replace(/\//g, ' › ');
                        list.appendChild(a);
                    });
                    wrap.style.display = 'block';
                }).catch(function() {});
            });
        }
    </script>
</body>
</html>
