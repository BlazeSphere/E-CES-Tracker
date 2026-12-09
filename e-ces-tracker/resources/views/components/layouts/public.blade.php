@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ? $title.' · ' : '' }}{{ __('survey.office') }}</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css'])
    </head>
    <body class="font-inter antialiased bg-[#f0f3f5] text-gray-900 min-h-screen">
        <header class="bg-[#1b8c00] text-white">
            <div class="max-w-2xl mx-auto px-5 py-4 flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="" class="w-11 h-11 rounded-full bg-white p-0.5 flex-shrink-0">
                <div class="leading-tight">
                    <p class="font-bold">{{ __('survey.college') }}</p>
                    <p class="text-sm text-green-100">{{ __('survey.office') }}</p>
                </div>
            </div>
        </header>

        <main class="max-w-2xl mx-auto px-5 py-8">
            {{ $slot }}
        </main>
    </body>
</html>
