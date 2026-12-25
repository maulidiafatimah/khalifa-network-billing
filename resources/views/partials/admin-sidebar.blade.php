{{-- Sidebar utama berdasarkan role pengguna. Simpan di resources/views/partials/admin-sidebar.blade.php --}}
@php
    $sidebarUser = auth()->user();
    $sidebarRole = strtolower((string) ($sidebarUser->role ?? ''));


    $kolektorMitraUrl = \Illuminate\Support\Facades\Route::has('kolektor-mitra.index')
        ? route('kolektor-mitra.index')
        : url('/settings#kolektor');

    $adminGroups = [
        [
            'title' => 'OPERASIONAL',
            'items' => [
                ['label' => 'Dashboard', 'icon' => "\u{25A6}", 'href' => url('/dashboard'), 'match' => ['dashboard', 'dashboard/*']],
                ['label' => 'Pelanggan', 'icon' => "\u{2659}", 'href' => url('/pelanggan'), 'match' => ['pelanggan', 'pelanggan/*']],
                ['label' => 'Titik Layanan', 'icon' => "\u{2316}", 'href' => url('/titik-layanan'), 'match' => ['titik-layanan', 'titik-layanan/*']],
                ['label' => 'Paket Internet', 'icon' => "\u{25C8}", 'href' => url('/paket'), 'match' => ['paket', 'paket/*']],
                ['label' => 'Billing', 'icon' => "\u{25A4}", 'href' => url('/billing'), 'match' => ['billing', 'billing/*']],
                ['label' => 'Pembayaran', 'icon' => "\u{2194}", 'href' => url('/pembayaran'), 'match' => ['pembayaran', 'pembayaran/validasi', 'pembayaran/validasi/*', 'setoran-kolektor', 'setoran-kolektor/*']],
                ['label' => 'Kolektor & Mitra', 'icon' => "\u{2667}", 'href' => $kolektorMitraUrl, 'match' => ['kolektor-mitra', 'kolektor-mitra/*']],
                ['label' => 'Invoice', 'icon' => "\u{25A7}", 'href' => url('/invoice'), 'match' => ['invoice', 'invoice/*']],
            ],
        ],
        [
            'title' => 'MONITORING',
            'items' => [
                ['label' => 'Riwayat', 'icon' => "\u{25F7}", 'href' => url('/pembayaran/history'), 'match' => ['pembayaran/history', 'pembayaran/history/*']],
                ['label' => 'Pelaporan', 'icon' => "\u{25A5}", 'href' => url('/pelaporan'), 'match' => ['pelaporan', 'pelaporan/*']],
                ['label' => 'Perangkat', 'icon' => "\u{2318}", 'href' => url('/perangkat'), 'match' => ['perangkat', 'perangkat/*']],
                ['label' => 'WhatsApp Gateway', 'icon' => "\u{2709}", 'href' => url('/whatsapp-gateway'), 'match' => ['whatsapp-gateway', 'whatsapp-gateway/*']],
            ],
        ],
        [
            'title' => 'PENGATURAN',
            'items' => [
                ['label' => 'Pengguna', 'icon' => "\u{2659}", 'href' => url('/pengguna'), 'match' => ['pengguna', 'pengguna/*']],
                ['label' => 'Pengaturan', 'icon' => "\u{2699}", 'href' => url('/settings'), 'match' => ['settings', 'settings/*']],
            ],
        ],
    ];

    // Manager diarahkan ke halaman pemantauan, bukan menu pengelolaan admin.
    $managerGroups = [
        [
            'title' => 'OPERASIONAL',
            'items' => [
                ['label' => 'Dashboard', 'icon' => "\u{25A6}", 'href' => url('/dashboard'), 'match' => ['dashboard', 'dashboard/*']],
                ['label' => 'Pelanggan', 'icon' => "\u{2659}", 'href' => url('/pelanggan'), 'match' => ['pelanggan', 'pelanggan/*']],
                ['label' => 'Billing', 'icon' => "\u{25A4}", 'href' => url('/billing'), 'match' => ['billing', 'billing/*']],
                ['label' => 'Invoice', 'icon' => "\u{25A7}", 'href' => url('/invoice'), 'match' => ['invoice', 'invoice/*']],
            ],
        ],
        [
            'title' => 'MONITORING',
            'items' => [
                ['label' => 'Riwayat', 'icon' => "\u{25F7}", 'href' => url('/pembayaran/history'), 'match' => ['pembayaran/history', 'pembayaran/history/*']],
                ['label' => 'Pelaporan', 'icon' => "\u{25A5}", 'href' => url('/pelaporan'), 'match' => ['pelaporan', 'pelaporan/*']],
                ['label' => 'Perangkat', 'icon' => "\u{2318}", 'href' => url('/perangkat'), 'match' => ['perangkat', 'perangkat/*']],
            ],
        ],
    ];

    $kolektorGroups = [
        [
            'title' => 'MENU KOLEKTOR',
            'items' => [
                ['label' => 'Pembayaran', 'icon' => "\u{2194}", 'href' => url('/kolektor/pembayaran'), 'match' => ['kolektor/pembayaran', 'kolektor/pembayaran/*']],
                ['label' => 'Riwayat', 'icon' => "\u{25F7}", 'href' => route('kolektor.riwayat'), 'match' => ['kolektor/riwayat', 'kolektor/riwayat/*']],
                ['label' => 'Setoran', 'icon' => '', 'href' => route('kolektor.setoran'), 'match' => ['kolektor/setoran', 'kolektor/setoran/*']],
            ],
        ],
    ];

    if ($sidebarRole === 'admin') {
        $knQueueCount = \App\Support\PagePerformance::paymentQueue();
        $knDepositCount = \App\Support\PagePerformance::depositQueue();
    } else {
        $knQueueCount = $knDepositCount = 0;
    }

    // Belum menambahkan link halaman admin ke role pelanggan.
    $sidebarGroups = match ($sidebarRole) {
        'admin' => $adminGroups,
        'manager' => $managerGroups,
        'kolektor' => $kolektorGroups,
        default => [],
    };
