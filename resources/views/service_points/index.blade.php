<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $companyName = \App\Support\PagePerformance::setting('company_name') ?? 'Khalifa Network';
        $highlightedId = session('highlight_service_point_id');
    @endphp

    <title>Titik Layanan | {{ $companyName }}</title>

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --bg: #f5f7fb;
            --surface: #ffffff;
            --text: #17233c;
            --muted: #71809a;
            --border: #e8edf5;
            --green: #16a34a;
            --red: #dc2626;
            --shadow: 0 8px 24px rgba(15, 23, 42, .045);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
        }

        .main {
            flex: 1;
            min-width: 0;
        }

        /* TOPBAR */
        .topbar {
            height: 72px;
            padding: 0 34px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #fff;
            border-bottom: 1px solid var(--border);
        }

        .topbar-label {
            color: var(--muted);
            font-size: 12px;
            font-weight: 500;
        }

        .profile {
            position: relative;
        }

        .profile-trigger {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 5px;
            border: 0;
            background: transparent;
            cursor: pointer;
            font-family: inherit;
            color: var(--text);
        }

        .profile-text {
            text-align: right;
            line-height: 1.5;
        }

        .profile-name {
            font-size: 12px;
            font-weight: 800;
        }

        .profile-role {
            color: var(--muted);
            font-size: 10px;
        }

        .avatar {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: #eaf1ff;
            color: var(--primary);
            font-weight: 800;
        }

        .profile-caret {
            color: var(--muted);
            font-size: 12px;
        }

        .dropdown-menu {
            position: absolute;
            display: none;
            top: 52px;
            right: 0;
            width: 230px;
            z-index: 1200;
            overflow: hidden;
            background: white;
            border: 1px solid var(--border);
            border-radius: 13px;
            box-shadow: 0 15px 35px rgba(15, 23, 42, .13);
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-header {
            padding: 14px 16px;
            background: #f8fafc;
            border-bottom: 1px solid var(--border);
        }

        .dropdown-user-name {
            font-size: 12px;
            font-weight: 800;
        }

        .dropdown-user-email {
            margin-top: 4px;
            color: var(--muted);
            font-size: 10px;
            overflow-wrap: anywhere;
        }

        .logout-button {
            width: 100%;
            padding: 13px 16px;
            border: 0;
            background: white;
            color: var(--red);
            text-align: left;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .logout-button:hover {
            background: #fff1f2;
        }

        /* CONTENT */
        .content {
            max-width: 1500px;
            padding: 32px 36px 50px;
            margin: 0 auto;
        }

        .page-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 25px;
        }

        .eyebrow {
            margin-bottom: 8px;
            color: var(--primary);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.1px;
            text-transform: uppercase;
        }

        .page-title {
            margin: 0;
            font-size: 27px;
            font-weight: 800;
            letter-spacing: -.7px;
        }

        .page-description {
            margin: 7px 0 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 16px;
            border: 0;
            border-radius: 10px;
            background: var(--primary);
            color: white;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: .2s;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }

        /* STATISTICS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 15px;
            margin-bottom: 23px;
        }

        .stat-card {
            min-height: 120px;
            padding: 19px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 15px;
            box-shadow: var(--shadow);
        }

        .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .stat-label {
            color: var(--muted);
            font-size: 10px;
            font-weight: 700;
        }

        .stat-icon {
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: #eff6ff;
            color: var(--primary);
            font-size: 15px;
            font-weight: 800;
        }

        .stat-icon.green {
            background: #ecfdf3;
            color: var(--green);
        }

        .stat-icon.purple {
            background: #f3e8ff;
            color: #9333ea;
        }

        .stat-icon.orange {
            background: #fff7ed;
            color: #ea580c;
        }

        .stat-value {
            margin-top: 12px;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -.7px;
        }

        .stat-note {
            margin-top: 4px;
            color: var(--muted);
            font-size: 10px;
        }

        /* ALERT */
        .alert {
            margin-bottom: 18px;
            padding: 13px 16px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.6;
        }

        .alert-success {
            border: 1px solid #bbf7d0;
            background: #f0fdf4;
            color: #15803d;
        }

        .alert-error {
            border: 1px solid #fecaca;
            background: #fef2f2;
            color: #b91c1c;
        }

        /* TABLE PANEL */
        .panel {
            overflow: hidden;
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: var(--shadow);
        }

        .panel-header {
            padding: 20px 21px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .panel-title {
            margin: 0;
            font-size: 14px;
            font-weight: 800;
        }

        .panel-subtitle {
            margin-top: 5px;
            color: var(--muted);
            font-size: 10px;
        }

        .toolbar {
            padding: 0 21px 17px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .filter-list {
            display: flex;
            align-items: center;
            gap: 7px;
            flex-wrap: wrap;
        }

        .filter-chip {
            display: inline-flex;
            align-items: center;
            padding: 8px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: white;
            color: #64748b;
            font-size: 10px;
            font-weight: 700;
            text-decoration: none;
            transition: .2s;
        }

        .filter-chip:hover {
            border-color: #bfdbfe;
            color: var(--primary);
        }

        .filter-chip.active {
            border-color: var(--primary);
            background: var(--primary);
            color: white;
        }

        .search-form {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .search-input {
            width: 220px;
            max-width: 100%;
            padding: 9px 12px;
            border: 1px solid var(--border);
            border-radius: 9px;
            outline: none;
            font-family: inherit;
            font-size: 11px;
        }

        .search-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .08);
        }

        .btn-search {
            padding: 9px 13px;
            border: 0;
            border-radius: 9px;
            background: #eff6ff;
            color: var(--primary);
            font-family: inherit;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            white-space: nowrap;
        }

        thead {
            background: #f8fafc;
        }

        th {
            padding: 13px 19px;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            color: #8491a7;
            text-align: left;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .6px;
            text-transform: uppercase;
        }

        td {
            padding: 15px 19px;
            border-bottom: 1px solid #f0f2f6;
            font-size: 11px;
            vertical-align: middle;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        tbody tr:hover td {
            background: #fbfdff;
        }

        .point-info {
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .point-avatar {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            border-radius: 11px;
            background: #eff6ff;
            color: var(--primary);
            font-size: 13px;
            font-weight: 800;
        }

        .point-name {
            font-size: 11px;
            font-weight: 800;
            color: var(--text);
        }

        .point-description {
            margin-top: 4px;
            color: var(--muted);
            font-size: 9px;
        }

        .count-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 27px;
            height: 25px;
            padding: 0 8px;
            border-radius: 7px;
            background: #eff6ff;
            color: var(--primary);
            font-size: 10px;
            font-weight: 800;
        }

        .count-badge.purple {
            background: #f3e8ff;
            color: #9333ea;
        }

        .action-group {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 30px;
            padding: 0 9px;
            border: 1px solid var(--border);
            border-radius: 7px;
            background: white;
            color: #526078;
            font-family: inherit;
            font-size: 10px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: .2s;
        }

        .action-btn:hover {
            border-color: #bfdbfe;
            background: #eff6ff;
            color: var(--primary);
        }

        .action-btn.danger {
            color: var(--red);
        }

        .action-btn.danger:hover {
            border-color: #fecaca;
            background: #fef2f2;
        }

        .action-btn:disabled {
            opacity: .35;
            cursor: not-allowed;
        }

        .empty-state {
            padding: 45px 20px;
            text-align: center;
            color: var(--muted);
        }

        .empty-icon {
            width: 45px;
            height: 45px;
            display: grid;
            place-items: center;
            margin: 0 auto 12px;
            border-radius: 13px;
            background: #f1f5f9;
            color: #94a3b8;
            font-size: 20px;
        }

        .empty-title {
            color: var(--text);
            font-size: 12px;
            font-weight: 800;
        }

        .empty-description {
            margin-top: 5px;
            font-size: 10px;
        }

        /* HIGHLIGHT DATA */
        .service-point-row.crud-highlight td {
            background: #eff6ff;
            animation: pointHighlight 1.4s ease-in-out 2;
        }

        @keyframes pointHighlight {
            0%, 100% { background: #eff6ff; }
            50% { background: #dbeafe; }
        }

        .crud-highlight-label {
            display: inline-block;
            margin-top: 6px;
            padding: 4px 7px;
            border-radius: 5px;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 8px;
            font-weight: 800;
        }

        /* MODAL */
        .modal {
            position: fixed;
            inset: 0;
            z-index: 3000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: rgba(15, 23, 42, .48);
            backdrop-filter: blur(4px);
        }

        .modal.show {
            display: flex;
        }

        .modal-card {
            width: 440px;
            max-width: 100%;
            padding: 25px;
            border: 1px solid rgba(255,255,255,.5);
            border-radius: 17px;
            background: white;
            box-shadow: 0 25px 70px rgba(15, 23, 42, .2);
            animation: modalEnter .18s ease-out;
        }

        @keyframes modalEnter {
            from {
                opacity: 0;
                transform: translateY(9px) scale(.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 21px;
        }

        .modal-title {
            margin: 0;
            font-size: 17px;
            font-weight: 800;
        }

        .modal-description {
            margin-top: 6px;
            color: var(--muted);
            font-size: 10px;
            line-height: 1.6;
        }

        .modal-close {
            width: 29px;
            height: 29px;
            border: 0;
            border-radius: 8px;
            background: #f1f5f9;
            color: #64748b;
            font-size: 17px;
            cursor: pointer;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #475569;
            font-size: 10px;
            font-weight: 800;
        }

        .form-input {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #dfe5ef;
            border-radius: 9px;
            outline: none;
            font-family: inherit;
            font-size: 12px;
        }

        .form-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .08);
        }

        .field-error {
            display: block;
            margin-top: 7px;
            color: var(--red);
            font-size: 10px;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 23px;
        }

        .btn-secondary {
            padding: 10px 15px;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: white;
            color: #64748b;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-secondary:hover {
            background: #f8fafc;
        }

        @media (max-width: 1100px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 720px) {
            .topbar {
                height: 62px;
                padding: 0 17px;
            }

            .topbar-label {
                display: none;
            }

            .content {
                padding: 23px 15px 35px;
            }

            .page-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .page-title {
                font-size: 23px;
            }

            .stats-grid {
                gap: 10px;
            }

            .stat-card {
                min-height: 105px;
                padding: 14px;
            }

            .stat-value {
                font-size: 20px;
            }

            .toolbar {
                align-items: stretch;
                flex-direction: column;
            }

            .search-form {
                width: 100%;
            }

            .search-input {
                flex: 1;
                width: 100%;
            }

            .panel-header {
                padding: 17px 15px;
            }

            th, td {
                padding: 12px 14px;
            }
        }

        @media (max-width: 420px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }

            .stat-label {
                font-size: 9px;
            }

            .stat-value {
                font-size: 18px;
            }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('khalifa/staff.css') }}?v=20261223-r2">
    @include('partials.ux-head')
</head>

<body class="kn-staff">

    @include('partials.admin-sidebar')

    <div class="main">

        <!-- TOPBAR -->
        @include('partials.kn-topbar',['pageTitle'=>'Titik Layanan'])

        <!-- MAIN CONTENT -->
        <main class="content">

            <div class="page-heading">
                <div>
                    <div class="eyebrow">ADMIN / MANAJEMEN DATA</div>

                    <h1 class="page-title">Titik Layanan</h1>

                    <p class="page-description">
                        Kelola wilayah layanan dan pantau jumlah pelanggan serta kolektor di setiap titik.
                    </p>
                </div>

                <button type="button" class="btn-primary" onclick="openCreatePointModal()">
                    <span>＋</span> Tambah Titik Layanan
                </button>
            </div>

            <!-- STATISTIK -->
            <section class="stats-grid">

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-label">TOTAL TITIK LAYANAN</div>
                        <div class="stat-icon">⌖</div>
                    </div>
                    <div class="stat-value">{{ number_format($totalTitik, 0, ',', '.') }}</div>
                    <div class="stat-note">Wilayah layanan terdaftar</div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-label">TOTAL PELANGGAN</div>
                        <div class="stat-icon green">@include('partials.kn-icon',['name'=>'users'])</div>
                    </div>
                    <div class="stat-value">{{ number_format($totalPelanggan, 0, ',', '.') }}</div>
                    <div class="stat-note">Pelanggan yang memiliki titik layanan</div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-label">TOTAL KOLEKTOR</div>
                        <div class="stat-icon purple">@include('partials.kn-icon',['name'=>'store'])</div>
                    </div>
                    <div class="stat-value">{{ number_format($totalKolektor, 0, ',', '.') }}</div>
                    <div class="stat-note">Kolektor terdaftar</div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-label">PEMASUKAN BULAN INI</div>
                        <div class="stat-icon orange">Rp</div>
                    </div>
                    <div class="stat-value" style="font-size:20px;">
                        Rp{{ number_format($totalPendapatan, 0, ',', '.') }}
                    </div>
                    <div class="stat-note">{{ now()->translatedFormat('F Y') }}</div>
                </div>

            </section>

            <!-- NOTIFIKASI -->
            @if(session('success'))
                <div data-kn-flash="success" class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div data-kn-flash="error" class="alert alert-error">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div data-kn-validation class="alert alert-error">
                    Periksa kembali nama titik layanan. Pastikan nama sudah diisi dan tidak sama dengan titik lain.
                </div>
            @endif

            <!-- TABEL TITIK LAYANAN -->
            <section class="panel">

                <div class="panel-header">
                    <div>
                        <h2 class="panel-title">Daftar Titik Layanan</h2>
                        <div class="panel-subtitle">
                            Data wilayah pelayanan {{ $companyName }}
                        </div>
                    </div>
                </div>

                <div class="toolbar">

                    <!-- FILTER TITIK -->
                    <div class="filter-list">

                        <a
                            href="{{ route('service-points.index', request()->filled('search') ? ['search' => request('search')] : []) }}"
                            class="filter-chip {{ !request('point') ? 'active' : '' }}"
                        >
                            Semua Titik
                        </a>

                        @foreach($allServicePoints as $filterPoint)
                            <a
                                href="{{ route('service-points.index', array_filter([
                                    'point' => $filterPoint->id,
                                    'search' => request('search')
                                ])) }}"
                                class="filter-chip {{ request('point') == $filterPoint->id ? 'active' : '' }}"
                            >
                                {{ $filterPoint->name }}
                            </a>
                        @endforeach

                    </div>

                    <!-- PENCARIAN -->
                    <form method="GET" action="{{ route('service-points.index') }}" class="search-form">

                        @if(request('point'))
                            <input type="hidden" name="point" value="{{ request('point') }}">
                        @endif

                        <input
                            type="text"
                            name="search"
                            class="search-input"
                            value="{{ request('search') }}"
                            placeholder="Cari titik layanan..."
                        >

                        <button type="submit" class="btn-search">Cari</button>

                    </form>

                </div>

                <div class="table-wrap">
                    <table>

                        <thead>
                            <tr>
                                <th>TITIK LAYANAN</th>
                                <th>PELANGGAN</th>
                                <th>KOLEKTOR</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($servicePoints as $point)

                                @php
                                    $isHighlighted = (int) $highlightedId === (int) $point->id;
                                    $hasRelations = $point->pelanggan_count > 0 || $point->collectors_count > 0;
                                @endphp

                                <tr
                                    class="service-point-row {{ $isHighlighted ? 'crud-highlight' : '' }}"
                                    data-id="{{ $point->id }}"
                                >

                                    <td>
                                        <div class="point-info">

                                            <div class="point-avatar">
                                                {{ strtoupper(substr($point->name, 0, 1)) }}
                                            </div>

                                            <div>
                                                <div class="point-name">{{ $point->name }}</div>

                                                <div class="point-description">
                                                    Wilayah layanan internet
                                                </div>

                                                @if($isHighlighted)
                                                    <span class="crud-highlight-label" data-highlight-badge>
                                                        {{ session('highlight_label', 'BERHASIL DIPROSES') }}
                                                    </span>
                                                @endif
                                            </div>

                                        </div>
                                    </td>

                                    <td>
                                        <span class="count-badge">
                                            {{ number_format($point->pelanggan_count, 0, ',', '.') }}
                                        </span>
                                        <span style="color:#71809a; margin-left:4px;">pelanggan</span>
                                    </td>

                                    <td>
                                        <span class="count-badge purple">
                                            {{ number_format($point->collectors_count, 0, ',', '.') }}
                                        </span>
                                        <span style="color:#71809a; margin-left:4px;">kolektor</span>
                                    </td>

                                    <td>
                                        <div class="action-group">

                                            <a
                                                href="{{ route('service-points.show', $point->id) }}"
                                                class="action-btn"
                                            >
                                                Detail
                                            </a>

                                            <button
                                                type="button"
                                                class="action-btn"
                                                data-id="{{ $point->id }}"
                                                data-name="{{ $point->name }}"
                                                data-update-url="{{ route('service-points.update', $point->id) }}"
                                                onclick="openEditPointModal(this)"
                                            >
                                                Edit
                                            </button>

                                            <form
                                                action="{{ route('service-points.destroy', $point->id) }}"
                                                method="POST"
                                                onsubmit="return confirm('Yakin ingin menghapus titik layanan {{ $point->name }}?')"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="action-btn danger"
                                                    title="{{ $hasRelations ? 'Titik masih memiliki pelanggan atau kolektor' : 'Hapus titik layanan' }}"
                                                    {{ $hasRelations ? 'disabled' : '' }}
                                                >
                                                    Hapus
                                                </button>
                                            </form>

                                        </div>
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">
                                            <div class="empty-icon">⌖</div>

                                            <div class="empty-title">
                                                {{ request('search') || request('point') ? 'Data tidak ditemukan' : 'Belum ada titik layanan' }}
                                            </div>

                                            <div class="empty-description">
                                                {{ request('search') || request('point') ? 'Coba gunakan kata kunci atau filter lain.' : 'Tambahkan titik layanan untuk mulai mengelola wilayah.' }}
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>
                </div>

            </section>

        </main>
    </div>

    <!-- MODAL TAMBAH / EDIT -->
    <div class="modal" id="pointModal">

        <div class="modal-card">

            <div class="modal-top">
                <div>
                    <h3 class="modal-title" id="pointModalTitle">Tambah Titik Layanan</h3>

                    <div class="modal-description" id="pointModalDescription">
                        Masukkan nama wilayah layanan yang akan didaftarkan.
                    </div>
                </div>

                <button type="button" class="modal-close" onclick="closePointModal()">
                    ×
                </button>
            </div>

            <form
                id="pointForm"
                action="{{ route('service-points.store') }}"
                method="POST"
            >
                @csrf

                <input type="hidden" name="_method" id="pointMethod" value="PUT" disabled>

                <input
                    type="hidden"
                    name="editing_service_point_id"
                    id="editingPointId"
                    value="{{ old('editing_service_point_id') }}"
                >

                <label for="pointName" class="form-label">Nama Titik Layanan</label>

                <input
                    type="text"
                    name="name"
                    id="pointName"
                    class="form-input"
                    value="{{ old('name') }}"
                    placeholder="Contoh: Kp. Semi"
                    maxlength="255"
                    required
                >

                @error('name')
                    <span class="field-error">{{ $message }}</span>
                @enderror

                <div class="modal-actions">

                    <button
                        type="button"
                        class="btn-secondary"
                        onclick="closePointModal()"
                    >
                        Batal
                    </button>

                    <button type="submit" class="btn-primary" id="pointSubmitButton">
                        Simpan
                    </button>

                </div>

            </form>

        </div>
    </div>

    <script>
        // PROFILE DROPDOWN


        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {

                closePointModal();
            }
        });

        // MODAL TAMBAH
        const pointModal = document.getElementById('pointModal');
        const pointForm = document.getElementById('pointForm');
        const pointName = document.getElementById('pointName');
        const pointMethod = document.getElementById('pointMethod');
        const editingPointId = document.getElementById('editingPointId');

        const storeUrl = @json(route('service-points.store'));
        const updateBaseUrl = @json(url('/titik-layanan'));

        function openCreatePointModal() {
            pointForm.reset();

            pointForm.action = storeUrl;
            pointMethod.disabled = true;
            editingPointId.value = '';

            document.getElementById('pointModalTitle').textContent = 'Tambah Titik Layanan';

            document.getElementById('pointModalDescription').textContent =
                'Masukkan nama wilayah layanan yang akan didaftarkan.';

            document.getElementById('pointSubmitButton').textContent = 'Simpan';

            pointModal.classList.add('show');

            setTimeout(() => pointName.focus(), 100);
        }

        // MODAL EDIT
        function openEditPointModal(button) {
            pointForm.reset();

            const id = button.dataset.id;
            const name = button.dataset.name;
            const updateUrl = button.dataset.updateUrl;

            pointForm.action = updateUrl;
            pointMethod.disabled = false;
            editingPointId.value = id;
            pointName.value = name;

            document.getElementById('pointModalTitle').textContent = 'Edit Titik Layanan';

            document.getElementById('pointModalDescription').textContent =
                'Perbarui nama titik layanan yang dipilih.';

            document.getElementById('pointSubmitButton').textContent = 'Simpan Perubahan';

            pointModal.classList.add('show');

            setTimeout(() => {
                pointName.focus();
                pointName.select();
            }, 100);
        }

        function closePointModal() {
            pointModal.classList.remove('show');
        }

        pointModal.addEventListener('click', function(event) {
            if (event.target === pointModal) {
                closePointModal();
            }
        });

        // Buka kembali modal jika validasi nama gagal
        const hasNameError = @json($errors->has('name'));
        const oldEditingId = @json(old('editing_service_point_id'));
        const oldPointName = @json(old('name', ''));

        if (hasNameError) {
            if (oldEditingId) {
                pointForm.action = `${updateBaseUrl}/${oldEditingId}`;
                pointMethod.disabled = false;
                editingPointId.value = oldEditingId;

                document.getElementById('pointModalTitle').textContent = 'Edit Titik Layanan';
                document.getElementById('pointModalDescription').textContent =
                    'Periksa kembali nama titik layanan.';

                document.getElementById('pointSubmitButton').textContent = 'Simpan Perubahan';
            } else {
                pointForm.action = storeUrl;
                pointMethod.disabled = true;
                editingPointId.value = '';

                document.getElementById('pointModalTitle').textContent = 'Tambah Titik Layanan';
                document.getElementById('pointModalDescription').textContent =
                    'Periksa kembali nama titik layanan.';

                document.getElementById('pointSubmitButton').textContent = 'Simpan';
            }

            pointName.value = oldPointName;
            pointModal.classList.add('show');
        }

        // HIGHLIGHT DATA BARU / DIPERBARUI
        const highlightedPointId = @json($highlightedId);

        if (highlightedPointId !== null) {
            const highlightedRow = Array.from(
                document.querySelectorAll('.service-point-row')
            ).find(row => row.dataset.id === String(highlightedPointId));

            if (highlightedRow) {
                setTimeout(() => {
                    if (!window.KhalifaUX?.restoring) highlightedRow.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                }, 150);

                setTimeout(() => {
                    highlightedRow.classList.remove('crud-highlight');

                    const badge = highlightedRow.querySelector('[data-highlight-badge]');

                    if (badge) {
                        badge.remove();
                    }
                }, 4000);
            }
        }
    </script>

    @include('partials.loading-overlay')

</body>
</html>