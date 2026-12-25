@extends('customer-portal.layout')
@section('title', 'Masuk')
@section('body')
<main class="auth-shell">
    <div class="auth-inner">
        <div class="auth-brand">@include('customer-portal.brand')</div>
        <section class="auth-card">
            <h1 class="auth-title">Selamat datang</h1>
            <p class="lead">Masuk untuk melihat tagihan dan riwayat pembayaran internet Anda.</p>

            @if(session('notice'))
                <div class="alert notice" role="status">{{ session('notice') }}</div>
            @endif
            @if($errors->any())
                <div class="alert" role="alert">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('customer-portal.otp.request') }}" method="POST">
                @csrf
                <label for="phone">Nomor WhatsApp</label>
                <input class="field" id="phone" name="phone" type="tel" inputmode="tel"
                    maxlength="32" autocomplete="tel" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" required>
                <p class="hint">Gunakan nomor yang terdaftar pada data pelanggan.</p>
                <button class="btn btn-primary wide" type="submit">Kirim kode WhatsApp</button>
            </form>

            <div class="secure-note">Kode verifikasi akan dikirim ke WhatsApp Anda. Jangan bagikan kode tersebut kepada siapa pun.</div>
        </section>
        <div class="auth-footer">Nomor tidak terdaftar atau berubah? Hubungi Admin.<br><a href="{{ url('/login') }}">Masuk sebagai staf</a></div>
    </div>
</main>
@endsection
