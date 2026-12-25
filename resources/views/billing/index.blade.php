@extends('partials.kn-shell')
@section('title','Billing')
@section('content')
@php
    $labels=['outstanding'=>'Belum lunas','unpaid'=>'Belum bayar / perlu cek','pending'=>'Dalam proses validasi','paid'=>'Lunas','all'=>'Semua pelanggan'];
    $periodLabel=$today->copy()->locale('id')->translatedFormat('F Y');
    $isAdmin=auth()->user()->role==='admin';
@endphp
<div class="kn-page-heading"><div><h1>Billing</h1><p>Tagihan pelanggan dan penerimaan pembayaran · {{ $periodLabel }}</p></div>@if($isAdmin)<a class="kn-btn primary" href="{{ route('pembayaran.index') }}">@include('partials.kn-icon',['name'=>'card']) Input pembayaran</a>@endif</div>
<div class="kn-grid three">
    <div class="kn-card kn-kpi"><div class="kn-kpi-top">Pemasukan hari ini<span class="kn-kpi-icon">@include('partials.kn-icon',['name'=>'wallet'])</span></div><div class="kn-kpi-value">Rp {{ number_format($dailyIncome,0,',','.') }}</div><span class="kn-muted" style="font-size:12px">Transaksi lunas hari ini</span></div>
    <div class="kn-card kn-kpi"><div class="kn-kpi-top">Pemasukan bulan ini<span class="kn-kpi-icon green">@include('partials.kn-icon',['name'=>'check'])</span></div><div class="kn-kpi-value">Rp {{ number_format($monthlyIncome,0,',','.') }}</div><span class="kn-muted" style="font-size:12px">Nominal transaksi yang tercatat</span></div>
    <div class="kn-card kn-kpi"><div class="kn-kpi-top">Estimasi tagihan belum lunas<span class="kn-kpi-icon red">@include('partials.kn-icon',['name'=>'alert'])</span></div><div class="kn-kpi-value">Rp {{ number_format($remaining,0,',','.') }}</div><span class="kn-muted" style="font-size:12px">{{ $outstandingCount }} pelanggan, termasuk proses validasi</span></div>
</div>
<div class="kn-card" style="margin-top:22px;overflow:hidden">
    <div class="kn-card-title"><h2>Daftar tagihan · {{ $periodLabel }}</h2><a href="{{ route('pembayaran.history') }}">Riwayat</a></div>
    <form class="kn-filters" method="GET" action="{{ route('billing') }}">
        <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama, nomor WA, atau ID pelanggan..." aria-label="Cari pelanggan">
        <select name="status" aria-label="Filter status tagihan">@foreach($labels as $key=>$label)<option value="{{ $key }}" @selected($status===$key)>{{ $label }}</option>@endforeach</select>
        <button class="kn-btn primary" type="submit">Tampilkan</button>
        @if($search!==''||$status!=='outstanding')<a class="kn-btn secondary" href="{{ route('billing') }}">Reset</a>@endif
    </form>
    <div style="padding:11px 20px;display:flex;gap:14px;flex-wrap:wrap;border-bottom:1px solid #e7edf5;font-size:12px;color:var(--kn-muted)">
        <span><strong style="color:#166534">{{ $paidCount }}</strong> Lunas</span><span><strong style="color:#915300">{{ $pendingCount }}</strong> Proses validasi</span><span><strong>{{ $unpaidCount }}</strong> Belum bayar / perlu cek</span>
    </div>
    <div class="table-responsive"><table class="kn-table">
        <thead><tr><th>Pelanggan</th><th>Paket</th><th>Jatuh tempo</th><th>Tagihan</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>@forelse($customers as $customer)
            @php
                $payment=$customer->pembayaran->firstWhere('status_payment','Lunas');
                $record=$customer->pembayaran->first();
                $submission=$submissions->get($customer->id);
                $rawDue=$globalDue ?? $customer->due_date ?? 1;
                $due=is_numeric($rawDue)&&(int)$rawDue>=1&&(int)$rawDue<=31 ? $today->copy()->startOfMonth()->day(min((int)$rawDue,$today->daysInMonth)) : null;
                $late=!$payment&&!$submission&&!$record&&$due&&$today->gt($due);
                $label=$payment?'Lunas':($submission?($submission->status===\App\Models\CollectorPaymentSubmission::CORRECTION?'Perlu koreksi':'Menunggu validasi'):($record?'Perlu cek':($late?'Lewat jatuh tempo':'Belum bayar')));
                $color=$payment?'green':($submission||$record?'amber':($late?'red':''));
            @endphp
            <tr>
                <td><strong>{{ $customer->customer_name }}</strong><small>ID #{{ 88290+$customer->id }} · {{ $customer->phone ?? '—' }}</small></td>
                <td>{{ $customer->paket->package_name ?? '—' }}</td>
                <td>{{ $due ? $due->locale('id')->translatedFormat('d M Y') : '—' }}</td>
                <td><strong>{{ $payment ? 'Rp '.number_format($payment->amount_paid,0,',','.') : ($customer->paket ? 'Rp '.number_format($customer->paket->price,0,',','.') : '—') }}</strong></td>
                <td><span class="kn-status {{ $color }}">{{ $label }}</span></td>
                <td>
                    @if($payment)<a class="kn-btn secondary" href="{{ route('invoice.print',$payment->id) }}" target="_blank" rel="noopener">Invoice</a>
                    @elseif($isAdmin&&$submission)<a class="kn-btn secondary" href="{{ route('pembayaran.validasi') }}">Validasi</a>
                    @elseif($isAdmin&&!$record)<a class="kn-btn primary" href="{{ route('pembayaran.index',['customer_id'=>$customer->id]) }}">Bayar</a>
                    @else <span class="kn-muted">—</span>@endif
                </td>
            </tr>
        @empty <tr><td colspan="6" style="text-align:center;padding:35px;color:var(--kn-muted)">Tidak ada tagihan yang cocok.</td></tr>@endforelse</tbody>
    </table></div>
    <div class="kn-pager"><span>{{ $customers->firstItem() ?? 0 }}–{{ $customers->lastItem() ?? 0 }} dari {{ $customers->total() }} pelanggan</span><div style="display:flex;gap:8px;align-items:center">
        @if($customers->previousPageUrl())<a class="kn-btn secondary" href="{{ $customers->previousPageUrl() }}">← Sebelumnya</a>@endif
        <span>{{ $customers->currentPage() }} / {{ $customers->lastPage() }}</span>
        @if($customers->nextPageUrl())<a class="kn-btn secondary" href="{{ $customers->nextPageUrl() }}">Berikutnya</a>@endif
    </div></div>
</div>
@endsection
