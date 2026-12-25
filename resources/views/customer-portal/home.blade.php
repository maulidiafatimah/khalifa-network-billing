@extends('customer-portal.layout')
@section('title', 'Beranda')
@section('body')
@php
    $name = $customer->customer_name;
    $price = $customer->paket->price ?? null;
    $correction = $submission && $submission->status === \App\Models\CollectorPaymentSubmission::CORRECTION;
    $isLate = !$paid && !$submission && $due && $due->lt($today->copy()->startOfDay());
    $status = $paid ? 'Lunas' : ($submission ? ($correction ? 'Perlu koreksi' : 'Menunggu validasi') : ($price === null ? 'Belum tersedia' : ($isLate ? 'Lewat jatuh tempo' : 'Belum bayar')));
    $pill = $paid ? 'pill-green' : ($submission || $isLate ? 'pill-amber' : 'pill-gray');
@endphp
<main class="portal">
    @include('customer-portal.header')
    <div class="greeting">
        <h1>Halo, {{ $name }}!</h1>
        <p>Informasi tagihan internet Anda.</p>
    </div>
    <section class="bill" aria-label="Tagihan bulan ini">
        <div class="bill-top">
            <span class="bill-period">{{ $period }}</span>
            <span class="pill {{ $pill }}">{{ $status }}</span>
        </div>
        <div class="bill-value">
            <div class="bill-label">{{ $paid ? 'Pembayaran bulan ini' : 'Tagihan bulan ini' }}</div>
            <div class="bill-amount">{{ $paid ? 'Rp'.number_format($paid->amount_paid,0,',','.') : ($price !== null ? 'Rp'.number_format($price,0,',','.') : '—') }}</div>
        </div>
        <dl class="bill-bottom">
            <div><dt>Jatuh tempo</dt><dd>{{ $due ? $due->locale('id')->translatedFormat('d F Y') : 'Belum tersedia' }}</dd></div>
            <div><dt>{{ $paid ? 'Tanggal pembayaran' : 'Paket internet' }}</dt><dd>{{ $paid ? \Carbon\Carbon::parse($paid->payment_date)->locale('id')->translatedFormat('d F Y') : ($customer->paket->package_name ?? 'Belum tersedia') }}</dd></div>
        </dl>
        @if($paid)
            <div class="bill-actions">
                <a class="btn" href="{{ route('customer-portal.invoice', $paid->id) }}" target="_blank" rel="noopener">Lihat invoice</a>
                <a class="btn btn-light" href="{{ route('customer-portal.invoice.download', $paid->id) }}" data-no-loading>Unduh PDF</a>
            </div>
        @elseif($submission)
            <p class="bill-note">{{ $correction ? 'Pembayaran mitra perlu diperiksa kembali. Hubungi mitra atau Admin.' : 'Pembayaran melalui mitra sedang menunggu persetujuan Admin. Invoice tersedia setelah disetujui.' }}</p>
        @endif
    </section>

    <div class="section-head"><h2>Langganan saya</h2></div>
    <section class="panel subscription-card">
        <div class="service-symbol" aria-hidden="true"><span class="wifi-mark"><i></i></span></div>
        <div class="sub-info">
            <div class="sub-title">{{ $customer->paket->package_name ?? 'Paket belum tersedia' }}</div>
            <div class="sub-price">{{ $price !== null ? 'Rp'.number_format($price,0,',','.').' / bulan' : 'Biaya belum tersedia' }}</div>
        </div>
    </section>

    <a class="panel shortcut" href="{{ route('customer-portal.device') }}">
        <div><strong>Perangkat WiFi</strong><small>Informasi router dan pengaturan WiFi.</small></div>
        <span class="portal-shortcut-action">Buka</span>
    </a>
    <a class="panel shortcut" href="{{ route('customer-portal.history') }}">
        <div><strong>Riwayat &amp; invoice</strong><small>Lihat pembayaran periode lainnya.</small></div>
        <span class="portal-shortcut-action">Buka</span>
    </a>
</main>
@include('customer-portal.nav')
@endsection
