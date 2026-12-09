@props(['title' => null])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' - '.config('app.name') : config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <div class="flex min-h-screen flex-col lg:flex-row">
        <div class="relative overflow-hidden bg-forest px-6 py-8 text-ivory lg:flex lg:w-1/2 lg:flex-col lg:justify-between lg:p-14">
            <div class="relative z-10">
                <p class="font-display text-3xl font-bold tracking-tight text-ivory lg:text-6xl">{{ config('app.name') }}</p>
                <p class="mt-3 hidden max-w-sm text-lg text-ivory/80 lg:block">Stock, sales and utang for the farm supply counter.</p>
            </div>

            <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-32 w-full lg:h-3/5" viewBox="0 0 800 400" preserveAspectRatio="xMidYMax slice" fill="none" aria-hidden="true">
                @for ($i = 0; $i < 12; $i++)
                    @php
                        $y = 40 + $i * 30;
                        $amp = 26 + $i * 3;
                    @endphp
                    <path d="M-20 {{ $y + 40 }} C 160 {{ $y - $amp }}, 320 {{ $y + $amp + 40 }}, 500 {{ $y + 10 }} S 740 {{ $y - $amp + 20 }}, 820 {{ $y - 10 }}"
                        class="{{ $i === 5 ? 'stroke-gold' : 'stroke-forest-deep' }}" stroke-width="{{ $i === 5 ? 2 : 3 }}" stroke-linecap="round" />
                @endfor
            </svg>
        </div>

        <main class="flex flex-1 items-center justify-center bg-ivory px-4 py-10 sm:px-6">
            <div class="w-full max-w-sm rounded-lg border border-line bg-white p-6 shadow-card sm:p-8">
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
