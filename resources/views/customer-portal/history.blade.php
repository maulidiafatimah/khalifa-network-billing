@extends('customer-portal.layout')
@section('title', 'Riwayat & Invoice')
@section('body')
<main class="portal">
    @include('customer-portal.header')
    <div class="greeting">
        <h1>Riwayat &amp; invoice</h1>
        <p>Arsip pembayaran lunas, berdasarkan periode.</p>
    </div>
    @if(session('invoice_error'))
        <div data-kn-flash="error" class="alert" role="alert">{{ session('invoice_error') }}</div>
    @endif

    <section class="page-summary" aria-label="Ringkasan periode terpilih">
        <div style="min-width:0">
            <div class="sum-label">Total pembayaran{{ $year || $month ? ' terpilih' : '' }}</div>
            <div class="sum-value">Rp{{ number_format($total,0,',','.') }}</div>
        </div>
        <div class="count-block"><strong>{{ $payments->total() }}</strong><span>Invoice</span></div>
    </section>
    <form method="GET" action="{{ route('customer-portal.history') }}" class="panel filter-card">
        <div class="filter-grid">
            <div>
                <label for="year">Tahun</label>
                <select name="year" id="year">
                    <option value="">Semua tahun</option>
                    @foreach($years as $optionYear)
                        <option value="{{ $optionYear }}" @selected($year === $optionYear)>{{ $optionYear }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="month">Bulan</label>
                <select name="month" id="month">
                    <option value="">Semua bulan</option>
                    @foreach($months as $optionMonth => $monthName)
                        <option value="{{ $optionMonth }}" @selected($month === $optionMonth)>{{ $monthName }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Terapkan filter</button>
            @if($year !== null || $month !== null)
                <a href="{{ route('customer-portal.history') }}" class="btn btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    @forelse($groups as $period => $items)
        <section class="month-group">
            <h2 class="month-title"><span>{{ \Carbon\Carbon::parse($period.'-01')->locale('id')->translatedFormat('F Y') }}</span></h2>
            <div class="panel">
                @foreach($items as $payment)
                    @include('customer-portal.payment-row')
                @endforeach
            </div>
        </section>
    @empty
        <div class="panel empty">
            {{ $year || $month ? 'Tidak ada pembayaran pada periode ini.' : 'Belum ada pembayaran yang tercatat lunas.' }}
        </div>
    @endforelse

    @if($payments->hasPages())
        <nav class="pager" aria-label="Halaman riwayat">
            @if($payments->previousPageUrl())
                <a class="btn btn-secondary" href="{{ $payments->previousPageUrl() }}">Sebelumnya</a>
            @else <span></span> @endif
            <span>{{ $payments->currentPage() }} / {{ $payments->lastPage() }}</span>
            @if($payments->nextPageUrl())
                <a class="btn btn-secondary" href="{{ $payments->nextPageUrl() }}">Berikutnya</a>
            @else <span></span> @endif
        </nav>
    @endif
</main>
@include('customer-portal.nav')
@endsection
