{{-- Favicon and PWA Meta --}}
<link rel="icon" type="image/png" href="{{ Qs::getSiteFavicon() }}">
<link rel="icon" type="image/png" sizes="512x512" href="{{ Qs::versionedAsset('assets/images/icons/icon-maskable-512x512.png') }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ Qs::versionedAsset('assets/images/icons/icon-192x192.png') }}">
<link rel="icon" type="image/png" sizes="32x32" href="{{ Qs::versionedAsset('global_assets/images/favicon.png') }}">
<link rel="shortcut icon" href="{{ Qs::getSiteFavicon() }}">

{{-- PWA Meta and Manifest --}}
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="{{ Qs::getSystemTitle() ?: config('app.name', 'SMS Academy') }}">
<link rel="apple-touch-icon" href="{{ Qs::versionedAsset('assets/images/icons/apple-touch-icon.png') }}">

{{-- Global stylesheets (Bundled Core + Theme + PWA) --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<noscript><link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet" type="text/css"></noscript>
<link href="{{ Qs::versionedAsset('assets/css/app.bundle.min.css') }}" rel="stylesheet" type="text/css">
<link href="{{ Qs::versionedAsset('assets/css/pwa.css') }}" rel="stylesheet" type="text/css">
<link href="{{ Qs::versionedAsset('assets/css/sms-design-system.css') }}" rel="stylesheet" type="text/css">

{{-- Core JS bundle --}}
<script src="{{ Qs::versionedAsset('assets/js/core-head.bundle.min.js') }}"></script>
