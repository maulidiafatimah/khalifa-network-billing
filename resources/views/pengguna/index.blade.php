<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $companyName = \App\Support\PagePerformance::setting('company_name') ?? 'Khalifa Network';
        $highlightedId = session('highlight_user_id');
    @endphp

    <title>Manajemen Pengguna | {{ $companyName }}</title>

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --bg: #f5f7fb;
            --surface: #fff;
            --text: #17233c;
            --muted: #71809a;
            --border: #e8edf5;
            --green: #16a34a;
            --red: #dc2626;
            --purple: #9333ea;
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
            color: var(--text);
            font-family: inherit;
            cursor: pointer;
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
            top: 52px;
            right: 0;
            z-index: 1200;
            display: none;
            width: 230px;
            overflow: hidden;
            background: #fff;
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
            background: #fff;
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
            color: #fff;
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

        /* ALERT */
        .alert {
            margin-bottom: 17px;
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

        /* STATISTICS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 15px;
            margin-bottom: 23px;
        }

        .stat-card {
            min-height: 116px;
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
            font-size: 13px;
            font-weight: 800;
        }

        .stat-icon.green {
            background: #ecfdf3;
            color: var(--green);
        }

        .stat-icon.purple {
            background: #f3e8ff;
            color: var(--purple);
        }

        .stat-icon.orange {
            background: #fff7ed;
            color: #ea580c;
        }

        .stat-value {
            margin-top: 12px;
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -.7px;
        }

        .stat-note {
            margin-top: 4px;
            color: var(--muted);
            font-size: 10px;
        }

        /* TABLE */
        .panel {
            overflow: hidden;
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: var(--shadow);
        }

        .panel-header {
            padding: 19px 21px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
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

        .panel-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 36px;
            padding: 0 12px;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: white;
            color: #526078;
            font-family: inherit;
            font-size: 10px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-secondary:hover {
            background: #f8fafc;
        }

        .btn-light-green {
            background: #ecfdf3;
            color: #15803d;
            border-color: #dcfce7;
        }

        .toolbar {
            padding: 0 21px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .search-input {
            width: 250px;
            max-width: 100%;
            padding: 10px 12px;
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

        .filter-select {
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: white;
            color: #526078;
            font-family: inherit;
            font-size: 11px;
            outline: none;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 760px;
            border-collapse: collapse;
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

        .user-info {
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .user-avatar {
            width: 37px;
            height: 37px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            border-radius: 11px;
            background: #eff6ff;
            color: var(--primary);
            font-size: 12px;
            font-weight: 800;
        }

        .user-name {
            color: var(--text);
            font-size: 11px;
            font-weight: 800;
        }

        .user-email {
            margin-top: 4px;
            color: var(--muted);
            font-size: 9px;
        }

        .username-text {
            color: #526078;
            font-size: 10px;
            font-weight: 600;
        }

        .role-badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 9px;
            border-radius: 20px;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 9px;
            font-weight: 800;
        }

        .role-admin {
            background: #ede9fe;
            color: #6d28d9;
        }

        .role-manager {
            background: #e0f2fe;
            color: #0369a1;
        }

        .role-kolektor {
            background: #dcfce7;
            color: #166534;
        }

        .role-pelanggan {
            background: #f1f5f9;
            color: #475569;
        }

        .actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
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
            cursor: pointer;
            text-decoration: none;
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

        .current-account {
            color: #15803d;
            font-size: 9px;
            font-weight: 700;
        }

        .empty-state {
            padding: 40px 20px;
            text-align: center;
            color: var(--muted);
            font-size: 11px;
        }

        .pagination {
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-top: 1px solid var(--border);
        }

        .pagination-info {
            color: var(--muted);
            font-size: 10px;
        }

        .pagination-actions {
            display: flex;
            gap: 6px;
        }

        .page-btn {
            min-width: 31px;
            height: 30px;
            border: 1px solid var(--border);
            border-radius: 7px;
            background: #fff;
            color: #526078;
            font-family: inherit;
            font-size: 10px;
            font-weight: 700;
            cursor: pointer;
        }

        .page-btn:disabled {
            opacity: .35;
            cursor: not-allowed;
        }

        /* HIGHLIGHT */
        .user-row.crud-highlight td {
            background: #eff6ff;
            animation: userHighlight 1.4s ease-in-out 2;
        }

        @keyframes userHighlight {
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
            width: 470px;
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
            width: 30px;
            height: 30px;
            border: 0;
            border-radius: 8px;
            background: #f1f5f9;
            color: #64748b;
            font-size: 17px;
            cursor: pointer;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .form-group {
            min-width: 0;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            color: #475569;
            font-size: 10px;
            font-weight: 800;
        }

        .form-control {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #dfe5ef;
            border-radius: 9px;
            outline: none;
            background: white;
            color: var(--text);
            font-family: inherit;
            font-size: 11px;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .08);
        }

        .form-hint {
            margin-top: 6px;
            color: var(--muted);
            font-size: 9px;
            line-height: 1.5;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 22px;
        }

        .btn-cancel {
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

        .btn-cancel:hover {
            background: #f8fafc;
        }

        @media (max-width: 1100px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .topbar {
                height: 62px;
                padding: 0 16px;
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

            .toolbar {
                align-items: stretch;
                flex-direction: column;
            }

            .search-input {
                width: 100%;
            }

            .filter-select {
                width: 100%;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }
        }

        @media (max-width: 420px) {
            .stats-grid {
                gap: 9px;
            }

            .stat-card {
                min-height: 105px;
                padding: 13px;
            }

            .stat-value {
                font-size: 21px;
            }

            .stat-label {
                font-size: 9px;
            }

            .panel-header {
                align-items: flex-start;
                flex-direction: column;
                padding: 16px;
            }

            .panel-actions {
                width: 100%;
            }

            .panel-actions > * {
                flex: 1;
            }

            .pagination {
                align-items: flex-start;
                flex-direction: column;
                padding: 13px 15px;
            }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('khalifa/staff.css') }}?v=20261223-r2">
    @include('partials.ux-head')
</head>

<body class="kn-staff">

    @include('partials.admin-sidebar')

    <main class="main">

        <!-- TOPBAR -->
        @include('partials.kn-topbar',['pageTitle'=>'Pengguna'])

        <section class="content">

            <!-- PAGE HEADER -->
            <div class="page-heading">
                <div>
                    <div class="eyebrow">ADMIN / MANAJEMEN SISTEM</div>

                    <h1 class="page-title">Pengguna</h1>

                    <p class="page-description">
                        Kelola akun dan hak akses pengguna {{ $companyName }}.
                    </p>
                </div>

                <button type="button" class="btn-primary" onclick="openCreateModal()">
                    ＋ Tambah Pengguna
                </button>
            </div>

            <!-- ALERT -->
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
                    Periksa kembali data yang dimasukkan:

                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <!-- STATISTICS -->
            <section class="stats-grid">

                <div class="stat-card" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'users','kind'=>'admin'], false) }}">
                    <div class="stat-top">
                        <div class="stat-label">TOTAL ADMIN</div>
                        <div class="stat-icon purple">A</div>
                    </div>
                    <div class="stat-value">{{ number_format($userCounts['admin'], 0, ',', '.') }}</div>
                    <div class="stat-note">Pengelola sistem</div>
                </div>

                <div class="stat-card" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'users','kind'=>'manager'], false) }}">
                    <div class="stat-top">
                        <div class="stat-label">TOTAL MANAGER</div>
                        <div class="stat-icon">M</div>
                    </div>
                    <div class="stat-value">{{ number_format($userCounts['manager'], 0, ',', '.') }}</div>
                    <div class="stat-note">Pemantau operasional</div>
                </div>

                <div class="stat-card" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'users','kind'=>'kolektor'], false) }}">
                    <div class="stat-top">
                        <div class="stat-label">TOTAL KOLEKTOR</div>
                        <div class="stat-icon green">K</div>
                    </div>
                    <div class="stat-value">{{ number_format($userCounts['kolektor'], 0, ',', '.') }}</div>
                    <div class="stat-note">Warung mitra</div>
                </div>

                <div class="stat-card" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'users','kind'=>'pelanggan'], false) }}">
                    <div class="stat-top">
                        <div class="stat-label">TOTAL PELANGGAN</div>
                        <div class="stat-icon orange">P</div>
                    </div>
                    <div class="stat-value">{{ number_format($userCounts['pelanggan'], 0, ',', '.') }}</div>
                    <div class="stat-note">Akun portal pelanggan</div>
                </div>

            </section>

            <!-- USER TABLE -->
            <section class="panel">

                <div class="panel-header">
                    <div>
                        <h2 class="panel-title">Daftar Akun Pengguna</h2>
                        <div class="panel-subtitle">
                            Informasi akun dan hak akses setiap pengguna.
                        </div>
                    </div>

                    <div class="panel-actions">
                        <a href="{{ route('kolektor-mitra.index') }}" class="btn-secondary btn-light-green">
                            Kelola Kolektor
                        </a>

                        <button type="button" class="btn-primary" onclick="openCreateModal()">
                            ＋ Tambah Akun
                        </button>
                    </div>
                </div>

                <!-- SEARCH & FILTER -->
                <div class="toolbar">
                    <input
                        type="search"
                        id="userSearch"
                        class="search-input"
                        placeholder="Cari nama atau username..."
                    >

                    <select id="roleFilter" class="filter-select">
                        <option value="">Semua Role</option>
                        <option value="admin">Admin</option>
                        <option value="manager">Manager</option>
                        <option value="kolektor">Kolektor</option>
                        <option value="pelanggan">Pelanggan</option>
                    </select>
                </div>

                <!-- TABLE -->
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>PENGGUNA</th>
                                <th>USERNAME</th>
                                <th>ROLE</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>

                        <tbody id="userTableBody">

                            @forelse($users as $user)

                                @php
                                    $isHighlighted = (int) $highlightedId === (int) $user->id;
                                @endphp

                                <tr
                                    class="user-row {{ $isHighlighted ? 'crud-highlight' : '' }}"
                                    data-user-row
                                    data-id="{{ $user->id }}"
                                    data-role="{{ $user->role }}"
                                    data-search="{{ strtolower($user->name . ' ' . $user->username . ' ' . ($user->email ?? '')) }}"
                                >

                                    <td>
                                        <div class="user-info">

                                            <div class="user-avatar">
                                                {{ strtoupper(substr($user->name, 0, 1)) }}
                                            </div>

                                            <div>
                                                <div class="user-name">{{ $user->name }}</div>

                                                <div class="user-email">
                                                    {{ $user->email ?? '-' }}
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
                                        <span class="username-text">{{ $user->username }}</span>
                                    </td>

                                    <td>
                                        <span class="role-badge role-{{ $user->role }}">
                                            {{ strtoupper($user->role) }}
                                        </span>
                                    </td>

                                    <td>
                                        <div class="actions">

                                            @if(in_array($user->role, ['admin', 'manager']) && (int) $user->id !== (int) auth()->id())

                                                <button
                                                    type="button"
                                                    class="action-btn"
                                                    data-id="{{ $user->id }}"
                                                    data-name="{{ $user->name }}"
                                                    data-role="{{ $user->role }}"
                                                    data-update-url="{{ route('settings.users.update', $user->id) }}"
                                                    onclick="openRoleModal(this)"
                                                >
                                                    Edit Role
                                                </button>

                                            @elseif($user->role === 'kolektor')

                                                <a
                                                    href="{{ route('kolektor-mitra.index') }}"
                                                    class="action-btn"
                                                >
                                                    Kelola
                                                </a>

                                            @elseif((int) $user->id === (int) auth()->id())

                                                <span class="current-account">AKUN AKTIF</span>

                                            @else

                                                <span style="color:#94a3b8;">—</span>

                                            @endif

                                            @if((int) $user->id !== (int) auth()->id() && $user->role !== 'kolektor')

                                                <form
                                                    action="{{ route('settings.users.destroy', $user->id) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('Yakin ingin menghapus akun {{ $user->name }}?')"
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit" class="action-btn danger">
                                                        Hapus
                                                    </button>
                                                </form>

                                            @endif

                                        </div>
                                    </td>

                                </tr>

                            @empty

                            @endforelse

                        </tbody>
                    </table>

                    <div class="empty-state" id="emptyUsers" style="{{ $users->isEmpty() ? '' : 'display:none;' }}">
                        Belum ada pengguna yang sesuai.
                    </div>
                </div>

                <!-- PAGINATION -->
                <div class="pagination">
                    <div class="pagination-info" id="paginationInfo">
                        Menampilkan data pengguna
                    </div>

                    <div class="pagination-actions">
                        <button type="button" class="page-btn" id="prevPage">Sebelumnya</button>
                        <button type="button" class="page-btn" id="nextPage">Berikutnya</button>
                    </div>
                </div>

            </section>

        </section>
    </main>

    <!-- MODAL TAMBAH PENGGUNA -->
    <div class="modal" id="createModal">

        <div class="modal-card">

            <div class="modal-top">
                <div>
                    <h3 class="modal-title">Tambah Pengguna</h3>

                    <div class="modal-description">
                        Buat akun baru dan tentukan hak akses pengguna.
                    </div>
                </div>

                <button type="button" class="modal-close" onclick="closeCreateModal()">×</button>
            </div>

            <form action="{{ route('settings.users.store') }}" method="POST" id="createUserForm">
                @csrf

                <input type="hidden" name="form_mode" value="create">

                <div class="form-grid">

                    <div class="form-group full">
                        <label for="newName">Nama Lengkap</label>
                        <input
                            type="text"
                            name="name"
                            id="newName"
                            class="form-control"
                            value="{{ old('form_mode') === 'create' ? old('name') : '' }}"
                            placeholder="Masukkan nama lengkap"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="newUsername">Username</label>
                        <input
                            type="text"
                            name="username"
                            id="newUsername"
                            class="form-control"
                            value="{{ old('form_mode') === 'create' ? old('username') : '' }}"
                            placeholder="Username login"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="newPassword">Password</label>
                        <input
                            type="password"
                            name="password"
                            id="newPassword"
                            class="form-control"
                            placeholder="Minimal 12 karakter"
                            minlength="12"
                            maxlength="72"
                            required
                        >
                    </div>

                    <div class="form-group full">
                        <label for="newRole">Role Pengguna</label>

                        <select name="role" id="newRole" class="form-control" required>
                            <option value="">Pilih role pengguna</option>
                            <option value="admin" @selected(old('form_mode') === 'create' && old('role') === 'admin')>Admin</option>
                            <option value="manager" @selected(old('form_mode') === 'create' && old('role') === 'manager')>Manager</option>
                            <option value="pelanggan" @selected(old('form_mode') === 'create' && old('role') === 'pelanggan')>Pelanggan</option>
                        </select>

                        <div class="form-hint">
                            Akun Kolektor dibuat melalui menu Kolektor & Mitra agar nama warung dan titik layanan ikut tercatat.
                        </div>
                    </div>

                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeCreateModal()">
                        Batal
                    </button>

                    <button type="submit" class="btn-primary">
                        Simpan Pengguna
                    </button>
                </div>

            </form>

        </div>
    </div>

    <!-- MODAL EDIT ROLE -->
    <div class="modal" id="roleModal">

        <div class="modal-card">

            <div class="modal-top">
                <div>
                    <h3 class="modal-title" id="roleModalTitle">Edit Role</h3>

                    <div class="modal-description">
                        Ubah hak akses Admin atau Manager.
                    </div>
                </div>

                <button type="button" class="modal-close" onclick="closeRoleModal()">×</button>
            </div>

            <form method="POST" id="editRoleForm">
                @csrf
                @method('PUT')

                <input type="hidden" name="form_mode" value="edit_role">
                <input type="hidden" name="editing_user_id" id="editingUserId">

                <div class="form-group">
                    <label for="roleSelect">Role Pengguna</label>

                    <select name="role" id="roleSelect" class="form-control" required>
                        <option value="admin">Admin</option>
                        <option value="manager">Manager</option>
                    </select>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeRoleModal()">
                        Batal
                    </button>

                    <button type="submit" class="btn-primary">
                        Simpan Perubahan
                    </button>
                </div>

            </form>

        </div>
    </div>

    <script>
        // PROFILE DROPDOWN


        // MODAL TAMBAH PENGGUNA
        const createModal = document.getElementById('createModal');

        function openCreateModal() {
            createModal.classList.add('show');
            setTimeout(() => document.getElementById('newName').focus(), 100);
        }

        function closeCreateModal() {
            createModal.classList.remove('show');
        }

        // MODAL EDIT ROLE
        const roleModal = document.getElementById('roleModal');
        const editRoleForm = document.getElementById('editRoleForm');

        function openRoleModal(button) {
            document.getElementById('roleModalTitle').textContent =
                'Edit Role: ' + button.dataset.name;

            document.getElementById('roleSelect').value = button.dataset.role;
            document.getElementById('editingUserId').value = button.dataset.id;

            editRoleForm.action = button.dataset.updateUrl;

            roleModal.classList.add('show');
        }

        function closeRoleModal() {
            roleModal.classList.remove('show');
        }

        [createModal, roleModal].forEach(modal => {
            modal.addEventListener('click', function(event) {
                if (event.target === modal) {
                    modal.classList.remove('show');
                }
            });
        });

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeCreateModal();
                closeRoleModal();

            }
        });

        // BUKA KEMBALI MODAL JIKA VALIDASI GAGAL
        const hasErrors = @json($errors->any());
        const oldFormMode = @json(old('form_mode'));
        const oldEditingUserId = @json(old('editing_user_id'));

        if (hasErrors && oldFormMode === 'create') {
            openCreateModal();
        }

        if (hasErrors && oldFormMode === 'edit_role' && oldEditingUserId) {
            const editButton = Array.from(
                document.querySelectorAll('[data-update-url]')
            ).find(button => button.dataset.id === String(oldEditingUserId));

            if (editButton) {
                openRoleModal(editButton);
            }
        }

        // SEARCH, FILTER, DAN PAGINATION
        const userRows = Array.from(
            document.querySelectorAll('[data-user-row]')
        );

        const userSearch = document.getElementById('userSearch');
        const roleFilter = document.getElementById('roleFilter');
        const emptyUsers = document.getElementById('emptyUsers');
        const paginationInfo = document.getElementById('paginationInfo');

        const prevPage = document.getElementById('prevPage');
        const nextPage = document.getElementById('nextPage');

        const rowsPerPage = 8;
        const previous = window.KhalifaUX?.listState('users');
        let currentPage = previous ? Math.max(1, Number(previous.page) || 1) : 1;
        if (previous && typeof previous.search === 'string') userSearch.value = previous.search;
        if (previous && [...roleFilter.options].some(o => o.value === previous.role)) roleFilter.value = previous.role;
        window.KhalifaUX?.registerList('users', () => ({search:userSearch.value.slice(0,160), role:roleFilter.value, page:currentPage}));
        let filteredRows = [...userRows];

        function renderUsers() {
            const keyword = userSearch.value.trim().toLowerCase();
            const selectedRole = roleFilter.value;

            filteredRows = userRows.filter(row => {
                const matchesSearch = row.dataset.search.includes(keyword);
                const matchesRole = !selectedRole || row.dataset.role === selectedRole;

                return matchesSearch && matchesRole;
            });

            const pageCount = Math.max(1, Math.ceil(filteredRows.length / rowsPerPage));

            if (currentPage > pageCount) {
                currentPage = pageCount;
            }

            userRows.forEach(row => {
                row.style.display = 'none';
            });

            const startIndex = (currentPage - 1) * rowsPerPage;
            const visibleRows = filteredRows.slice(
                startIndex,
                startIndex + rowsPerPage
            );

            visibleRows.forEach(row => {
                row.style.display = '';
            });

            emptyUsers.style.display = filteredRows.length === 0 ? 'block' : 'none';

            paginationInfo.textContent = filteredRows.length
                ? `Menampilkan ${startIndex + 1}–${startIndex + visibleRows.length} dari ${filteredRows.length} pengguna`
                : 'Tidak ada pengguna yang cocok';

            prevPage.disabled = currentPage <= 1;
            nextPage.disabled = currentPage >= pageCount;
        }

        userSearch.addEventListener('input', function() {
            currentPage = 1;
            renderUsers();
        });

        roleFilter.addEventListener('change', function() {
            currentPage = 1;
            renderUsers();
        });

        prevPage.addEventListener('click', function() {
            if (currentPage > 1) {
                currentPage--;
                renderUsers();
            }
        });

        nextPage.addEventListener('click', function() {
            const pageCount = Math.ceil(filteredRows.length / rowsPerPage);

            if (currentPage < pageCount) {
                currentPage++;
                renderUsers();
            }
        });

        // HIGHLIGHT DATA BARU / DIPERBARUI
        const highlightedUserId = @json($highlightedId);

        if (highlightedUserId !== null && !previous) {
            const highlightedRow = userRows.find(
                row => row.dataset.id === String(highlightedUserId)
            );

            if (highlightedRow) {
                const highlightedIndex = filteredRows.indexOf(highlightedRow);

                if (highlightedIndex !== -1) {
                    currentPage = Math.floor(highlightedIndex / rowsPerPage) + 1;
                }
            }
        }

        renderUsers();

        if (highlightedUserId !== null) {
            const highlightedRow = userRows.find(
                row => row.dataset.id === String(highlightedUserId)
            );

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