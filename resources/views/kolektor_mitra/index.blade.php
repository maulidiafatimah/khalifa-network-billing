
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $companyName = \App\Support\PagePerformance::setting('company_name') ?? 'Khalifa Network';
        $highlightedId = session('highlight_collector_id');
    @endphp

    <title>Kolektor & Mitra | {{ $companyName }}</title>

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --bg: #f5f7fb;
            --white: #fff;
            --text: #17233c;
            --muted: #71809a;
            --border: #e8edf5;
            --green: #16a34a;
            --red: #dc2626;
            --shadow: 0 8px 24px rgba(15,23,42,.045);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
        }

        body.modal-open {
            overflow: hidden;
        }

        button, input, select { font-family: inherit; }

        .main {
            flex: 1;
            min-width: 0;
        }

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

        .profile { position: relative; }

        .profile-trigger {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 5px;
            border: 0;
            background: transparent;
            color: var(--text);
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
            box-shadow: 0 15px 35px rgba(15,23,42,.13);
        }

        .dropdown-menu.show { display: block; }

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
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .logout-button:hover { background: #fff1f2; }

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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3,minmax(0,1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            min-height: 116px;
            padding: 19px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 15px;
            box-shadow: var(--shadow);
        }

        .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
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
            font-size: 14px;
        }

        .stat-icon.green {
            background: #ecfdf3;
            color: var(--green);
        }

        .stat-icon.purple {
            background: #f3e8ff;
            color: #9333ea;
        }

        .stat-value {
            margin-top: 12px;
            font-size: 25px;
            font-weight: 800;
        }

        .stat-note {
            margin-top: 4px;
            color: var(--muted);
            font-size: 10px;
        }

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

        .section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin: 28px 0 15px;
        }

        .section-title {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
        }

        .section-subtitle {
            margin-top: 5px;
            color: var(--muted);
            font-size: 11px;
        }

        .collector-count {
            padding: 7px 11px;
            border-radius: 8px;
            background: #eff6ff;
            color: var(--primary);
            font-size: 10px;
            font-weight: 800;
            white-space: nowrap;
        }

        /* SEARCH KOLEKTOR */
        .collector-toolbar {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 17px;
            margin-bottom: 17px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 13px;
            box-shadow: var(--shadow);
        }

        .collector-search {
            position: relative;
            flex: 1;
            min-width: 0;
        }

        .collector-search-icon {
            position: absolute;
            top: 50%;
            left: 14px;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 17px;
            pointer-events: none;
        }

        .collector-search input {
            width: 100%;
            height: 43px;
            padding: 0 14px 0 42px;
            border: 1px solid #dfe5ef;
            border-radius: 9px;
            outline: none;
            background: #fff;
            color: var(--text);
            font-size: 12px;
        }

        .collector-search input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37,99,235,.08);
        }

        .search-result {
            color: var(--muted);
            font-size: 10px;
            white-space: nowrap;
        }

        /* DAFTAR KOLEKTOR */
        .collector-list {
            display: grid;
            grid-template-columns: repeat(2,minmax(0,1fr));
            gap: 17px;
        }

        .collector-card {
            min-width: 0;
            overflow: hidden;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 15px;
            box-shadow: var(--shadow);
            transition: .2s;
        }

        .collector-card:hover {
            border-color: #cbdcf8;
            transform: translateY(-2px);
        }

        .collector-card[hidden] { display: none; }

        .collector-card.crud-highlight {
            border-color: #93c5fd;
            box-shadow: 0 0 0 3px rgba(37,99,235,.08);
            animation: collectorHighlight 1.4s ease-in-out 2;
        }

        @keyframes collectorHighlight {
            0%,100% { background: #fff; }
            50% { background: #eff6ff; }
        }

        .collector-card-body { padding: 21px; }

        .collector-top {
            display: flex;
            align-items: flex-start;
            gap: 13px;
        }

        .collector-avatar {
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            border-radius: 13px;
            background: #eff6ff;
            color: var(--primary);
            font-size: 17px;
            font-weight: 800;
        }

        .collector-identity {
            flex: 1;
            min-width: 0;
        }

        .collector-name {
            margin: 1px 0 0;
            font-size: 14px;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .collector-username {
            margin-top: 5px;
            color: var(--muted);
            font-size: 10px;
        }

        .role-tag {
            padding: 6px 9px;
            border-radius: 20px;
            background: #ecfdf3;
            color: #15803d;
            font-size: 9px;
            font-weight: 800;
            white-space: nowrap;
        }

        .collector-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 9px;
            margin-top: 19px;
        }

        .meta-box {
            min-width: 0;
            padding: 11px;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: #fbfcfe;
        }

        .meta-label {
            color: var(--muted);
            font-size: 9px;
            font-weight: 700;
        }

        .meta-value {
            margin-top: 5px;
            color: var(--text);
            font-size: 11px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .collector-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 15px 21px;
            border-top: 1px solid var(--border);
            background: #fcfdff;
        }

        .customer-total {
            color: var(--muted);
            font-size: 10px;
        }

        .customer-total strong {
            color: var(--text);
            font-size: 13px;
        }

        .collector-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-edit {
            min-height: 37px;
            padding: 0 13px;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: #fff;
            color: #526078;
            font-size: 10px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-edit:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
        }

        .btn-assignment {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 37px;
            padding: 0 14px;
            border: 1px solid #dbeafe;
            border-radius: 9px;
            background: #eff6ff;
            color: #2563eb;
            font-size: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .btn-assignment:hover {
            background: #2563eb;
            color: #fff;
            border-color: #2563eb;
        }

        .assignment-arrow { font-size: 14px; }

        .crud-highlight-label {
            display: inline-block;
            margin-top: 8px;
            padding: 4px 7px;
            border-radius: 5px;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 8px;
            font-weight: 800;
        }

        .empty-state {
            grid-column: 1 / -1;
            padding: 45px 20px;
            text-align: center;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
        }

        .empty-icon {
            margin-bottom: 12px;
            color: #94a3b8;
            font-size: 28px;
        }

        .empty-title {
            font-size: 13px;
            font-weight: 800;
        }

        .empty-description {
            margin-top: 7px;
            color: var(--muted);
            font-size: 11px;
        }

        /* POPUP ATUR PELANGGAN */
        .assignment-overlay {
            position: fixed;
            inset: 0;
            z-index: 99999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: rgba(15,23,42,.60);
            backdrop-filter: blur(5px);
        }

        .assignment-overlay.show {
            display: flex;
        }

        .assignment-modal {
            position: relative;
            display: flex;
            flex-direction: column;
            width: 100%;
            max-width: 1000px;
            max-height: 90vh;
            margin: auto;
            overflow: hidden;
            border-radius: 17px;
            background: #fff;
            box-shadow: 0 25px 70px rgba(15,23,42,.25);
            animation: assignmentEnter .18s ease-out;
        }

        @keyframes assignmentEnter {
            from {
                opacity: 0;
                transform: translateY(10px) scale(.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .assignment-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 15px;
            padding: 22px 25px;
            border-bottom: 1px solid var(--border);
        }

        .assignment-header h2 {
            margin: 0;
            font-size: 18px;
        }

        .assignment-header p {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 11px;
        }

        .assignment-close,
        .modal-close {
            width: 34px;
            height: 34px;
            flex-shrink: 0;
            border: 0;
            border-radius: 9px;
            background: #f1f5f9;
            color: #64748b;
            font-size: 20px;
            cursor: pointer;
        }

        .assignment-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 16px 25px;
            border-bottom: 1px solid var(--border);
        }

        .assignment-search {
            position: relative;
            flex: 1;
            min-width: 0;
        }

        .assignment-search span {
            position: absolute;
            top: 50%;
            left: 13px;
            transform: translateY(-50%);
            color: #94a3b8;
            pointer-events: none;
        }

        .assignment-search input {
            width: 100%;
            height: 42px;
            padding: 0 14px 0 38px;
            border: 1px solid #dfe5ef;
            border-radius: 9px;
            outline: none;
            font-size: 11px;
        }

        .assignment-search input:focus {
            border-color: var(--primary);
        }

        .assignment-count {
            padding: 10px 13px;
            border-radius: 9px;
            background: #eff6ff;
            color: var(--primary);
            font-size: 11px;
            font-weight: 800;
            white-space: nowrap;
        }

        .assignment-body {
            padding: 21px 25px;
            overflow-y: auto;
            min-height: 180px;
        }

        .assignment-grid {
            display: grid;
            grid-template-columns: repeat(3,minmax(0,1fr));
            gap: 12px;
        }

        .customer-choice {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            min-width: 0;
            padding: 14px;
            border: 1px solid var(--border);
            border-radius: 11px;
            background: #fff;
            cursor: pointer;
            transition: .2s;
        }

        .customer-choice:hover {
            border-color: #93b4f8;
            background: #f8fbff;
        }

        .customer-choice.selected {
            border-color: #93b4f8;
            background: #eff6ff;
        }

        .customer-choice input {
            width: 16px;
            height: 16px;
            margin: 2px 0 0;
            flex-shrink: 0;
            accent-color: var(--primary);
        }

        .customer-info {
            flex: 1;
            min-width: 0;
        }

        .customer-info strong {
            display: block;
            font-size: 11px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .customer-info small {
            display: block;
            margin-top: 5px;
            color: var(--muted);
            font-size: 9px;
        }

        .customer-number {
            color: #94a3b8;
            font-size: 9px;
        }

        .assignment-empty {
            display: none;
            grid-column: 1 / -1;
            padding: 35px 15px;
            color: #94a3b8;
            text-align: center;
            font-size: 12px;
        }

        .assignment-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 16px 25px;
            border-top: 1px solid var(--border);
        }

        .assignment-footer small {
            color: var(--muted);
            font-size: 10px;
        }

        .assignment-actions {
            display: flex;
            gap: 9px;
        }

        /* MODAL TAMBAH / EDIT */
        .modal {
            position: fixed;
            inset: 0;
            z-index: 100000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            background: rgba(15,23,42,.55);
            backdrop-filter: blur(4px);
        }

        .modal.show { display: flex; }

        .modal-card {
            width: 500px;
            max-width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            padding: 25px;
            border-radius: 17px;
            background: #fff;
            box-shadow: 0 25px 70px rgba(15,23,42,.2);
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

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2,minmax(0,1fr));
            gap: 14px;
        }

        .field { min-width: 0; }
        .field.full { grid-column: 1 / -1; }

        .field label {
            display: block;
            margin-bottom: 7px;
            color: #475569;
            font-size: 10px;
            font-weight: 800;
        }

        .form-input {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #dfe5ef;
            border-radius: 9px;
            outline: none;
            background: #fff;
            color: var(--text);
            font-size: 11px;
        }

        .form-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37,99,235,.08);
        }

        .form-input:disabled {
            background: #f8fafc;
            color: #94a3b8;
        }

        .field-hint {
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

        .btn-secondary {
            padding: 10px 15px;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: #fff;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
        }

        @media (max-width: 1100px) {
            .collector-list { grid-template-columns: 1fr; }
            .assignment-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
        }

        @media (max-width: 800px) {
            .content { padding: 23px 17px 35px; }
            .topbar { padding: 0 17px; }
            .stats-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
        }

        @media (max-width: 560px) {
            .topbar-label { display: none; }
            .page-heading { align-items: flex-start; flex-direction: column; }
            .page-title { font-size: 23px; }
            .stats-grid { gap: 10px; }
            .stat-card { min-height: 103px; padding: 14px; }
            .stat-value { font-size: 21px; }
            .collector-toolbar { align-items: stretch; flex-direction: column; }
            .collector-bottom { align-items: stretch; flex-direction: column; }
            .collector-actions { width: 100%; }
            .btn-edit, .btn-assignment { flex: 1; }
            .assignment-grid, .form-grid { grid-template-columns: 1fr; }
            .field.full { grid-column: auto; }
            .assignment-header, .assignment-toolbar,
            .assignment-body, .assignment-footer { padding: 15px; }
            .assignment-toolbar { align-items: stretch; flex-direction: column; }
            .assignment-footer { align-items: stretch; flex-direction: column; }
            .assignment-actions { justify-content: flex-end; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('khalifa/staff.css') }}?v=20261223-r2">
    @include('partials.ux-head')
</head>

<body class="kn-staff">

@include('partials.admin-sidebar')

<main class="main">

    @include('partials.kn-topbar',['pageTitle'=>'Kolektor & Mitra'])

    <div class="content">

        <div class="page-heading">
            <div>
                <div class="eyebrow">ADMIN / MANAJEMEN DATA</div>
                <h1 class="page-title">Kolektor & Mitra</h1>
                <p class="page-description">
                    Kelola akun pemilik warung, titik layanan, dan pembagian pelanggan kepada Kolektor.
                </p>
            </div>

            <button type="button" class="btn-primary" onclick="openCreateCollectorModal()">
                ＋ Tambah Kolektor
            </button>
        </div>

        <!-- STATISTIK -->
        <section class="stats-grid">
            <div class="stat-card" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'collectors','kind'=>'all'], false) }}">
                <div class="stat-top">
                    <div class="stat-label">TOTAL KOLEKTOR</div>
                    <div class="stat-icon">@include('partials.kn-icon',['name'=>'users'])</div>
                </div>
                <div class="stat-value">{{ number_format($totalCollectors, 0, ',', '.') }}</div>
                <div class="stat-note">Akun Kolektor terdaftar</div>
            </div>

            <div class="stat-card" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'collectors','kind'=>'assigned'], false) }}">
                <div class="stat-top">
                    <div class="stat-label">PELANGGAN DITUGASKAN</div>
                    <div class="stat-icon green">@include('partials.kn-icon',['name'=>'check'])</div>
                </div>
                <div class="stat-value">{{ number_format($assignedCustomers, 0, ',', '.') }}</div>
                <div class="stat-note">Pelanggan yang sudah memiliki Kolektor</div>
            </div>

            <div class="stat-card" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'collectors','kind'=>'unassigned'], false) }}">
                <div class="stat-top">
                    <div class="stat-label">BELUM DITUGASKAN</div>
                    <div class="stat-icon purple">…</div>
                </div>
                <div class="stat-value">{{ number_format($unassignedCustomers, 0, ',', '.') }}</div>
                <div class="stat-note">Pelanggan yang belum memiliki Kolektor</div>
            </div>
        </section>

        <!-- NOTIFIKASI -->
        @if(session('success'))
            <div data-kn-flash="success" class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div data-kn-validation class="alert alert-error">
                Ada data yang perlu diperiksa:
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <!-- JUDUL DAFTAR -->
        <div class="section-heading">
            <div>
                <h2 class="section-title">Daftar Kolektor</h2>
                <div class="section-subtitle">
                    Cari dan kelola seluruh Kolektor yang terdaftar.
                </div>
            </div>

            <span class="collector-count">
                {{ $totalCollectors }} KOLEKTOR
            </span>
        </div>

        <!-- SEARCH KOLEKTOR -->
        <div class="collector-toolbar">
            <div class="collector-search">
                <span class="collector-search-icon">@include('partials.kn-icon',['name'=>'search'])</span>
                <input
                    type="search"
                    id="collectorSearch"
                    placeholder="Cari nama kolektor, username, warung, atau titik layanan..."
                    autocomplete="off"
                >
            </div>

            <div class="search-result" id="collectorSearchResult">
                Menampilkan {{ $collectors->count() }} kolektor
            </div>
        </div>

        <!-- DAFTAR KARTU KOLEKTOR -->
        <section class="collector-list" id="collectorList">

            @forelse($collectors as $collector)

                @php
                    $isHighlighted = (int) $highlightedId === (int) $collector->id;

                    $collectorSearchText = strtolower(
                        ($collector->user->name ?? '') . ' ' .
                        ($collector->user->username ?? '') . ' ' .
                        ($collector->warung_name ?? '') . ' ' .
                        ($collector->servicePoint->name ?? '')
                    );
                @endphp

                <article
                    class="collector-card {{ $isHighlighted ? 'crud-highlight' : '' }}"
                    data-id="{{ $collector->id }}"
                    data-search="{{ $collectorSearchText }}"
                >

                    <div class="collector-card-body">

                        <div class="collector-top">

                            <div class="collector-avatar">
                                {{ strtoupper(substr($collector->user->name ?? 'K', 0, 1)) }}
                            </div>

                            <div class="collector-identity">
                                <h3 class="collector-name">
                                    {{ $collector->user->name ?? 'Nama tidak tersedia' }}
                                </h3>

                                <div class="collector-username">
                                    Username: {{ $collector->user->username ?? '-' }}
                                </div>

                                @if($isHighlighted)
                                    <span class="crud-highlight-label" data-highlight-badge>
                                        {{ session('highlight_label', 'BERHASIL DIPROSES') }}
                                    </span>
                                @endif
                            </div>

                            <span class="role-tag">KOLEKTOR</span>

                        </div>

                        <div class="collector-meta">
                            <div class="meta-box">
                                <div class="meta-label">NAMA WARUNG</div>
                                <div class="meta-value">{{ $collector->warung_name }}</div>
                            </div>

                            <div class="meta-box">
                                <div class="meta-label">TITIK LAYANAN</div>
                                <div class="meta-value">
                                    {{ $collector->servicePoint->name ?? 'Belum ditentukan' }}
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="collector-bottom">

                        <div class="customer-total">
                            <strong>{{ $collector->pelanggan_count }}</strong>
                            pelanggan ditugaskan
                        </div>

                        <div class="collector-actions">

                            <button
                                type="button"
                                class="btn-edit"
                                data-id="{{ $collector->id }}"
                                data-name="{{ $collector->user->name ?? '' }}"
                                data-username="{{ $collector->user->username ?? '' }}"
                                data-warung="{{ $collector->warung_name }}"
                                data-point="{{ $collector->service_point_id }}"
                                data-update-url="{{ route('kolektor-mitra.update', $collector->id) }}"
                                onclick="openEditCollectorModal(this)"
                            >
                                Edit Data
                            </button>

                            <button
                                type="button"
                                class="btn-assignment"
                                onclick="openAssignmentModal('{{ $collector->id }}')"
                            >
                                <span>@include('partials.kn-icon',['name'=>'users'])</span>
                                <span>Atur Pelanggan</span>
                                <span class="assignment-arrow"></span>
                            </button>

                        </div>

                    </div>

                </article>

            @empty

                <div class="empty-state">
                    <div class="empty-icon">@include('partials.kn-icon',['name'=>'users'])</div>
                    <div class="empty-title">Belum Ada Kolektor</div>
                    <div class="empty-description">
                        Tambahkan akun Kolektor dan data warung mitra terlebih dahulu.
                    </div>
                </div>

            @endforelse

            <div class="empty-state" id="collectorNoResult" style="display:none;">
                <div class="empty-icon">@include('partials.kn-icon',['name'=>'search'])</div>
                <div class="empty-title">Kolektor Tidak Ditemukan</div>
                <div class="empty-description">
                    Coba gunakan nama pemilik, nama warung, atau titik layanan yang berbeda.
                </div>
            </div>

        </section>

    </div>
