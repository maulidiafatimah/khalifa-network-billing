@extends('partials.kn-shell')
@section('title','Dashboard')
@section('content')
@php
    $isAdmin=auth()->user()->role==='admin';
    $periodLabel=$now->copy()->locale('id')->translatedFormat('F Y');
    $paidPct=$totalPelanggan ? (int) round($paidCount/$totalPelanggan*100) : 0;
    $months=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
@endphp
<div class="kn-page-heading">
    <div><h1>Dashboard</h1><p>Ringkasan billing dan jaringan · {{ $periodLabel }}</p></div>
    @if($isAdmin)<a href="{{ route('pembayaran.index') }}" class="kn-btn primary">@include('partials.kn-icon',['name'=>'card']) Input pembayaran</a>@endif
</div>

<div class="kn-grid four">
    <article class="kn-card kn-kpi" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'dashboard','kind'=>'all'], false) }}"><div class="kn-kpi-top">Total pelanggan<span class="kn-kpi-icon">@include('partials.kn-icon',['name'=>'users'])</span></div><div class="kn-kpi-value">{{ number_format($totalPelanggan,0,',','.') }}</div><button type="button" class="kn-kpi-foot kn-stat-open">Lihat rincian</button></article>
    <article class="kn-card kn-kpi" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'dashboard','kind'=>'paid'], false) }}"><div class="kn-kpi-top">Sudah bayar<span class="kn-kpi-icon green">@include('partials.kn-icon',['name'=>'check'])</span></div><div class="kn-kpi-value" style="color:#166534">{{ number_format($paidCount,0,',','.') }}</div><button type="button" class="kn-kpi-foot kn-stat-open">Lihat rincian</button></article>
    <article class="kn-card kn-kpi" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'dashboard','kind'=>'unpaid'], false) }}"><div class="kn-kpi-top">Belum lunas<span class="kn-kpi-icon red">@include('partials.kn-icon',['name'=>'alert'])</span></div><div class="kn-kpi-value">{{ number_format($unpaidCount,0,',','.') }}</div><button type="button" class="kn-kpi-foot kn-stat-open">Lihat rincian</button></article>
    <article class="kn-card kn-kpi" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'dashboard','kind'=>'income'], false) }}"><div class="kn-kpi-top">Pemasukan bulan ini<button id="knPrivacy" class="kn-kpi-icon" type="button" style="border:0;cursor:pointer" aria-pressed="false" aria-label="Sembunyikan nominal pemasukan">@include('partials.kn-icon',['name'=>'eye'])</button></div><div class="kn-kpi-value" id="knRevenue" data-value="Rp {{ number_format($totalPemasukan,0,',','.') }}">Rp {{ number_format($totalPemasukan,0,',','.') }}</div><button type="button" class="kn-kpi-foot kn-stat-open">Lihat rincian</button></article>
</div>

