<header class="kn-topbar">
    <div class="kn-crumb"><span>{{ auth()->user()->role === 'kolektor' ? 'Kolektor' : 'Operasional' }}</span><span class="kn-crumb-sep" aria-hidden="true">/</span><strong>{{ $pageTitle }}</strong></div>
    <div class="kn-topuser">
        <div class="kn-topuser-name"><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></div>
        <span class="kn-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</span>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="kn-btn secondary kn-logout" type="submit">Keluar</button></form>
    </div>
</header>
