@php
    // Queried globally, not tied to the selected period or search filters.
    $paymentQueueCount = \App\Support\PagePerformance::paymentQueue();
    $depositQueueCount = \App\Support\PagePerformance::depositQueue();

    $moduleLinks = [
        ['route' => 'pembayaran.index', 'label' => 'Pembayaran'],
        ['route' => 'setoran.index', 'label' => 'Setoran Kolektor ('.number_format($depositQueueCount, 0, ',', '.').')'],
        ['route' => 'pembayaran.validasi', 'label' => 'Validasi Kolektor ('.number_format($paymentQueueCount, 0, ',', '.').')'],
    ];
@endphp

<nav class="pay-module-nav" aria-label="Navigasi pembayaran admin">
    @foreach($moduleLinks as $link)
        @php $isActive = request()->routeIs($link['route']); @endphp
        <a href="{{ route($link['route']) }}"
           class="pay-btn {{ $isActive ? 'primary' : 'secondary' }}"
           @if($isActive) aria-current="page" @endif>
            {{ $link['label'] }}
        </a>
    @endforeach
</nav>
