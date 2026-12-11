<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="referrer" content="no-referrer">
        <link rel="icon" href="{{ asset('images/bug-ledger-mark.svg') }}" type="image/svg+xml">
        <title>@yield('title', 'Desk') — {{ config('app.name', 'QA Dashboard') }}</title>
        @fonts
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-paper font-sans text-ink antialiased">
        @yield('content')
    </body>
</html>
