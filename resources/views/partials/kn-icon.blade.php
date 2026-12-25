<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
@switch($name ?? 'grid')
@case('search') <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/> @break
@case('home') <path d="M3 10l9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z"/> @break
@case('user') <circle cx="12" cy="8" r="4"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/> @break
@case('users') <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M16 4a4 4 0 0 1 0 8M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="8" r="4"/> @break
@case('map') <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/> @break
@case('wifi') <path d="M2 8a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0M8.5 16a5.5 5.5 0 0 1 7 0M12 20h.01"/> @break
@case('wallet') <rect x="3" y="5" width="18" height="15" rx="3"/><path d="M3 9h18M17 14h1"/> @break
@case('card') <rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/> @break
@case('store') <path d="M3 9l2-5h14l2 5M4 13v8h16v-8M9 21v-6h6v6M3 9v2a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0V9Z"/> @break
@case('file') <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z M14 2v6h6M8 13h8M8 17h6"/> @break
@case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
@case('chart') <path d="M3 3v18h18M7 15l4-5 4 3 5-7"/> @break
@case('router') <rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 13V5M17 13V5M7 16h.01M11 16h.01M15 16h.01"/> @break
@case('message') <path d="M21 11.5a9 9 0 0 1-9 9 9 9 0 0 1-4-.9L3 21l1.4-4.8A9 9 0 1 1 21 11.5Z"/><path d="M8 12h8M8 8h5"/> @break
@case('shield') <path d="M12 22s8-3 8-10V5l-8-3-8 3v7c0 7 8 10 8 10Z M9 12l2 2 4-4"/> @break
@case('settings') <circle cx="12" cy="12" r="3"/><path d="M12 3v3m0 12v3M3 12h3m12 0h3M5.6 5.6l2.1 2.1m8.6 8.6 2.1 2.1M5.6 18.4l2.1-2.1m8.6-8.6 2.1-2.1"/><circle cx="12" cy="12" r="7"/> @break
@case('logout') <path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5m5-14 5 5-5 5m5-5H9"/> @break
@case('menu') <path d="M4 6h16M4 12h16M4 18h16"/> @break
@case('arrow') <path d="M5 12h14m-6-6 6 6-6 6"/> @break
@case('check') <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/> @break
@case('alert') <circle cx="12" cy="12" r="9"/><path d="M12 7v5m0 4h.01"/> @break
@case('eye') <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/> @break
@default <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
@endswitch
</svg>