</main>

<!-- ================================================== -->
<!-- POPUP ATUR PELANGGAN -->
<!-- SEKARANG BERADA DI LUAR KARTU KOLEKTOR -->
<!-- ================================================== -->

@foreach($collectors as $collector)

    <div
        class="assignment-overlay"
        id="assignmentModal{{ $collector->id }}"
        onclick="if(event.target === this) closeAssignmentModal('{{ $collector->id }}')"
    >

        <div class="assignment-modal">

            <div class="assignment-header">
                <div>
                    <h2>Atur Pelanggan</h2>
                    <p>
                        {{ $collector->user->name }}
                        · {{ $collector->warung_name }}
                        · {{ $collector->servicePoint->name ?? '-' }}
                    </p>
                </div>

                <button
                    type="button"
                    class="assignment-close"
                    onclick="closeAssignmentModal('{{ $collector->id }}')"
                >
                    &times;
                </button>
            </div>

            <form
                action="{{ route('kolektor-mitra.customers.update', $collector->id) }}"
                method="POST"
            >
                @csrf

                <div class="assignment-toolbar">

                    <div class="assignment-search">
                        <span>@include('partials.kn-icon',['name'=>'search'])</span>

                        <input
                            type="search"
                            id="customerSearch{{ $collector->id }}"
                            placeholder="Cari nama pelanggan atau paket..."
                            oninput="filterAssignmentCustomers(this, '{{ $collector->id }}')"
                        >
                    </div>

                    <div
                        class="assignment-count"
                        id="selectedCount{{ $collector->id }}"
                    >
                        0 pelanggan dipilih
                    </div>

                </div>

                <div class="assignment-body">

                    <div
                        class="assignment-grid"
                        id="customerGrid{{ $collector->id }}"
                    >


                        <div class="assignment-empty" style="display:block" role="status">Memuat pelanggan...</div>

                    </div>

                    <div
                        class="assignment-empty"
                        id="noSearchResult{{ $collector->id }}"
                    >
                        Pelanggan tidak ditemukan.
                    </div>

                </div>

                <div class="assignment-footer">

                    <small>
                        Centang pelanggan yang menjadi tanggung jawab kolektor.
                    </small>

                    <div class="assignment-actions">

                        <button
                            type="button"
                            class="btn-secondary"
                            onclick="closeAssignmentModal('{{ $collector->id }}')"
                        >
                            Batal
                        </button>

                        <button type="submit" class="btn-primary" data-assignment-submit disabled>
                            Simpan Penugasan
                        </button>

                    </div>

                </div>

            </form>

        </div>
    </div>

