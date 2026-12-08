<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-paper font-sans text-ink antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center px-5 py-8">
            <div class="mb-5">
                <a href="/">
                    <img src="{{ asset('brand/logo.png') }}" alt="SMK Negeri 8 Kota Bekasi" class="h-16 w-auto">
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-2 border-2 border-ink bg-white p-6">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
