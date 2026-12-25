<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f5f7fb">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Portal Pelanggan') | {{ $company ?? 'Khalifa Network' }}</title>
    <style>
        :root{--ink:#14233e;--muted:#67758e;--blue:#245de8;--blue-dark:#1547c4;--line:#e2e8f1;--bg:#f3f6fc;--green:#166534;--amber:#975500;--radius:20px}
        *{box-sizing:border-box}
        html{scroll-behavior:smooth;scroll-padding-top:24px}
        body{margin:0;background:var(--bg);color:var(--ink);font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;line-height:1.5;font-size:14px}
        button,input{font:inherit}
        button,a,input{-webkit-tap-highlight-color:transparent}
        a{color:var(--blue);text-decoration:none}
        button{cursor:pointer}
        :focus-visible{outline:3px solid #81abff;outline-offset:3px}
        .auth-shell{min-height:100vh;min-height:100dvh;display:flex;align-items:center;justify-content:center;padding:32px 20px}
        .auth-inner{width:100%;max-width:420px}
        .brand{display:flex;align-items:center;gap:12px;min-width:0}
        .brand-mark{width:43px;height:43px;flex:0 0 43px;border-radius:14px;background:#245de8;color:white;display:grid;place-items:center;font-weight:800;font-size:24px;letter-spacing:-1px;box-shadow:0 5px 14px #245de82a}
        .brand-name{font-size:16px;font-weight:800;overflow-wrap:anywhere;letter-spacing:-.4px}
        .brand-sub{font-size:11px;color:var(--muted)}
        .auth-brand{margin:0 0 25px 4px}
        .auth-card{border:1px solid var(--line);background:#fff;border-radius:24px;padding:30px 25px;box-shadow:0 12px 40px #20365f0b}
        .auth-title{font-size:27px;line-height:1.2;letter-spacing:-.8px;margin:0 0 10px}
        .lead{font-size:14px;color:var(--muted);margin:0 0 28px}
        label{display:block;font-weight:700;font-size:13px;margin:0 0 8px}
        .field{height:54px;width:100%;padding:0 14px;outline:none;background:#fff;color:var(--ink);border:1px solid #d3dce9;border-radius:12px;font-size:16px;transition:border-color .15s,box-shadow .15s}
        .field:focus{border-color:var(--blue);box-shadow:0 0 0 4px #245de812;outline:none}
        .field::placeholder{color:#8693a7}
        .hint{font-size:12px;color:var(--muted);margin:8px 0 0}
        .btn{border:0;display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:13px 16px;border-radius:12px;font-size:14px;font-weight:750;min-height:48px;text-align:center}
        .btn-primary{background:var(--blue);color:white;box-shadow:0 6px 14px #245de821}
        .btn-primary:hover{background:var(--blue-dark)}
        .btn-secondary{background:#eef3fc;color:var(--blue);border:1px solid #e0e8fa}
        .wide{width:100%}
        .auth-card .btn-primary{margin-top:24px}
        .btn:disabled{opacity:.5;cursor:default;box-shadow:none}
        .alert{padding:12px 14px;border:1px solid #ffd1d4;background:#fff3f3;color:#a42135;font-size:13px;border-radius:12px;margin:0 0 18px;overflow-wrap:anywhere}
        .notice{background:#eff6ff;color:#2451a4;border-color:#d9e8ff}
        .secure-note{margin-top:22px;padding:15px 0 0;border-top:1px solid #edf1f7;font-size:12px;color:var(--muted)}
        .auth-footer{text-align:center;margin-top:20px;font-size:12px;color:var(--muted)}
        .auth-footer a{font-weight:700}
        .otp-field{font-size:29px;font-weight:750;letter-spacing:.42em;text-align:center;padding-left:calc(14px + .35em);height:66px;font-variant-numeric:tabular-nums}
        .resend{margin-top:16px;text-align:center}
        .link-btn{border:0;background:none;color:var(--blue);font-weight:700;font-size:13px;min-height:44px;padding:9px}
        .link-btn:disabled{color:var(--muted);cursor:default}
        .portal{max-width:600px;margin:0 auto;min-height:100vh;padding:0 20px calc(90px + env(safe-area-inset-bottom))}
        .topbar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:22px 0 27px}
        .avatar{width:40px;height:40px;flex:0 0 40px;border:1px solid #dae5f7;border-radius:50%;background:#e7efff;color:var(--blue);font-weight:800;font-size:16px;display:grid;place-items:center}
        .greeting{margin:0 0 20px}
        .greeting h1{font-size:26px;line-height:1.22;letter-spacing:-.8px;margin:0 0 7px;overflow-wrap:anywhere}
        .greeting p{margin:0;color:var(--muted);font-size:13px}
        .bill{position:relative;overflow:hidden;padding:23px 21px;border-radius:var(--radius);background:linear-gradient(124deg,#143675,#225de2);color:#fff;box-shadow:0 12px 28px #245de82a}
        .bill:after{content:"";position:absolute;right:-120px;top:-155px;border:45px solid #ffffff10;height:270px;width:270px;border-radius:50%;pointer-events:none}
        .bill-top,.between{display:flex;align-items:center;justify-content:space-between;gap:10px}
        .bill-top,.bill-value,.bill-bottom{position:relative;z-index:1}
        .bill-period{font-size:12px;color:#e3ecff}
        .pill{display:inline-flex;align-items:center;gap:5px;border-radius:30px;padding:6px 10px;font-size:11px;font-weight:750;white-space:normal;line-height:1.3}
        .pill-green{background:#d8fae6;color:#166534}.pill-amber{background:#fff1c7;color:#875000}.pill-blue{background:#dceaff;color:#2456a6}.pill-gray{background:#edf1f8;color:#56647b}
        .bill-value{margin-top:24px}
        .bill-label{color:#dbe7ff;font-size:12px}
        .bill-amount{font-size:clamp(24px,7vw,32px);font-weight:800;letter-spacing:-1px;overflow-wrap:anywhere;margin-top:2px;line-height:1.3;font-variant-numeric:tabular-nums}
        .bill-bottom{border-top:1px solid #ffffff28;margin-top:20px;padding-top:16px;display:grid;grid-template-columns:1fr 1fr;gap:14px}
        .bill-bottom dt{font-size:11px;color:#dbe7ff;margin-bottom:3px}
        .bill-bottom dd{font-size:13px;font-weight:650;margin:0;overflow-wrap:anywhere}
        .bill-note{margin:14px 0 0;font-size:12px;color:#e3ecff;position:relative;z-index:1}
        .panel{background:#fff;border:1px solid var(--line);border-radius:17px;overflow:hidden;box-shadow:0 3px 12px #20365f05}
        .section-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin:26px 0 12px}
        .section-head h2{font-size:16px;letter-spacing:-.25px;margin:0}
        .section-head a{font-size:12px;font-weight:700}
        .info-list{padding:3px 16px}
        .info-row{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;padding:15px 0;border-bottom:1px solid #eef1f6}
        .info-row:last-child{border-bottom:0}
        .info-row dt{color:var(--muted);font-size:12px;flex:0 0 36%}
        .info-row dd{margin:0;font-weight:650;font-size:13px;text-align:right;overflow-wrap:anywhere;min-width:0}
        .payment-row{display:flex;align-items:center;gap:12px;padding:15px 16px;border-bottom:1px solid #eef1f6}
        .payment-row:last-child{border-bottom:none}
        .payment-icon{width:38px;height:38px;background:#eaf8ef;color:#198048;display:grid;place-items:center;flex:0 0 38px;border-radius:12px;font-size:18px;font-weight:800}
        .payment-info{flex:1;min-width:0}
        .payment-title{font-size:13px;font-weight:700;overflow-wrap:anywhere}
        .payment-meta{font-size:11px;color:var(--muted);margin-top:4px}
        .payment-amount{text-align:right;font-weight:750;font-size:13px;overflow-wrap:anywhere;max-width:45%;font-variant-numeric:tabular-nums}
        .empty{padding:28px 18px;color:var(--muted);font-size:13px;text-align:center}
        .logout{padding:15px 16px;border-top:1px solid #eef1f6}.logout .btn{color:#bb2941;background:#fff1f3;border:1px solid #ffe0e5}
        .bottom-nav{position:fixed;bottom:0;left:50%;transform:translateX(-50%);width:min(100%,600px);display:grid;grid-template-columns:repeat(3,1fr);border-top:1px solid var(--line);background:#fff;padding:7px 12px calc(7px + env(safe-area-inset-bottom));z-index:10;box-shadow:0 -6px 24px #14233e07}
        .nav-item{min-height:56px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;font-size:11px;color:var(--muted);font-weight:650;border-radius:12px}
        .nav-item.active{background:#eef4ff;color:var(--blue)}
        .nav-icon{font-size:20px;line-height:1.2;font-weight:600}
        .pager{margin:18px 0;display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:12px;color:var(--muted)}
        .fineprint{font-size:11px;color:var(--muted);margin:13px 0 0}
        @media(min-width:700px){.portal{padding:0 25px 100px;border-left:1px solid #e0e6f1;border-right:1px solid #e0e6f1;background:#f7f9fd}.topbar{padding-top:30px}.auth-card{padding:34px 30px}}
        @media(max-width:360px){.auth-shell{padding:22px 13px}.auth-card{padding:23px 19px}.portal{padding-left:14px;padding-right:14px}.bill{padding:18px 16px}.payment-row{padding:14px 12px;gap:8px}.brand-name{font-size:14px}}
        @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*{transition:none!important}}

        /* Portal pages: each navigation item opens its own URL. */
        .portal{max-width:580px;padding-top:0}
        .topbar{padding:20px 0 19px;border-bottom:1px solid #e2e8f1;margin-bottom:24px}
        .greeting{margin-bottom:18px}
        .greeting h1{font-size:25px;font-weight:780}
        .bill{background:linear-gradient(130deg,#142a57,#2457c7 95%);padding:24px 21px;border-radius:22px}
        .bill-value{margin-top:23px}
        .bill-bottom{margin-bottom:0}
        .bill-actions{position:relative;z-index:1;display:flex;gap:9px;margin-top:19px}
        .bill-actions .btn{flex:1;min-width:0;padding:11px 9px;font-size:12px;background:#fff;color:#1949ac;box-shadow:none}
        .bill-actions .btn-light{color:#fff;border:1px solid #ffffff5a;background:#ffffff12}
        .panel{border-radius:18px}
        .subscription-card{padding:17px;display:flex;align-items:center;gap:13px}
        .service-symbol{width:48px;height:48px;flex:0 0 48px;background:#eaf0ff;color:#245de8;display:grid;place-items:center;border-radius:14px}
        .wifi-mark{position:relative;width:28px;height:24px}
        .wifi-mark::before,.wifi-mark::after{content:"";position:absolute;left:50%;transform:translateX(-50%);border:2px solid var(--blue);border-left-color:transparent;border-right-color:transparent;border-bottom-color:transparent;border-radius:50%}
        .wifi-mark::before{width:28px;height:24px;top:1px}
        .wifi-mark::after{width:17px;height:15px;top:7px}
        .wifi-mark i{display:block;position:absolute;width:5px;height:5px;bottom:4px;left:12px;border-radius:50%;background:var(--blue)}
        .sub-info{flex:1;min-width:0}
        .sub-title{font-size:15px;font-weight:750;overflow-wrap:anywhere}
        .sub-price{color:var(--muted);font-size:12px;margin-top:3px}
        .shortcut{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:17px;margin-top:13px}
        .shortcut strong{display:block;font-size:13px;color:var(--ink)}
        .shortcut small{display:block;color:var(--muted);margin-top:3px;font-size:12px}
        .shortcut-arrow{font-size:22px;color:var(--blue)}
        .page-summary{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:19px;margin-bottom:15px;background:#fff;border:1px solid var(--line);border-radius:18px}
        .sum-label{font-size:12px;color:var(--muted)}
        .sum-value{font-size:24px;letter-spacing:-.6px;font-weight:800;overflow-wrap:anywhere;font-variant-numeric:tabular-nums;margin-top:3px}
        .count-block{text-align:right;flex-shrink:0}
        .count-block strong{font-size:22px;display:block;line-height:1.1}
        .count-block span{font-size:11px;color:var(--muted)}
        .filter-card{padding:15px;margin-bottom:24px}
        .filter-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px}
        .filter-grid label{font-size:12px;margin-bottom:5px}
        .filter-grid select{width:100%;min-width:0;padding:10px 8px;background:#f8faff;color:var(--ink);border:1px solid var(--line);border-radius:10px;font:inherit;font-size:14px;min-height:44px}
        .filter-actions{display:flex;gap:9px;margin-top:11px}
        .filter-actions .btn-primary{flex:1}
        .filter-actions .btn{min-height:42px;padding:9px 14px;font-size:12px}
        .month-group{margin:0 0 22px}
        .month-title{display:flex;justify-content:space-between;align-items:center;gap:8px;margin:0 1px 10px;font-size:14px;font-weight:750}
        .month-title small{color:var(--muted);font-size:11px;font-weight:500}
        .receipt-item{padding:15px;border-bottom:1px solid #edf1f6}
        .receipt-item:last-child{border-bottom:none}
        .receipt-item .payment-row{padding:0;border:none;align-items:flex-start}
        .receipt-item .payment-icon{background:#eef3ff;color:#245de8;font-size:17px}
        .receipt-item .payment-title{font-size:14px}
        .receipt-item .payment-meta{font-size:12px;line-height:1.5}
        .receipt-item .payment-amount{font-size:14px;white-space:normal}
        .receipt-actions{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:13px}
        .receipt-actions .btn{min-height:42px;font-size:12px;padding:9px}
        .receipt-actions .btn-secondary{background:#f7f9fd;border-color:#e1e7f1;color:#3b506d}
        .profile-card{padding:24px 18px;text-align:center;margin-bottom:20px}
        .profile-avatar{width:73px;height:73px;background:#e8efff;color:#245de8;border:5px solid #f2f6ff;border-radius:24px;display:grid;place-items:center;margin:0 auto 13px;font-size:29px;font-weight:800}
        .customer-name{font-size:21px;font-weight:800;letter-spacing:-.5px;margin:0;overflow-wrap:anywhere}
        .profile-phone{font-size:13px;color:var(--muted);margin-top:5px}
        .account-details{padding:5px 17px}
        .account-details .info-row{display:block;padding:15px 0}
        .account-details .info-row dt{font-size:12px;margin-bottom:4px}
        .account-details .info-row dd{text-align:left;font-size:14px;font-weight:650}
        .account-help{color:var(--muted);font-size:12px;margin:12px 2px 20px}
        .logout-wrap{margin-top:19px}
        .logout-wrap .btn{background:#fff;color:#ba2540;border:1px solid #f0d6db}
        .bottom-nav{width:min(100%,580px);padding-top:8px;border-top:1px solid #e1e7ef;box-shadow:0 -5px 23px #14233e09}
        .nav-item{color:#6c7b93;min-height:57px;border-radius:13px}
        .nav-item.active{color:#245de8;background:#eef3ff}
        .menu-icon{height:24px;width:24px;position:relative;display:inline-block;color:inherit}
        .menu-home::before{content:"";position:absolute;left:5px;top:9px;width:12px;height:11px;border:2px solid currentColor;border-top:0;border-radius:2px}
        .menu-home::after{content:"";position:absolute;left:6px;top:4px;width:12px;height:12px;border-top:2px solid currentColor;border-left:2px solid currentColor;transform:rotate(45deg);border-radius:2px}
        .menu-history::before{content:"";position:absolute;left:5px;top:2px;width:14px;height:19px;border:2px solid currentColor;border-radius:3px}
        .menu-history::after{content:"";position:absolute;left:9px;top:8px;width:6px;height:2px;background:currentColor;box-shadow:0 4px currentColor,0 8px currentColor}
        .menu-account::before{content:"";position:absolute;left:8px;top:2px;width:8px;height:8px;border:2px solid currentColor;border-radius:50%}
        .menu-account::after{content:"";position:absolute;left:4px;top:13px;width:16px;height:8px;border:2px solid currentColor;border-radius:10px 10px 3px 3px}
        @media(min-width:700px){.portal{background:#f7f9fd}.topbar{padding-top:28px}}
        @media(max-width:360px){.page-summary{padding:15px}.sum-value{font-size:20px}.receipt-item{padding:13px}.receipt-item .payment-amount{font-size:12px}.bill-actions .btn{font-size:11px}}
    </style>
    <link rel="stylesheet" href="{{ asset('khalifa/portal.css') }}?v=20261223-r2">
    @include('partials.ux-head')
</head>
<body>
@yield('body')
@include('partials.loading-overlay')
</body>
</html>