@endforeach

<!-- MODAL TAMBAH / EDIT KOLEKTOR -->
<div class="modal" id="collectorModal">

    <div class="modal-card">

        <div class="modal-top">
            <div>
                <h3 class="modal-title" id="collectorModalTitle">Tambah Kolektor</h3>
                <div class="modal-description" id="collectorModalDescription">
                    Buat akun Kolektor dan hubungkan dengan warung serta titik layanan.
                </div>
            </div>

            <button type="button" class="modal-close" onclick="closeCollectorModal()">
                &times;
            </button>
        </div>

        <form
            id="collectorForm"
            action="{{ route('kolektor-mitra.store') }}"
            method="POST"
        >
            @csrf

            <input type="hidden" name="_method" id="collectorMethod" value="PUT" disabled>
            <input type="hidden" name="collector_id" id="collectorId">
            <input type="hidden" name="form_mode" id="collectorFormMode" value="create">

            <div class="form-grid">

                <div class="field">
                    <label for="collectorName">Nama Pemilik Warung</label>
                    <input
                        type="text"
                        name="name"
                        id="collectorName"
                        class="form-input"
                        value="{{ old('name') }}"
                        placeholder="Nama pemilik"
                        required
                    >
                </div>

                <div class="field">
                    <label for="collectorUsername">Username Login</label>
                    <input
                        type="text"
                        name="username"
                        id="collectorUsername"
                        class="form-input"
                        value="{{ old('username') }}"
                        placeholder="Username"
                        required
                    >
                    <div class="field-hint" id="usernameHint">
                        Username digunakan untuk login Kolektor.
                    </div>
                </div>

                <div class="field" id="passwordField">
                    <label for="collectorPassword">Password Awal</label>
                    <input
                        type="password"
                        name="password"
                        id="collectorPassword"
                        class="form-input"
                        placeholder="Minimal 12 karakter"
                        minlength="12"
                            maxlength="72"
                        required
                    >
                </div>

                <div class="field">
                    <label for="collectorWarung">Nama Warung</label>
                    <input
                        type="text"
                        name="warung_name"
                        id="collectorWarung"
                        class="form-input"
                        value="{{ old('warung_name') }}"
                        placeholder="Nama warung mitra"
                        required
                    >
                </div>

                <div class="field full">
                    <label for="collectorPoint">Titik Layanan</label>
                    <select
                        name="service_point_id"
                        id="collectorPoint"
                        class="form-input"
                        required
                    >
                        <option value="">Pilih titik layanan</option>

                        @foreach($servicePoints as $point)
                            <option
                                value="{{ $point->id }}"
                                @selected(old('service_point_id') == $point->id)
                            >
                                {{ $point->name }}
                            </option>
                        @endforeach
                    </select>

                    <div class="field-hint">
                        Kolektor hanya dapat ditugaskan ke pelanggan dari titik layanan yang sama.
                    </div>
                </div>

            </div>

            <div class="modal-actions">

                <button
                    type="button"
                    class="btn-secondary"
                    onclick="closeCollectorModal()"
                >
                    Batal
                </button>

                <button type="submit" class="btn-primary" id="collectorSubmitButton">
                    Simpan Kolektor
                </button>

            </div>

        </form>
    </div>