<div class="kn-dashboard-main">
    <section class="kn-chart" aria-label="Grafik pemasukan">
        <div class="kn-chart-head"><div><h2>Pemasukan tahunan</h2><span class="kn-chart-meta">Transaksi lunas · {{ $year }}</span></div>
            <form action="{{ route('dashboard') }}" method="GET" style="margin:0;display:flex;gap:6px">
                <label for="chartYear" style="position:absolute;width:1px;height:1px;overflow:hidden">Tahun grafik</label>
                <select id="chartYear" name="chart_year" onchange="this.form.requestSubmit()" style="background:#fff;color:#19367e;border:0;padding:7px 9px;min-height:35px;font-size:12px;font-weight:700">
                    @for($y=$now->year;$y>=max(2000,$now->year-5);$y--)<option value="{{ $y }}" @selected($year===$y)>{{ $y }}</option>@endfor
                    @if($year < $now->year-5)<option value="{{ $year }}" selected>{{ $year }}</option>@endif
                </select>
                <noscript><button class="kn-btn secondary" type="submit">Tampil</button></noscript>
            </form>
        </div>
        <div class="kn-chart-value kn-finance-private">Rp {{ number_format($chartTotal,0,',','.') }}</div>
        <div class="kn-chart-meta">Total pemasukan pada tahun terpilih</div>
        <div class="kn-chart-canvas kn-finance-private" id="knChartWrap"><canvas id="knRevenueChart" role="img" aria-label="Grafik pemasukan Januari sampai Desember; rincian tersedia di bawah" style="width:100%;height:100%"></canvas></div>
        <div class="kn-chart-meta" id="knChartHidden" hidden>Grafik disembunyikan.</div>
        <div id="knChartHover" role="status" class="kn-chart-meta" style="min-height:18px;margin-top:3px"></div>
        <details id="knChartDetails"><summary>Rincian pemasukan per bulan</summary><table><thead><tr><th>Bulan</th><th>Jumlah</th></tr></thead><tbody>@foreach($chartValues as $i=>$value)<tr><td>{{ $months[$i] }}</td><td>{{ $value===null?'Belum berjalan':'Rp '.number_format($value,0,',','.') }}</td></tr>@endforeach</tbody></table></details>
    </section>
    <section class="kn-card">
        <div class="kn-card-title"><h2>{{ $isAdmin?'Perlu ditindaklanjuti':'Status pembayaran' }}</h2><span class="kn-status">{{ $periodLabel }}</span></div>
        <div class="kn-card-body" style="padding-top:14px">
            @if($isAdmin)
                <a class="kn-task" href="{{ route('pembayaran.validasi') }}"><span class="kn-kpi-icon">@include('partials.kn-icon',['name'=>'check'])</span><span class="kn-task-copy"><strong>Validasi pembayaran</strong><small>Pengajuan kolektor menunggu</small></span><span class="kn-task-num">{{ $pendingCount }}</span></a>
                <a class="kn-task" href="{{ route('setoran.index') }}"><span class="kn-kpi-icon">@include('partials.kn-icon',['name'=>'wallet'])</span><span class="kn-task-copy"><strong>Validasi setoran</strong><small>Setoran mitra menunggu</small></span><span class="kn-task-num">{{ $depositCount }}</span></a>
            @endif
            <div style="padding-top:17px">
                <div style="display:flex;justify-content:space-between;gap:6px;font-weight:700;font-size:13px"><span>Tagihan lunas</span><span>{{ $paidPct }}%</span></div>
                <div class="kn-progress" role="progressbar" aria-label="Persentase pelanggan lunas" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $paidPct }}"><i style="width:{{ $paidPct }}%"></i></div>
                <div class="kn-muted" style="font-size:12px">{{ $paidCount }} dari {{ $totalPelanggan }} pelanggan bulan ini</div>
            </div>
        </div>
    </section>
</div>

<div class="kn-bottom-grid">
    @if(\Illuminate\Support\Facades\Route::has('genieacs.summary'))
        @include('perangkat.dashboard-summary')
    @else
        <section class="kn-card"><div class="kn-card-title"><h2>Monitoring perangkat</h2></div><div class="kn-card-body kn-muted">Integrasi GenieACS belum tersedia.</div></section>
    @endif
    <section class="kn-card"><div class="kn-card-title"><h2>Transaksi terbaru</h2><a href="{{ route('pembayaran.history') }}">Lihat riwayat</a></div>
        <div class="kn-recent-list">@forelse($recentPayments as $payment)
            <div class="kn-tx"><span class="kn-tx-avatar">{{ mb_strtoupper(mb_substr($payment->pelanggan->customer_name ?? 'P',0,1)) }}</span><div class="kn-tx-name"><strong>{{ $payment->pelanggan->customer_name ?? 'Pelanggan' }}</strong><small>{{ \Carbon\Carbon::parse($payment->payment_date)->format('d/m/Y') }} {{ $payment->payment_time ? substr((string)$payment->payment_time,0,5) : '' }} · {{ $payment->payment_method }}</small></div><div class="kn-tx-price">Rp {{ number_format($payment->amount_paid,0,',','.') }}<br><a style="font-weight:600;font-size:11px;color:var(--kn-blue);text-decoration:none" href="{{ route('invoice.print',$payment->id) }}" target="_blank" rel="noopener">Invoice</a></div></div>
        @empty <div class="pay-empty" style="padding:28px 0">Belum ada transaksi lunas bulan ini.</div>@endforelse</div>
    </section>
</div>
@endsection
@push('scripts')
<script>
window.knRevenueData = @json($chartValues);
window.knRevenueMonths = @json($months);
</script>
<script src="{{ asset('khalifa/revenue-chart.js') }}?v=20261223-r2" defer></script>
@endpush
