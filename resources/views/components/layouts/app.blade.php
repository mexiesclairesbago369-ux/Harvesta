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
<body class="min-h-screen"
    x-data="{
        open: false,
        desktop: window.matchMedia('(min-width: 1024px)').matches,
        init() {
            const mq = window.matchMedia('(min-width: 1024px)');
            mq.addEventListener('change', e => { this.desktop = e.matches; if (e.matches) this.open = false; });
            this.$watch('open', v => {
                document.body.classList.toggle('overflow-hidden', v && !this.desktop);
                if (v) this.$nextTick(() => this.$refs.closeButton?.focus());
            });
        },
    }"
    @keydown.escape.window="open = false">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:text-forest">Skip to content</a>

    <div x-show="open && !desktop" x-cloak @click="open = false" data-print-hide
        x-transition.opacity.duration.200ms
        class="fixed inset-0 z-30 bg-ink/40 lg:hidden" aria-hidden="true"></div>

    <aside id="sidebar" data-print-hide aria-label="Sidebar"
        :inert="!open && !desktop"
        :class="open && '!translate-x-0'"
        class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-forest text-ivory motion-safe:transition-transform motion-safe:duration-200 lg:translate-x-0">
        @include('layouts.partials.navigation')
    </aside>

    <div class="lg:pl-64 print:pl-0">
        @include('layouts.partials.topbar')
        <main id="main" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-10 lg:py-8">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