</div>

<script>
    // =========================================
    // PROFILE DROPDOWN
    // =========================================

    // SEARCH KOLEKTOR
    // =========================================

    const collectorSearch = document.getElementById('collectorSearch');
    const collectorCards = document.querySelectorAll('.collector-card');
    const collectorSearchResult = document.getElementById('collectorSearchResult');
    const collectorNoResult = document.getElementById('collectorNoResult');

    if (collectorSearch) {
        collectorSearch.addEventListener('input', function() {
            const keyword = this.value.toLowerCase().trim();
            let visible = 0;

            collectorCards.forEach(function(card) {
                const searchText = card.dataset.search || '';
                const match = searchText.includes(keyword);

                card.hidden = !match;

                if (match) visible++;
            });

            collectorSearchResult.textContent =
                'Menampilkan ' + visible + ' dari ' + collectorCards.length + ' kolektor';

            collectorNoResult.style.display =
                collectorCards.length > 0 && visible === 0 ? 'block' : 'none';
        });
        const previous = window.KhalifaUX?.listState('collectors');
        if (previous && typeof previous.search === 'string') {
            collectorSearch.value = previous.search;
            collectorSearch.dispatchEvent(new Event('input'));
        }
        window.KhalifaUX?.registerList('collectors', () => ({search:collectorSearch.value.slice(0,160)}));
    }


    // =========================================
    // MODAL TAMBAH / EDIT KOLEKTOR
    // =========================================

    const collectorModal = document.getElementById('collectorModal');
    const collectorForm = document.getElementById('collectorForm');

    const collectorMethod = document.getElementById('collectorMethod');
    const collectorId = document.getElementById('collectorId');
    const collectorFormMode = document.getElementById('collectorFormMode');

    const collectorName = document.getElementById('collectorName');
    const collectorUsername = document.getElementById('collectorUsername');
    const collectorPassword = document.getElementById('collectorPassword');
    const collectorWarung = document.getElementById('collectorWarung');
    const collectorPoint = document.getElementById('collectorPoint');

    const storeUrl = @json(route('kolektor-mitra.store'));
    const updateBaseUrl = @json(url('/kolektor-mitra'));

    function openCreateCollectorModal() {
        collectorForm.reset();
        collectorForm.action = storeUrl;

        collectorMethod.disabled = true;
        collectorId.value = '';
        collectorFormMode.value = 'create';

        collectorUsername.disabled = false;
        collectorPassword.disabled = false;
        collectorPassword.required = true;

        document.getElementById('passwordField').style.display = '';
        document.getElementById('usernameHint').textContent =
            'Username digunakan untuk login Kolektor.';

        document.getElementById('collectorModalTitle').textContent =
            'Tambah Kolektor';

        document.getElementById('collectorModalDescription').textContent =
            'Buat akun Kolektor dan hubungkan dengan warung serta titik layanan.';

        document.getElementById('collectorSubmitButton').textContent =
            'Simpan Kolektor';

        collectorModal.classList.add('show');
        document.body.classList.add('modal-open');

        setTimeout(() => collectorName.focus(), 100);
    }

    function openEditCollectorModal(button) {
        collectorForm.reset();
        collectorForm.action = button.dataset.updateUrl;

        collectorMethod.disabled = false;
        collectorId.value = button.dataset.id;
        collectorFormMode.value = 'edit';

        collectorName.value = button.dataset.name;
        collectorUsername.value = button.dataset.username;
        collectorWarung.value = button.dataset.warung;
        collectorPoint.value = button.dataset.point;

        collectorUsername.disabled = true;
        collectorPassword.disabled = true;
        collectorPassword.required = false;

        document.getElementById('passwordField').style.display = 'none';
        document.getElementById('usernameHint').textContent =
            'Username login tidak diubah dari menu ini.';

        document.getElementById('collectorModalTitle').textContent =
            'Edit Data Kolektor';

        document.getElementById('collectorModalDescription').textContent =
            'Perbarui nama pemilik, nama warung, dan titik layanan.';

        document.getElementById('collectorSubmitButton').textContent =
            'Simpan Perubahan';

        collectorModal.classList.add('show');
        document.body.classList.add('modal-open');
    }

    function closeCollectorModal() {
        collectorModal.classList.remove('show');

        if (!document.querySelector('.assignment-overlay.show')) {
            document.body.classList.remove('modal-open');
        }
    }

    collectorModal.addEventListener('click', function(event) {
        if (event.target === collectorModal) {
            closeCollectorModal();
        }
    });


    // =========================================
    // MODAL ATUR PELANGGAN
    // =========================================

    const assignmentUrl = @json(route('kolektor-mitra.index'));
    let assignmentRequest = null;

    async function openAssignmentModal(id) {
        const modal = document.getElementById('assignmentModal' + id);
        const search = document.getElementById('customerSearch' + id);
        const grid = document.getElementById('customerGrid' + id);
        if (!modal || !search || !grid) return;
        if (assignmentRequest) assignmentRequest.abort();
        const controller = new AbortController();
        assignmentRequest = controller;
        const submit = modal.querySelector('[data-assignment-submit]');
        const form = modal.querySelector('form');
        form.dataset.loaded = '0';
        submit.disabled = true;
        search.value = '';
        search.disabled = true;
        modal.classList.add('show');
        document.body.classList.add('modal-open');
        const noResult = document.getElementById('noSearchResult' + id);
        noResult.style.display = 'none';
        const message = text => {
            const node = document.createElement('div');
            node.className = 'assignment-empty';
            node.style.display = 'block';
            node.setAttribute('role', 'status');
            node.textContent = text;
            grid.replaceChildren(node);
        };
        message('Memuat pelanggan...');
        updateAssignmentCount(id);

        try {
            const url = new URL(assignmentUrl, location.href);
            url.searchParams.set('assignment_collector', id);
            const response = await fetch(url, {
                headers: {'Accept':'application/json'},
                credentials:'same-origin', cache:'no-store', signal:controller.signal
            });
            if (!response.ok) throw new Error('Gagal memuat pelanggan');
            const data = await response.json();
            if (controller.signal.aborted || !modal.classList.contains('show')) return;
            if (!Array.isArray(data.customers)) throw new Error('Data tidak valid');
            const fragment = document.createDocumentFragment();

            for (const customer of data.customers) {
                const label = document.createElement('label');
                label.className = 'customer-choice';
                label.dataset.search = (customer.name + ' ' + customer.package).toLowerCase();
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.name = 'customer_ids[]';
                checkbox.value = String(customer.id);
                checkbox.checked = customer.selected === true;
                checkbox.addEventListener('change', () => updateAssignmentCount(id));
                const info = document.createElement('div');
                info.className = 'customer-info';
                const name = document.createElement('strong');
                name.textContent = customer.name;
                const pkg = document.createElement('small');
                pkg.textContent = customer.package;
                info.append(name, pkg);
                const number = document.createElement('span');
                number.className = 'customer-number';
                number.textContent = '#' + customer.id;
                label.append(checkbox, info, number);
                fragment.append(label);
            }
            grid.replaceChildren(fragment);
            if (data.customers.length === 0) message('Belum ada pelanggan di titik layanan ini.');
            form.dataset.loaded = '1';
            submit.disabled = false;
            search.disabled = false;
            updateAssignmentCount(id);
            search.focus();
        } catch (error) {
            if (controller.signal.aborted) return;
            message('Gagal memuat pelanggan. Tutup popup lalu coba lagi. Data belum diubah.');
        }
    }

    function closeAssignmentModal(id) {
        if (assignmentRequest) { assignmentRequest.abort(); assignmentRequest = null; }
        const modal = document.getElementById('assignmentModal' + id);
        if (modal) {
            modal.classList.remove('show');
            modal.querySelector('form').dataset.loaded = '0';
            modal.querySelector('[data-assignment-submit]').disabled = true;
            modal.querySelector('.assignment-grid').replaceChildren();
        }
        if (!document.querySelector('.assignment-overlay.show') && !collectorModal.classList.contains('show')) {
            document.body.classList.remove('modal-open');
        }
    }

    // Never send an empty assignment merely because the request failed.
    document.querySelectorAll('.assignment-overlay form').forEach(form => {
        form.addEventListener('submit', event => {
            if (form.dataset.loaded !== '1') { event.preventDefault(); return; }
            // PHP can silently truncate huge form posts; do not let a partial
            // selection accidentally replace a complete assignment.
            const inputLimit = @json((int) ini_get('max_input_vars'));
            const checked = form.querySelectorAll('input[name="customer_ids[]"]:checked').length;
            if (inputLimit > 0 && checked + 1 > inputLimit) {
                event.preventDefault();
                alert('Jumlah pilihan melebihi batas input PHP. Hubungi admin sistem untuk menaikkan max_input_vars; penugasan tidak disimpan.');
            }
        });
    });

    // =========================================
    // HITUNG PELANGGAN TERPILIH
    // =========================================

    function updateAssignmentCount(id) {
        const modal = document.getElementById('assignmentModal' + id);

        if (!modal) return;

        const checkboxes = modal.querySelectorAll(
            'input[name="customer_ids[]"]'
        );

        const selected = modal.querySelectorAll(
            'input[name="customer_ids[]"]:checked'
        ).length;

        const countElement = document.getElementById('selectedCount' + id);

        if (countElement) {
            countElement.textContent = selected + ' pelanggan dipilih';
        }

        checkboxes.forEach(function(checkbox) {
            const card = checkbox.closest('.customer-choice');

            if (card) {
                card.classList.toggle('selected', checkbox.checked);
            }
        });
    }


    // =========================================
    // SEARCH PELANGGAN DALAM POPUP
    // =========================================

    function filterAssignmentCustomers(input, id) {
        const modal = document.getElementById('assignmentModal' + id);

        if (!modal) return;

        const keyword = input.value.toLowerCase().trim();
        const cards = modal.querySelectorAll('.customer-choice');

        let visibleCount = 0;

        cards.forEach(function(card) {
            const searchText = card.dataset.search || '';
            const match = searchText.includes(keyword);

            card.style.display = match ? 'flex' : 'none';

            if (match) visibleCount++;
        });

        const noResult = document.getElementById('noSearchResult' + id);

        if (noResult) {
            noResult.style.display =
                cards.length > 0 && visibleCount === 0 ? 'block' : 'none';
        }

        updateAssignmentCount(id);
    }


    // =========================================
    // TUTUP MODAL DENGAN ESCAPE
    // =========================================

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {

            closeCollectorModal();

            document.querySelectorAll('.assignment-overlay.show').forEach(function(modal) {
                closeAssignmentModal(modal.id.replace('assignmentModal', ''));
            });

            document.body.classList.remove('modal-open');
        }
    });


    // =========================================
    // BUKA KEMBALI MODAL JIKA VALIDASI GAGAL
    // =========================================

    const hasErrors = @json($errors->any());
    const oldMode = @json(old('form_mode'));
    const oldCollectorId = @json(old('collector_id'));

    if (hasErrors && oldMode === 'edit' && oldCollectorId) {
        collectorForm.action = `${updateBaseUrl}/${oldCollectorId}`;

        collectorMethod.disabled = false;
        collectorId.value = oldCollectorId;
        collectorFormMode.value = 'edit';

        collectorName.value = @js(old('name', ''));
        collectorWarung.value = @js(old('warung_name', ''));
        collectorPoint.value = @js(old('service_point_id', ''));

        collectorUsername.disabled = true;
        collectorPassword.disabled = true;
        collectorPassword.required = false;

        document.getElementById('passwordField').style.display = 'none';

        document.getElementById('collectorModalTitle').textContent =
            'Edit Data Kolektor';

        document.getElementById('collectorSubmitButton').textContent =
            'Simpan Perubahan';

        collectorModal.classList.add('show');
        document.body.classList.add('modal-open');

    } else if (hasErrors && oldMode === 'create') {

        collectorForm.action = storeUrl;

        collectorMethod.disabled = true;
        collectorId.value = '';
        collectorFormMode.value = 'create';

        collectorUsername.disabled = false;
        collectorPassword.disabled = false;
        collectorPassword.required = true;

        document.getElementById('passwordField').style.display = '';

        document.getElementById('collectorModalTitle').textContent =
            'Tambah Kolektor';

        collectorModal.classList.add('show');
        document.body.classList.add('modal-open');
    }


    // =========================================
    // HIGHLIGHT DATA BARU / DIPERBARUI
    // =========================================

    const highlightedCollectorId = @json($highlightedId);

    if (highlightedCollectorId !== null) {
        const highlightedCard = Array.from(
            document.querySelectorAll('.collector-card')
        ).find(card => card.dataset.id === String(highlightedCollectorId));

        if (highlightedCard) {
            setTimeout(() => {
                if (!window.KhalifaUX?.restoring) highlightedCard.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
            }, 150);

            setTimeout(() => {
                highlightedCard.classList.remove('crud-highlight');

                const badge = highlightedCard.querySelector('[data-highlight-badge]');

                if (badge) badge.remove();
            }, 4000);
        }
    }


    // =========================================
    // UPDATE JUMLAH PILIHAN SAAT HALAMAN DIBUKA
    // =========================================

    document.querySelectorAll('.assignment-overlay').forEach(function(modal) {
        const id = modal.id.replace('assignmentModal', '');
        updateAssignmentCount(id);
    });
</script>

@include('partials.loading-overlay')

</body>
</html>
