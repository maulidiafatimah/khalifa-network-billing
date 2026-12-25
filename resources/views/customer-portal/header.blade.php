<header class="topbar portal-topbar">
    <a href="{{ route('customer-portal.home') }}" class="portal-logo" aria-label="{{ $company ?? 'Khalifa Network' }}">
        <img src="{{ asset('khalifa/logo.webp') }}" alt="Khalifa Network" width="148" height="58">
    </a>
    <div class="portal-topuser">
        <div class="portal-person"><strong>{{ $customer->customer_name }}</strong><small>Pelanggan</small></div>
        <a href="{{ route('customer-portal.account') }}" class="avatar" aria-label="Lihat akun">{{ mb_strtoupper(mb_substr($customer->customer_name, 0, 1)) }}</a>
        <form action="{{ route('customer-portal.logout') }}" method="POST">@csrf<button class="btn btn-secondary portal-logout" type="submit">Keluar</button></form>
    </div>
</header>
