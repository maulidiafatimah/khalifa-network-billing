@php
    $isForbidden = $errorCode === '403';
    // Do not query the database or initialize a new session while rendering an error.
    $guard = auth()->guard();
    $role = $guard->hasUser() ? $guard->user()?->role : null;
    $isPortal = request()->is('portal', 'portal/*') && empty($staffSessionError);
    $homePath = '/';
    $homeLabel = 'Kembali ke halaman masuk';
    if ($isPortal) {
        $homePath = '/portal';
        $homeLabel = 'Kembali ke portal';
    } elseif (in_array($role, ['admin', 'manager'], true)) {
        $homePath = '/dashboard';
        $homeLabel = 'Kembali ke dashboard';
    } elseif ($role === 'kolektor') {
        $homePath = '/kolektor/pembayaran';
        $homeLabel = 'Kembali ke pembayaran';
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $errorCode }} - {{ $errorHeading }} | Khalifa Network</title>
    <link rel="stylesheet" href="{{ asset('khalifa/error-pages.css') }}?v=20261225">
</head>
<body class="kn-error {{ $isForbidden ? 'is-forbidden' : 'is-missing' }}">
    <main class="error-shell">
        <header class="brand">
            <img src="{{ asset('khalifa/logo.webp') }}" alt="Khalifa Network" width="172" height="68">
        </header>
        <div class="scene" aria-hidden="true">
            <div class="scene-glow"></div>
            <div class="scene-code scene-code-left">4</div>
            <div class="scene-code scene-code-right">{{ $isForbidden ? '3' : '4' }}</div>
            <div class="orbit orbit-1"></div><div class="orbit orbit-2"></div>
            <div class="spark spark-1"></div><div class="spark spark-2"></div>
            <div class="spark spark-3"></div><div class="spark spark-4"></div>
            <div class="ground"></div>
            <div class="router">
                <div class="antenna antenna-left"></div><div class="antenna antenna-right"></div>
                <div class="signal"><i></i><i></i><i></i><b></b></div>
                <div class="router-body">
                    <div class="router-top"></div>
                    <div class="router-face"><i class="eye eye-left"></i><i class="eye eye-right"></i><i class="mouth"></i></div>
                    <div class="router-lights"><i></i><i></i><i></i></div>
                    <div class="router-vents"><i></i><i></i><i></i></div>
                </div>
                <div class="foot foot-left"></div><div class="foot foot-right"></div>
                <div class="arm arm-left"></div><div class="arm arm-right"></div>
            </div>
            @if($isForbidden)
                <div class="shield"><div class="lock"><i></i></div></div>
            @else
                <div class="cable cable-left"></div><div class="cable cable-right"></div>
                <div class="plug plug-left"><i></i><i></i><i></i></div>
                <div class="plug plug-right"><i></i><i></i><i></i></div>
                <div class="break-mark"></div>
            @endif
        </div>
        <section class="error-copy">
            <p class="status">ERROR {{ $errorCode }}</p>
            <h1>{{ $errorHeading }}</h1>
            <p class="description">{{ $errorDescription }}</p>
            <a class="home-button" href="{{ url($homePath) }}">{{ $homeLabel }}</a>
        </section>
        <footer class="error-footer">Khalifa Network</footer>
    </main>
</body>
</html>
