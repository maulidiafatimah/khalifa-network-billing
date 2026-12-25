<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | {{ \App\Support\PagePerformance::setting('company_name') ?? 'Khalifa Network' }}</title>
    <style>
        :root{--blue:#2563eb;--text:#17233c;--muted:#64748b;--border:#e6ebf2;--bg:#f5f7fb}
        *{box-sizing:border-box}
        body{margin:0;font-family:Inter,system-ui,sans-serif;background:var(--bg);color:var(--text);display:flex;height:100vh;overflow:hidden}
        button,input,select,textarea{font:inherit}
        a{color:inherit}
        .pay-main{flex:1;min-width:0;height:100vh;overflow-y:auto}
        .pay-topbar{position:sticky;top:0;background:#fff;border-bottom:1px solid var(--border);padding:16px 30px;min-height:70px;display:flex;align-items:center;justify-content:space-between;gap:16px;z-index:50}
        .pay-profile{display:flex;align-items:center;gap:10px;font-size:12px}
        .pay-avatar{background:#eaf1ff;color:var(--blue);width:38px;height:38px;border-radius:11px;display:grid;place-items:center;font-weight:800}
        .pay-content{max-width:1400px;margin:0 auto;padding:32px}
        .pay-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:24px;flex-wrap:wrap}
        .pay-heading h1{font-size:26px;letter-spacing:-.5px;margin:0 0 7px}
        .pay-module-heading{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,490px);align-items:start;gap:20px}
        .pay-module-nav{display:grid;grid-template-columns:.82fr 1.1fr 1.2fr;gap:8px;width:100%;align-items:stretch}
        .pay-module-nav .pay-btn{min-width:0;min-height:42px;padding:10px 8px;white-space:normal;text-align:center;line-height:1.4}
        .pay-module-history{display:inline-block;color:var(--blue);font-size:12px;font-weight:600;margin-top:8px;text-decoration:none}
        .pay-module-history:hover{text-decoration:underline}
        @media(max-width:1050px){.pay-module-heading{grid-template-columns:minmax(0,1fr)}.pay-module-nav{max-width:490px}}
        @media(max-width:560px){.pay-module-nav{gap:5px}.pay-module-nav .pay-btn{font-size:11px;padding:8px 5px}}
        .pay-muted{color:var(--muted);font-size:12px;line-height:1.6;margin:0}
        .pay-panel{background:#fff;border:1px solid var(--border);border-radius:14px;margin-bottom:20px;overflow:hidden}
        .pay-panel-head{padding:19px 22px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
        .pay-panel-head h2{font-size:15px;margin:0}
        .pay-panel-body{padding:22px}
        .pay-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
        .pay-field{min-width:0}
        .pay-field.full{grid-column:1/-1}
        .pay-field label{display:block;font-size:12px;font-weight:700;margin:0 0 7px}
        .pay-input{width:100%;padding:11px 12px;border:1px solid #dbe3ef;border-radius:9px;background:#fff;color:var(--text);font-size:13px;outline:none}
        .pay-input:focus{border-color:var(--blue);box-shadow:0 0 0 3px #2563eb12}
        .pay-input[readonly]{background:#f8fafc}
        .pay-hint{color:var(--muted);font-size:11px;line-height:1.6;margin-top:6px}
        .pay-actions{display:flex;gap:9px;align-items:center;flex-wrap:wrap}
        .pay-btn{border:1px solid transparent;display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:10px 14px;font-size:12px;font-weight:700;text-decoration:none;border-radius:9px;cursor:pointer;white-space:nowrap;min-height:38px}
        .pay-btn.primary{background:var(--blue);color:#fff}
        .pay-btn.secondary{border-color:#dbe3ef;background:#fff;color:#334155}
        .pay-btn.green{background:#15803d;color:#fff}
        .pay-btn.amber{background:#fff7e6;color:#92400e;border-color:#fde68a}
        .pay-btn.red{background:#fff1f2;color:#be123c;border-color:#fecdd3}
        .pay-btn:hover{filter:brightness(.96)}
        .pay-btn:disabled{opacity:.5;cursor:not-allowed}
        .pay-alert{margin-bottom:18px;border-radius:10px;padding:14px 16px;font-size:13px;line-height:1.6;background:#ecfdf5;color:#166534;border:1px solid #bbf7d0}
        .pay-alert.error{background:#fef2f2;color:#991b1b;border-color:#fecaca}
        .pay-alert.info{background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe}
        .pay-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:12px;margin-bottom:21px}
        .pay-stat{background:#fff;border:1px solid var(--border);border-radius:13px;padding:16px}
        .pay-stat span{font-size:11px;color:var(--muted);font-weight:600}
        .pay-stat strong{display:block;font-size:24px;margin-top:9px;overflow-wrap:anywhere}
        .pay-table-wrap{overflow-x:auto}
        .pay-table{border-collapse:collapse;width:100%;min-width:720px}
        .pay-table th{text-align:left;background:#f8fafc;color:var(--muted);font-size:11px;white-space:nowrap;padding:13px 16px}
        .pay-table td{padding:14px 16px;font-size:12px;border-top:1px solid #edf0f5;vertical-align:top}
        .pay-table td strong{font-size:13px}
        .pay-badge{display:inline-flex;align-items:center;font-size:11px;font-weight:700;padding:6px 9px;border-radius:7px;white-space:nowrap}
        .pay-badge.Pending{color:#92400e;background:#fef3c7}
        .pay-badge.Approved{color:#166534;background:#dcfce7}
        .pay-badge.Correction{color:#9a3412;background:#ffedd5}
        .pay-badge.Cancelled{color:#be123c;background:#ffe4e6}
        .pay-empty{padding:36px 20px;text-align:center;color:var(--muted);font-size:13px}
        .pay-inline{display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap}
        .pay-inline .pay-field{flex:1;min-width:135px}
        .pay-inline .pay-field.search{flex:2;min-width:205px}
        .pay-review{display:grid;gap:8px;min-width:230px}
        .pay-review textarea{resize:vertical;min-height:68px;font-size:12px}
        .pay-note{white-space:pre-wrap;overflow-wrap:anywhere;font-size:12px;line-height:1.5;margin-top:7px;color:var(--muted);max-width:320px}
        .pay-pagination{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:16px 20px;border-top:1px solid var(--border)}
        .pay-side{width:230px;flex-shrink:0;background:#fff;border-right:1px solid var(--border);padding:27px 17px;display:flex;flex-direction:column;gap:8px}
        .pay-logo{font-weight:800;color:#1e3a8a;font-size:18px;overflow-wrap:anywhere;padding:0 8px;margin-bottom:23px}
        .pay-nav{padding:13px 14px;text-decoration:none;border-radius:9px;color:#475569;font-size:13px;font-weight:600}
        .pay-nav.active{color:var(--blue);background:#eff6ff}
        .pay-customer-count{font-size:11px;color:var(--muted)}
        .pay-price{font-weight:800;color:#1d4ed8;font-size:23px;margin:4px 0}
        @media(max-width:800px){.pay-content{padding:20px 16px}.pay-topbar{padding:12px 16px}.pay-grid{grid-template-columns:1fr}.pay-side{width:176px;padding:20px 10px}}
        @media(max-width:560px){body.collector-mode{display:block;height:auto;overflow:auto}.collector-mode .pay-side{width:100%;flex-direction:row;align-items:center;padding:10px;overflow:auto}.collector-mode .pay-logo{display:none}.collector-mode .pay-nav{white-space:nowrap}.collector-mode .pay-main{height:auto;overflow:visible}.pay-topbar{position:static}.pay-heading h1{font-size:23px}.pay-panel-body{padding:15px}.pay-profile .pay-profile-name{display:none}}
    </style>
    <link rel="stylesheet" href="{{ asset('khalifa/staff.css') }}?v=20261223-r2">
    @include('partials.ux-head')
</head>
<body class="kn-staff">
    @include('partials.admin-sidebar')
    <main class="pay-main">
        @include('partials.kn-topbar',['pageTitle'=>trim($__env->yieldContent('title'))])

        <div class="pay-content">
            @if(auth()->user()->role === 'admin' && request()->routeIs('pembayaran.index', 'setoran.index', 'pembayaran.validasi'))
                <div class="pay-heading pay-module-heading">
                    <div>@yield('module-heading')</div>
                    @include('pembayaran.admin-module-nav')
                </div>
            @endif

            @if(session('success'))
                <div data-kn-flash="success" class="pay-alert" role="status">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div data-kn-flash="error" class="pay-alert error" role="alert">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div data-kn-validation class="pay-alert error" role="alert">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
            @yield('content')
        </div>
    </main>
    @include('partials.loading-overlay')
    @yield('scripts')
</body>
</html>
