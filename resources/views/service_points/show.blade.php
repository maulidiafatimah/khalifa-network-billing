<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        {{ $servicePoint->name }} |
        {{ \App\Support\PagePerformance::setting('company_name') ?? 'NetManage' }}
    </title>

    <style>
        :root {
            --primary: #2563eb;
            --sidebar: #0f1b33;
            --bg: #f5f7fb;
            --text: #17233c;
            --muted: #71809a;
            --border: #e6ebf2;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            display: flex;
            min-height: 100vh;
            background: var(--bg);
            color: var(--text);
        }

        .sidebar {
            width: 250px;
            background: var(--sidebar);
            color: white;
            min-height: 100vh;
            padding: 22px 14px;
            flex-shrink: 0;
        }

        .brand {
            padding: 4px 14px 25px;
            margin-bottom: 18px;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }

        .brand-name {
            font-size: 17px;
            font-weight: 800;
        }

        .brand-subtitle {
            color: #91a0bb;
            font-size: 11px;
            margin-top: 4px;
        }

        .nav-title {
            color: #7182a1;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1px;
            padding: 0 14px 9px;
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            height: 44px;
            padding: 0 14px;
            margin-bottom: 4px;
            border-radius: 10px;
            color: #cbd5e1;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .menu-item:hover {
            background: rgba(255,255,255,.06);
            color: white;
        }

        .menu-item.active {
            background: var(--primary);
            color: white;
        }

        .main {
            flex: 1;
            min-width: 0;
        }

        .topbar {
            height: 70px;
            background: white;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 34px;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .profile-name {
            font-size: 13px;
            font-weight: 700;
            text-align: right;
        }

        .profile-role {
            font-size: 10px;
            color: var(--muted);
            text-align: right;
        }

        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: #e8efff;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
        }

        .content {
            padding: 34px 38px 50px;
        }

        .back {
            display: inline-block;
            text-decoration: none;
            color: var(--primary);
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .header {
            margin-bottom: 25px;
        }

        .eyebrow {
            color: var(--primary);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .8px;
            margin-bottom: 7px;
        }

        h1 {
            margin: 0;
            font-size: 30px;
        }

        .desc {
            margin-top: 6px;
            color: var(--muted);
            font-size: 13px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px;
        }

        .label {
            color: var(--muted);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .value {
            margin-top: 10px;
            font-size: 27px;
            font-weight: 800;
        }

        .panel {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 20px;
        }

        .panel-title {
            padding: 18px 20px;
            border-bottom: 1px solid var(--border);
            font-size: 15px;
            font-weight: 800;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 13px 18px;
            font-size: 10px;
            color: var(--muted);
            border-bottom: 1px solid var(--border);
        }

        td {
            padding: 15px 18px;
            font-size: 13px;
            border-bottom: 1px solid #f0f2f6;
        }

        .badge {
            display: inline-block;
            background: #eaf9f0;
            color: #15803d;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 800;
        }

        .muted {
            color: var(--muted);
            font-size: 11px;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: var(--muted);
        }
    </style>
    <link rel="stylesheet" href="{{ asset('khalifa/staff.css') }}?v=20261223-r2">
    @include('partials.ux-head')
</head>

<body class="kn-staff">

    @include('partials.admin-sidebar')

    <main class="main">

        @include('partials.kn-topbar',['pageTitle'=>'Detail Titik Layanan'])


        <div class="content">

            <a href="{{ route('service-points.index') }}" class="back">
                Kembali ke Titik Layanan
            </a>

            <div class="header">

                <div class="eyebrow">
                    TITIK LAYANAN
                </div>

                <h1>
                    {{ $servicePoint->name }}
                </h1>

                <div class="desc">
                    Informasi pelanggan dan Kolektor pada titik layanan ini.
                </div>

            </div>


            <div class="stats">

                <div class="stat">
                    <div class="label">
                        Pelanggan
                    </div>

                    <div class="value">
                        {{ $servicePoint->pelanggan->count() }}
                    </div>
                </div>

                <div class="stat">
                    <div class="label">
                        Kolektor
                    </div>

                    <div class="value">
                        {{ $servicePoint->collectors->count() }}
                    </div>
                </div>

                <div class="stat">
                    <div class="label">
                        Status
                    </div>

                    <div class="value" style="font-size:18px; color:#16a34a;">
                        Aktif
                    </div>
                </div>

            </div>


            <div class="panel">

                <div class="panel-title">
                    Kolektor di {{ $servicePoint->name }}
                </div>

                <div class="table-responsive"><table>

                    <thead>
                        <tr>
                            <th>KOLEKTOR</th>
                            <th>WARUNG</th>
                            <th>PELANGGAN</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($servicePoint->collectors as $collector)

                            <tr>

                                <td>
                                    <strong>
                                        {{ $collector->user->name }}
                                    </strong>
                                </td>

                                <td>
                                    {{ $collector->warung_name }}
                                </td>

                                <td>
                                    {{ $collector->pelanggan->count() }} pelanggan
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="3" class="empty">
                                    Belum ada Kolektor di titik layanan ini.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table></div>

            </div>


            <div class="panel">

                <div class="panel-title">
                    Daftar Pelanggan
                </div>

                <div class="table-responsive"><table>

                    <thead>
                        <tr>
                            <th>NAMA PELANGGAN</th>
                            <th>PAKET</th>
                            <th>JATUH TEMPO</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($servicePoint->pelanggan as $customer)

                            <tr>

                                <td>
                                    <strong>
                                        {{ $customer->customer_name }}
                                    </strong>

                                    <div class="muted">
                                        {{ $customer->phone }}
                                    </div>
                                </td>

                                <td>
                                    {{ $customer->paket->package_name ?? '-' }}
                                </td>

                                <td>
                                    Tanggal {{ $customer->due_date ?? '-' }}
                                </td>

                                <td>
                                    <span class="badge">
                                        {{ strtoupper($customer->status) }}
                                    </span>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="4" class="empty">
                                    Belum ada pelanggan di titik layanan ini.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table></div>

            </div>

        </div>

    </main>

    @include('partials.loading-overlay')
</body>
</html>