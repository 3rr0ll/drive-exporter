<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Drive Exporter') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-app-bg text-slate-900 min-h-screen flex flex-col antialiased">
    <x-global.navbar />

    <main class="flex-1 px-6 py-5 overflow-y-auto">
        @yield('content')
    </main>

    <x-global.toast />
</body>
</html>
