<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | Khalifa Network</title>
    <link rel="stylesheet" href="{{ asset('khalifa/login.css') }}?v=20261223-r2">
    @include('partials.ux-head')
</head>
<body class="kn-login">
    <main class="login-shell">
        <section class="login-visual" aria-label="Khalifa Network">
            <div class="login-brand"><img src="{{ asset('khalifa/logo.webp') }}" alt="Khalifa Network" width="320" height="127"></div>
            <div class="login-illustration" aria-hidden="true">
                <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div><div class="orbit orbit-three"></div>
                <div class="net-node node-a"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="12" width="18" height="8" rx="2"/><path d="M7 12V5M17 12V5M7 16h.01M11 16h.01"/></svg></div>
                <div class="net-node node-b"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M12 17v4m-4 0h8"/></svg></div>
                <div class="net-node node-c"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/></svg></div>
                <div class="net-center"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M2 8a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0M8.5 16a5.5 5.5 0 0 1 7 0M12 20h.01"/></svg></div>
                <div class="net-dot dot-a"></div><div class="net-dot dot-b"></div><div class="net-dot dot-c"></div>
            </div>
            <div class="visual-copy"><h1>Billing &amp; Manajemen Jaringan</h1><p>Kelola pelanggan, pembayaran, dan perangkat internet dari satu sistem.</p></div>
        </section>
        <section class="login-form-side">
            <div class="login-form-inner">
                <img class="mobile-logo" src="{{ asset('khalifa/logo.webp') }}" alt="Khalifa Network">
                <div class="login-title"><h2>Masuk ke sistem</h2><p>Gunakan akun Admin, Manager, atau Kolektor.</p></div>
                @if(session('success'))<div role="status" style="background:#e8f7ef;color:#166534;border:1px solid #bbebce;padding:12px;border-radius:10px;font-size:13px;margin-bottom:12px">{{ session('success') }}</div>@endif
                @if(session('error'))<div class="login-error" role="alert">{{ session('error') }}</div>@endif
                @if($errors->any())<div class="login-error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
                <form action="{{ url('/login') }}" method="POST">
                    @csrf
                    <div class="login-field"><label for="username">Username</label><input type="text" name="username" id="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" required></div>
                    <div class="login-field"><label for="password">Password</label><div class="password-wrap"><input type="password" name="password" id="password" placeholder="Masukkan password" autocomplete="current-password" required><button class="show-password" id="showPassword" type="button" aria-pressed="false" aria-label="Tampilkan password">Lihat</button></div></div>
                    <button class="login-submit" type="submit">Masuk</button>
                </form>
                @if(\Illuminate\Support\Facades\Route::has('customer-portal.login'))
                    <div class="portal-link">Pelanggan internet? <a href="{{ route('customer-portal.login') }}">Masuk dengan WhatsApp</a></div>
                @endif
                <footer class="login-footer">© {{ date('Y') }} Khalifa Network</footer>
            </div>
        </section>
    </main>
    <script>
    (()=>{const toggle=document.getElementById('showPassword'),field=document.getElementById('password');toggle.addEventListener('click',()=>{const show=field.type==='password';field.type=show?'text':'password';toggle.setAttribute('aria-pressed',String(show));toggle.setAttribute('aria-label',show?'Sembunyikan password':'Tampilkan password');toggle.textContent=show?'Tutup':'Lihat';});})();
    </script>
    @include('partials.loading-overlay')
</body>
</html>
