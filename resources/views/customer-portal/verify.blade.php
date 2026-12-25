@extends('customer-portal.layout')
@section('title', 'Verifikasi')
@section('body')
<main class="auth-shell">
    <div class="auth-inner">
        <div class="auth-brand">@include('customer-portal.brand')</div>
        <section class="auth-card">
            <h1 class="auth-title">Verifikasi nomor</h1>
            <p class="lead">Jika nomor terdaftar dan diizinkan, kode login dikirim ke <strong>{{ $maskedPhone }}</strong>. Cek WhatsApp Anda.</p>
            @if($errors->any())
                <div class="alert" role="alert">{{ $errors->first() }}</div>
            @endif
            <form action="{{ route('customer-portal.otp.verify') }}" method="POST">
                @csrf
                <label for="code">Kode verifikasi (6 digit)</label>
                <input class="field otp-field" id="code" name="code" type="text"
                    inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" maxlength="6"
                    placeholder="000000" required>
                <p class="hint">Kode berlaku 5 menit dan hanya dapat digunakan satu kali.</p>
                <button class="btn btn-primary wide" type="submit">Masuk ke portal</button>
            </form>
            <form class="resend" action="{{ route('customer-portal.otp.request') }}" method="POST">
                @csrf
                <input type="hidden" name="phone" value="{{ $phone }}">
                <button class="link-btn" type="submit" id="resend" data-seconds="{{ $resendAfter }}" @disabled($resendAfter > 0)>Kirim ulang kode{{ $resendAfter > 0 ? ' ('.$resendAfter.' detik)' : '' }}</button>
            </form>
            <div class="secure-note">Tidak menerima kode? Periksa koneksi WhatsApp dan nomor yang terdaftar. Jika masih belum masuk, coba lagi setelah jeda atau hubungi Admin.</div>
        </section>
        <div class="auth-footer"><a href="{{ route('customer-portal.login') }}">Gunakan nomor lain</a></div>
    </div>
</main>
<script>
    (() => {
        const input=document.getElementById('code');
        input.addEventListener('input',()=>{input.value=input.value.replace(/\D/g,'').slice(0,6);});
        const resend=document.getElementById('resend');
        const until=Date.now()+Number(resend.dataset.seconds)*1000;
        const tick=()=>{
            const seconds=Math.max(0, Math.ceil((until-Date.now())/1000));
            resend.disabled=seconds>0;
            resend.textContent=seconds?'Kirim ulang kode ('+seconds+' detik)':'Kirim ulang kode';
            if(seconds) window.setTimeout(tick,250);
        };
        tick();
    })();
</script>
@endsection
