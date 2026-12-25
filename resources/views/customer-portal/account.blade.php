@extends('customer-portal.layout')
@section('title', 'Akun')
@section('body')
<main class="portal">
    @include('customer-portal.header')
    <div class="greeting">
        <h1>Akun saya</h1>
        <p>Data yang terdaftar pada layanan internet Anda.</p>
    </div>
    <section class="panel profile-card">
        <div class="profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($customer->customer_name,0,1)) }}</div>
        <h2 class="customer-name">{{ $customer->customer_name }}</h2>
        <div class="profile-phone">{{ $customer->phone }}</div>
    </section>
    <section class="panel" aria-label="Data pelanggan">
        <dl class="account-details">
            <div class="info-row"><dt>Alamat pemasangan</dt><dd>{{ $customer->address ?? 'Belum tercatat' }}</dd></div>
            <div class="info-row"><dt>Metode login</dt><dd>Verifikasi WhatsApp (OTP)</dd></div>
        </dl>
    </section>
    <a class="panel shortcut" href="{{ route('customer-portal.device') }}">
        <div><strong>Perangkat WiFi</strong><small>Informasi router dan pengaturan WiFi.</small></div>
        <span class="portal-shortcut-action">Buka</span>
    </a>
    <p class="account-help">Hubungi Admin untuk memperbarui nomor WhatsApp atau data pelanggan.</p>
</main>
@include('customer-portal.nav')
@endsection
