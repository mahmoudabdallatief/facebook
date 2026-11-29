<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="{{ (auth()->user() ? auth()->user()->theme : ($theme ?? session('theme', 'light'))) === 'dark' ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('app.name'))</title>
    <meta name="description" content="@yield('seo_description', __('app.meta_description'))">
    <meta name="robots" content="@yield('seo_robots', 'index,follow')">
    <link rel="canonical" href="@yield('seo_canonical', \App\Services\SEOService::canonical())">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    <script>window.__initialTheme = @json(auth()->user() ? auth()->user()->theme : ($theme ?? session('theme', 'light')));</script>
    <script>
        window.LARAVEL_USER_ID = @json(auth()->id());
        window.MESSENGER_TRANSLATIONS = {
            messenger: {
                no_more_messages: @json(__('messenger.no_more_messages')),
                upload_error: @json(__('messenger.upload_error')),
                js: @json(__('messenger.js')),
            },
        };
        window.APP_LOCALE = @json(app()->getLocale());
        window.postUploadRoutes = {
            initiate: @json(route('uploads.initiate')),
            chunk: @json(route('uploads.chunk')),
            status: @json(route('uploads.status')),
            cancel: @json(route('uploads.cancel')),
        };
        window.POST_UPLOAD_TEXT = {
            maxFiles: @json(__('app.upload_max_files')),
            maxSize: @json(__('app.upload_max_size')),
            invalidType: @json(__('app.upload_invalid_type')),
            wait: @json(__('app.upload_wait')),
            failed: @json(__('app.upload_failed')),
            waiting: @json(__('app.upload_waiting')),
            uploading: @json(__('app.upload_progress')),
            complete: @json(__('app.upload_complete')),
            remove: @json(__('app.upload_remove')),
        };
        window.REVERB_APP_KEY = @json(env('REVERB_APP_KEY'));
        window.REVERB_HOST = @json(env('REVERB_HOST'));
        window.REVERB_PORT = @json(env('REVERB_PORT'));
        window.REVERB_SCHEME = @json(env('REVERB_SCHEME'));
    </script>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @auth
        @vite(['resources/js/messenger.js'])
    @endauth
    <script src="{{ asset('js/infinite-scroll.js') }}" defer></script>
    @stack('scripts')

    <meta property="og:title" content="@yield('title', __('app.name'))">
    <meta property="og:description" content="@yield('seo_description', __('app.meta_description'))">
    <meta property="og:url" content="@yield('seo_og_url', \App\Services\SEOService::canonical())">
    <meta property="og:type" content="@yield('seo_og_type', 'website')">
    <meta property="og:image" content="@yield('seo_og_image', asset('images/facebook-logo.svg'))">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}">

    <meta name="twitter:card" content="@yield('seo_twitter_card', 'summary_large_image')">
    <meta name="twitter:title" content="@yield('title', __('app.name'))">
    <meta name="twitter:description" content="@yield('seo_description', __('app.meta_description'))">
    <meta name="twitter:image" content="@yield('seo_twitter_image', asset('images/facebook-logo.svg'))">

    @hasSection('seo_schema')
        <script type="application/ld+json">@yield('seo_schema')</script>
    @endif
</head>
<body class="min-h-screen bg-fb-bg text-fb-text dark:bg-zinc-950 dark:text-zinc-100 font-sans antialiased">
    <x-page-skeleton />
    @include('layouts.partials.nav')
    <main class="app-main mx-auto w-full max-w-5xl px-4 pt-20 pb-6 max-sm:px-3">
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950/40 dark:text-green-200">
                {{ session('status') }}
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
