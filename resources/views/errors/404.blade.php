@extends('layouts.app')

@section('title', __('app.page_not_found'))

@section('seo_robots', 'noindex,nofollow')

@section('content')
<div class="mx-auto max-w-2xl text-center py-12">
    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-red-500/10 text-red-500 mb-4">
        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
    </div>
    <h1 class="text-3xl font-bold mb-2">{{ __('app.page_not_found') }}</h1>
    <p class="text-fb-muted dark:text-zinc-400 mb-6">{{ __('app.page_not_found_desc') }}</p>
    <a href="{{ route('home') }}" class="inline-flex items-center justify-center rounded-lg bg-fb-blue px-5 py-2.5 font-semibold text-white shadow-sm hover:bg-fb-blue-hover">
        {{ __('app.back_home') }}
    </a>
</div>
@endsection
