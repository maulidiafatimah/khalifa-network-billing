<nav class="bottom-nav" aria-label="Menu pelanggan">
    <a class="nav-item {{ request()->routeIs('customer-portal.home') ? 'active' : '' }}"
       href="{{ route('customer-portal.home') }}" @if(request()->routeIs('customer-portal.home')) aria-current="page" @endif>
        @include('partials.kn-icon',['name'=>'home'])Beranda
    </a>
    <a class="nav-item {{ request()->routeIs('customer-portal.history') ? 'active' : '' }}"
       href="{{ route('customer-portal.history') }}" @if(request()->routeIs('customer-portal.history')) aria-current="page" @endif>
        @include('partials.kn-icon',['name'=>'clock'])Riwayat
    </a>
    <a class="nav-item {{ request()->routeIs('customer-portal.account', 'customer-portal.device') ? 'active' : '' }}"
       href="{{ route('customer-portal.account') }}" @if(request()->routeIs('customer-portal.account', 'customer-portal.device')) aria-current="page" @endif>
        @include('partials.kn-icon',['name'=>'user'])Akun
    </a>
</nav>
