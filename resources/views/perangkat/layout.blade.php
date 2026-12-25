<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Perangkat') | {{ \App\Support\PagePerformance::setting('company_name') ?? 'Khalifa Network' }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;display:flex;min-height:100vh;background:#f5f7fb;color:#17233c;font-family:Inter,"Segoe UI",sans-serif;font-size:14px}
        button,input{font:inherit}a{color:#2563eb;text-decoration:none}button{cursor:pointer}
        .acs-main{flex:1;min-width:0}.acs-top{height:70px;display:flex;align-items:center;justify-content:space-between;gap:15px;padding:0 30px;background:white;border-bottom:1px solid #e2e8f0}
        .acs-user{display:flex;align-items:center;gap:12px}.acs-name{font-weight:700}.acs-role{font-size:11px;color:#64748b}.acs-avatar{display:grid;place-items:center;width:38px;height:38px;border-radius:12px;background:#eaf1ff;color:#2563eb;font-weight:800}
        .acs-wrap{max-width:1420px;margin:auto;padding:30px}.acs-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:23px}
        h1{font-size:26px;letter-spacing:-.5px;margin:0 0 7px}h2{margin:0;font-size:16px}p{line-height:1.6}small,.muted{color:#64748b;font-size:12px}
        .acs-btn{display:inline-flex;align-items:center;justify-content:center;padding:10px 14px;border:1px solid #e0e7f0;border-radius:9px;background:white;color:#334155;font-size:12px;font-weight:700;white-space:nowrap;min-height:40px}
        .acs-blue{background:#2563eb;color:white;border-color:#2563eb}.acs-danger{color:#be123c;background:#fff1f2;border-color:#ffe4e6}.acs-btn:hover{filter:brightness(.96)}
        .acs-alert{border:1px solid #c7d9fa;background:#eef5ff;color:#244785;border-radius:11px;padding:13px 16px;margin-bottom:17px;font-size:13px;line-height:1.5}
        .acs-alert.error{background:#fff1f2;border-color:#fecdd3;color:#9f1239}.acs-alert.success{background:#ecfdf3;border-color:#bbf7d0;color:#166534}
        .acs-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px;margin-bottom:22px}.acs-stat,.acs-panel{background:white;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 3px 12px #0f172a04}
        .acs-stat{padding:18px}.acs-val{font-size:25px;font-weight:800;margin:8px 0 2px;overflow-wrap:anywhere}.acs-val.status{font-size:18px}.green{color:#15803d}.amber{color:#a16207}
        .acs-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 15px}.acs-panel{overflow:hidden}.acs-toolbar{padding:17px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;border-bottom:1px solid #e2e8f0}
        .acs-search{display:flex;flex:1;gap:8px;min-width:0}.acs-search input{flex:1;min-width:0;border:1px solid #dbe3ef;border-radius:9px;padding:10px 12px;font-size:13px;outline-color:#2563eb}
        .acs-table-wrap{overflow-x:auto}.acs-table{width:100%;border-collapse:collapse;min-width:700px;table-layout:auto}.acs-table th{background:#f8fafc;font-size:11px;text-transform:uppercase;color:#64748b;text-align:left;padding:12px 16px}.acs-table td{padding:16px;border-bottom:1px solid #edf1f6;vertical-align:middle;font-size:12px}.acs-table tr:last-child td{border:0}.acs-identity{font-weight:750;font-size:13px}.acs-id{color:#64748b;font-size:11px;max-width:265px;overflow-wrap:anywhere;margin-top:5px}
        .acs-pill{display:inline-block;border-radius:20px;padding:5px 9px;background:#edf1f6;color:#52617a;font-size:11px;font-weight:750;white-space:nowrap}.acs-pill.recent{background:#dcfce7;color:#166534}.acs-pill.stale{background:#fef3c7;color:#92400e}
        .acs-empty{padding:50px 22px;text-align:center;color:#64748b}.acs-empty h2{color:#17233c;margin-bottom:9px}.acs-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px;border-top:1px solid #e2e8f0;flex-wrap:wrap}
        .acs-info{padding:19px;margin-bottom:17px}.acs-info dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px;margin-bottom:0}.acs-info dt{color:#64748b;font-size:11px;margin-bottom:6px}.acs-info dd{margin:0;overflow-wrap:anywhere;font-weight:650;font-size:13px}
        .acs-choice{display:flex;gap:7px;align-items:center;flex-wrap:wrap}.acs-confirm{display:flex;align-items:start;gap:6px;font-size:11px;color:#475569;max-width:240px}.acs-confirm input{margin-top:2px;accent-color:#2563eb}
        @media(max-width:800px){.acs-wrap{padding:18px}.acs-top{padding:0 18px}.acs-stat{padding:13px}.acs-stats{grid-template-columns:1fr}.acs-head{flex-wrap:wrap}.acs-info dl{grid-template-columns:1fr}}
        @media(max-width:570px){body{flex-direction:column}body .app-sidebar{width:100%;height:auto;min-height:0;position:static;flex:auto;max-height:220px;overflow:auto}.acs-main{width:100%}.acs-search{flex-basis:100%}.acs-user .acs-name{max-width:100px;overflow-wrap:anywhere}}
    </style>
    <link rel="stylesheet" href="{{ asset('khalifa/staff.css') }}?v=20261223-r2">
    @include('partials.ux-head')
</head>
<body class="kn-staff">
@include('partials.admin-sidebar')
<main class="acs-main">
    @include('partials.kn-topbar',['pageTitle'=>'Perangkat'])
    <section class="acs-wrap">
        @if(session('acs_success'))<div data-kn-flash="success" class="acs-alert success" role="status">{{ session('acs_success') }}</div>@endif
        @if(session('acs_error'))<div data-kn-flash="error" class="acs-alert error" role="alert">{{ session('acs_error') }}</div>@endif
        @if($errors->any())<div data-kn-validation class="acs-alert error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
        @yield('content')
    </section>
</main>
@include('partials.loading-overlay')
</body>
</html>