@endphp
@php
    $knIcons = ['Dashboard'=>'grid','Pelanggan'=>'users','Titik Layanan'=>'map','Paket Internet'=>'wifi','Billing'=>'wallet','Pembayaran'=>'card','Kolektor & Mitra'=>'store','Invoice'=>'file','Riwayat'=>'clock','Pelaporan'=>'chart','Perangkat'=>'router','WhatsApp Gateway'=>'message','Pengguna'=>'shield','Pengaturan'=>'settings','Setoran'=>'wallet'];
@endphp
<div class="kn-mobile-bar">
    <button type="button" id="knMenuToggle" class="kn-menu-toggle" aria-label="Buka navigasi" aria-expanded="false" aria-controls="knSidebar">@include('partials.kn-icon',['name'=>'menu'])</button>
    <img src="{{ asset('khalifa/logo.webp') }}" alt="Khalifa Network">

</div>
<div class="kn-nav-shade" id="knNavShade" hidden></div>
<aside class="app-sidebar kn-sidebar" data-role="{{ $sidebarRole }}" id="knSidebar" aria-label="Navigasi utama">
    <a class="kn-brand" href="{{ $sidebarRole === 'kolektor' ? route('kolektor.pembayaran') : url('/dashboard') }}">
        <img src="{{ asset('khalifa/logo.webp') }}" width="192" height="76" alt="Khalifa Network">
        
    </a>
    <nav class="kn-nav">
        @foreach($sidebarGroups as $group)
            <section class="kn-nav-group">
                <div class="kn-nav-heading">{{ $group['title'] }}</div>
                @foreach($group['items'] as $item)
                    @php
                        $isSidebarActive = false;
                        foreach ($item['match'] as $pattern) {
                            if (request()->is($pattern)) { $isSidebarActive = true; break; }
                        }
                    @endphp
                    <a href="{{ $item['href'] }}" class="kn-nav-link {{ $isSidebarActive ? 'is-active' : '' }}" @if($isSidebarActive) aria-current="page" @endif>
                        @include('partials.kn-icon',['name'=>$knIcons[$item['label']] ?? 'grid'])
                        <span>{{ $item['label'] }}</span>
                        @if($item['label']==='Pembayaran' && $sidebarRole==='admin' && ($knQueueCount+$knDepositCount)>0)
                            <span class="kn-nav-count" aria-label="{{ $knQueueCount+$knDepositCount }} menunggu validasi">{{ $knQueueCount+$knDepositCount }}</span>
                        @endif
                    </a>
                @endforeach
            </section>
        @endforeach
    </nav>
</aside>
<script>
(function(){
 const toggle=document.getElementById('knMenuToggle'), side=document.getElementById('knSidebar'), shade=document.getElementById('knNavShade');
 if(!toggle||!side||!shade)return;
 const narrow=window.matchMedia('(max-width: 900px)');
 function set(open,restore=false){
   open=open&&narrow.matches;
   side.classList.toggle('kn-open',open); shade.hidden=!open;
   toggle.setAttribute('aria-expanded',String(open));
   if(narrow.matches&&!open)side.setAttribute('inert','');else side.removeAttribute('inert');
   if(open)side.querySelector('a')?.focus();
   if(restore)toggle.focus();
 }
 toggle.addEventListener('click',()=>set(!side.classList.contains('kn-open')));
 shade.addEventListener('click',()=>set(false,true));
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&side.classList.contains('kn-open')){e.preventDefault();set(false,true)}});
 narrow.addEventListener('change',()=>set(false));set(false);
})();
</script>
