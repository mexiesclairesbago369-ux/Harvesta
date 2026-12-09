{{--
    Print layout. paper="a4" (reports, A4 receipts) or paper="80mm" (thermal receipts).
    header=false hides the store name line when the page prints its own heading (receipts).
--}}
@props(['title' => null, 'paper' => 'a4', 'header' => true])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' - '.config('app.name') : config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($paper === '80mm')
        <style>@media print { @page { size: 80mm auto; margin: 3mm; } }</style>
    @endif
</head>
<body @class(['bg-white text-ink', 'paper-80mm' => $paper === '80mm'])>
    <div @class(['mx-auto p-6 print:p-0', 'max-w-4xl' => $paper !== '80mm', 'max-w-[80mm] px-2' => $paper === '80mm'])>
        @if ($header)
            <p class="font-display text-xl font-bold text-forest">{{ config('app.name') }}</p>
        @endif
        {{ $slot }}
    </div>
</body>
</html>
