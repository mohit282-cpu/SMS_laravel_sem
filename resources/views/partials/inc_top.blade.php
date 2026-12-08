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

{{-- Critical Above-The-Fold Shell CSS (zero render-blocking, zero CLS) --}}
<style>
*,*::before,*::after{box-sizing:border-box}
html{font-size:16px;-webkit-text-size-adjust:100%}
body{margin:0;font-family:"IBM Plex Sans","Noto Sans Devanagari",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;font-size:.875rem;line-height:1.5;color:#0A1931;background:#F6FAFD}
.navbar{position:relative;display:flex;flex-wrap:wrap;align-items:center;padding:.5rem 1.25rem;min-height:3.125rem}
.navbar-dark{background:#0A1931;color:#fff}
.page-content{display:flex;flex-grow:1;position:relative}
.sidebar{width:16.875rem;flex-shrink:0;background:#0A1931;color:#fff}
@media(max-width:767.98px){.sidebar{display:none}.sidebar-mobile-main .sidebar{display:block;position:fixed;z-index:1040;top:0;bottom:0;left:0}}
.content-wrapper{display:flex;flex-direction:column;flex:1;min-width:0}
.content{padding:1.25rem;flex-grow:1}
.card{background:#fff;border:1px solid #D8E2EB;border-radius:.5rem;margin-bottom:1.25rem}
.card-header{padding:.875rem 1.25rem;background:#fff;border-bottom:1px solid #D8E2EB}
.card-body{padding:1.25rem}
.row{display:flex;flex-wrap:wrap;margin-right:-.625rem;margin-left:-.625rem}
.row>[class*="col-"]{padding-right:.625rem;padding-left:.625rem;width:100%}
@media(min-width:768px){.col-md-6{flex:0 0 50%;max-width:50%}}
@media(min-width:992px){.col-lg-4{flex:0 0 33.333333%;max-width:33.333333%}.col-lg-8{flex:0 0 66.666667%;max-width:66.666667%}}
@media(min-width:1200px){.col-xl-3{flex:0 0 25%;max-width:25%}}
.d-flex{display:flex}.d-none{display:none}@media(min-width:768px){.d-md-flex{display:flex}.d-md-none{display:none}}
.sr-only{position:absolute;width:1px;height:1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.text-muted{color:#596575!important}.text-secondary{color:#4A5B6E!important}
.btn-outline-success{color:#1E6B3A;border-color:#1E6B3A}
</style>

{{-- Global stylesheets (Non-blocking async load with noscript fallback) --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<link href="{{ Qs::versionedAsset('assets/css/app.bundle.min.css') }}" rel="stylesheet" type="text/css" media="print" onload="this.media='all'">
<link href="{{ Qs::versionedAsset('assets/css/pwa.css') }}" rel="stylesheet" type="text/css" media="print" onload="this.media='all'">
<link href="{{ Qs::versionedAsset('assets/css/sms-design-system.css') }}" rel="stylesheet" type="text/css" media="print" onload="this.media='all'">
<noscript>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet" type="text/css">
    <link href="{{ Qs::versionedAsset('assets/css/app.bundle.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ Qs::versionedAsset('assets/css/pwa.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ Qs::versionedAsset('assets/css/sms-design-system.css') }}" rel="stylesheet" type="text/css">
</noscript>
