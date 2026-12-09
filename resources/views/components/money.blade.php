@props(['amount' => null])
<span {{ $attributes->merge(['class' => 'num']) }}>{{ \App\Support\Money::format($amount) }}</span>
