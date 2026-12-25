@extends('customer-portal.layout')
@section('title', 'Perangkat WiFi')
@section('body')
<main class="portal">
    @include('customer-portal.header')
    <a href="{{ route('customer-portal.home') }}" style="display:inline-block;margin-bottom:16px;font-size:13px;font-weight:700">Beranda</a>
    <div class="greeting"><h1>Perangkat WiFi</h1><p>Informasi router yang terdaftar pada akun Anda.</p></div>
    @if(!$link)
        <section class="panel empty"><strong style="color:var(--ink)">Belum ada router terhubung</strong><p>Admin belum menghubungkan perangkat dengan akun pelanggan Anda.</p></section>
    @elseif(!$result['connected'])
        <section class="panel empty"><strong style="color:var(--ink)">Informasi belum tersedia</strong><p>Sistem belum dapat menghubungi GenieACS. Coba lagi nanti.</p></section>
    @elseif(!$result['device'])
        <section class="panel empty"><strong style="color:var(--ink)">Router tidak ditemukan</strong><p>Hubungi Admin untuk memeriksa pemetaan perangkat.</p></section>
    @else
        @php($device = $result['device'])
        <section class="panel subscription-card">
            <div class="service-symbol" aria-hidden="true"><span class="wifi-mark"><i></i></span></div>
            <div class="sub-info"><div class="sub-title">{{ trim(($device['manufacturer'] ?? '').' '.($device['model'] ?? '')) ?: 'Router internet' }}</div><div class="sub-price">{{ match($device['state']) {'recent'=>'Baru melapor','stale'=>'Lama tidak melapor',default=>'Status belum diketahui'} }}</div></div>
        </section>
        <div class="section-head"><h2>Informasi perangkat</h2></div>
        <section class="panel"><dl class="account-details">
            <div class="info-row"><dt>Serial number</dt><dd>{{ $device['serial'] ?? '—' }}</dd></div>
            <div class="info-row"><dt>Komunikasi terakhir</dt><dd>{{ $device['last_inform'] ?? '—' }}</dd></div>
        </dl></section>
        <p class="fineprint">Status berdasarkan Inform dalam {{ $recentMinutes }} menit terakhir, bukan kepastian WiFi sedang online.</p>
    @endif
    <div class="section-head"><h2>Pengaturan WiFi</h2></div>
    <section class="panel" style="padding:18px">
        <strong>Ubah password WiFi</strong>
        <p class="hint" style="margin:8px 0 15px">Fitur belum aktif. Admin harus menguji kompatibilitas router sebelum perubahan password diizinkan.</p>
        <button type="button" class="btn btn-secondary wide" disabled>Ubah password WiFi</button>
    </section>
</main>
@include('customer-portal.nav')
@endsection
