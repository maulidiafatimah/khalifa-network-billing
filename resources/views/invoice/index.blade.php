
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $companyName = \App\Support\PagePerformance::setting('company_name') ?? 'Khalifa Network';

    @endphp

    <title>Arsip Invoice | {{ $companyName }}</title>

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --bg: #f5f7fb;
            --white: #ffffff;
            --text: #17233c;
            --muted: #71809a;
            --border: #e8edf5;
            --green: #16a34a;
            --shadow: 0 8px 24px rgba(15,23,42,.045);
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

        button, input, select {
            font-family: inherit;
        }

        .main {
            flex: 1;
            min-width: 0;
            height: 100vh;
            overflow-y: auto;
        }

        /* TOPBAR */

        .topbar {
            height: 72px;
            padding: 0 34px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: white;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 100;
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
            border: 0;
            background: transparent;
            cursor: pointer;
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
            font-size: 10px;
            color: var(--muted);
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
            right: 0;
            top: 52px;
            width: 230px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 15px 35px rgba(15,23,42,.12);
            overflow: hidden;
            display: none;
            z-index: 1000;
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-header {
            padding: 16px;
            background: #f8fafc;
            border-bottom: 1px solid var(--border);
        }

        .dropdown-name {
            font-size: 12px;
            font-weight: 800;
        }

        .dropdown-email {
            font-size: 10px;
            color: var(--muted);
            margin-top: 5px;
            overflow-wrap: anywhere;
        }

        .logout-button {
            width: 100%;
            border: 0;
            background: white;
            color: #dc2626;
            padding: 14px 16px;
            text-align: left;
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
            margin: 0 auto;
            padding: 32px 36px 50px;
        }

        .page-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 25px;
        }

        .eyebrow {
            color: var(--primary);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.2px;
            margin-bottom: 8px;
        }

        .page-title {
            font-size: 27px;
            font-weight: 800;
            letter-spacing: -.7px;
            margin: 0;
        }

        .page-description {
            font-size: 12px;
            color: var(--muted);
            line-height: 1.7;
            margin: 7px 0 0;
        }

        .btn-history {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 15px;
            border-radius: 9px;
            border: 1px solid var(--border);
            background: white;
            color: var(--text);
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
        }

        .btn-history:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        /* STATISTIK */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            min-width: 0;
            padding: 20px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            box-shadow: var(--shadow);
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }

        .stat-label {
            color: var(--muted);
            font-size: 10px;
            font-weight: 700;
        }

        .stat-icon {
            width: 35px;
            height: 35px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: #eff6ff;
            color: var(--primary);
        }

        .stat-icon.green {
            background: #ecfdf3;
            color: #16a34a;
        }

        .stat-icon.purple {
            background: #f3e8ff;
            color: #9333ea;
        }

        .stat-value {
            font-size: 25px;
            font-weight: 800;
            margin-top: 14px;
            overflow-wrap: anywhere;
        }

        .stat-value.money {
            font-size: 22px;
        }

        .stat-note {
            margin-top: 6px;
            color: var(--muted);
            font-size: 10px;
        }

        /* FILTER */

        .section-heading {
            margin: 28px 0 16px;
        }

        .section-title {
            font-size: 17px;
            font-weight: 800;
            margin: 0;
        }

        .section-description {
            margin-top: 5px;
            color: var(--muted);
            font-size: 11px;
        }

        .filter-panel {
            display: flex;
            align-items: flex-end;
            gap: 12px;
            padding: 18px;
            margin-bottom: 20px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 13px;
            box-shadow: var(--shadow);
        }

        .filter-field {
            min-width: 130px;
        }

        .filter-field.search-field {
            flex: 1;
            min-width: 0;
        }

        .filter-label {
            display: block;
            font-size: 10px;
            font-weight: 700;
            color: var(--muted);
            margin-bottom: 8px;
        }

        .filter-input {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border: 1px solid #dfe5ef;
            border-radius: 9px;
            background: white;
            outline: none;
            color: var(--text);
            font-size: 12px;
        }

        .filter-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37,99,235,.07);
        }

        .btn-reset {
            height: 42px;
            padding: 0 15px;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: #f8fafc;
            color: var(--muted);
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .btn-reset:hover {
            background: #eef4ff;
            color: var(--primary);
        }

        /* ARSIP BULANAN */

        .archive-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .month-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .month-card[hidden] {
            display: none;
        }

        .month-header {
            width: 100%;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            background: white;
            border: 0;
            text-align: left;
            cursor: pointer;
            color: var(--text);
            transition: background .2s;
        }

        .month-header:hover {
            background: #f8fbff;
        }

        .folder-icon {
            width: 46px;
            height: 46px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: #eff6ff;
            color: var(--primary);
        }

        .month-info {
            flex: 1;
            min-width: 0;
        }

        .month-title {
            font-size: 14px;
            font-weight: 800;
        }

        .month-subtitle {
            font-size: 10px;
            color: var(--muted);
            margin-top: 6px;
        }

        .month-amount {
            text-align: right;
            margin-right: 12px;
        }

        .month-amount-label {
            color: var(--muted);
            font-size: 9px;
            margin-bottom: 5px;
        }

        .month-amount-value {
            color: var(--text);
            font-size: 13px;
            font-weight: 800;
        }

        .month-count {
            padding: 7px 10px;
            border-radius: 7px;
            background: #eff6ff;
            color: var(--primary);
            font-size: 10px;
            font-weight: 800;
            white-space: nowrap;
        }

        .chevron {
            color: var(--muted);
            transition: transform .2s;
            margin-left: 6px;
            flex-shrink: 0;
        }

        .month-card.open .chevron {
            transform: rotate(180deg);
        }

        .month-body {
            display: none;
            border-top: 1px solid var(--border);
        }

        .month-card.open .month-body {
            display: block;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            white-space: nowrap;
        }

        .invoice-table th {
            padding: 15px 17px;
            background: #f8fafc;
            color: var(--muted);
            text-align: left;
            font-size: 10px;
            font-weight: 800;
            border-bottom: 1px solid var(--border);
        }

        .invoice-table td {
            padding: 16px 17px;
            font-size: 11px;
            border-bottom: 1px solid var(--border);
        }

        .invoice-table tr:last-child td {
            border-bottom: 0;
        }

        .invoice-row:hover {
            background: #fafcff;
        }

        .invoice-row[hidden] {
            display: none;
        }

        .invoice-number {
            color: var(--primary);
            font-size: 11px;
            font-weight: 800;
        }

        .customer-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .customer-avatar {
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            background: #eff6ff;
            color: var(--primary);
            font-size: 12px;
            font-weight: 800;
            border-radius: 9px;
        }

        .customer-name {
            font-size: 11px;
            font-weight: 700;
        }

        .customer-package {
            margin-top: 4px;
            font-size: 9px;
            color: var(--muted);
        }

        .payment-amount {
            font-weight: 800;
        }

        .method-tag {
            padding: 5px 8px;
            background: #f1f5f9;
            color: #475569;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 600;
        }

        .status-tag {
            padding: 6px 9px;
            border-radius: 6px;
            font-size: 9px;
            font-weight: 800;
            background: #fff7ed;
            color: #c2410c;
        }

        .status-tag.paid {
            background: #ecfdf3;
            color: #15803d;
        }

        .btn-invoice {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 12px;
            border: 1px solid #dbeafe;
            border-radius: 8px;
            background: #eff6ff;
            color: var(--primary);
            font-size: 10px;
            font-weight: 700;
            text-decoration: none;
            transition: .2s;
        }

        .btn-invoice:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        .month-footer {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 13px 20px;
            background: #fcfdff;
            border-top: 1px solid var(--border);
            font-size: 10px;
            color: var(--muted);
        }

        /* EMPTY STATE */

        .empty-state {
            padding: 55px 20px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            text-align: center;
        }

        .empty-icon {
            color: #94a3b8;
            margin-bottom: 15px;
        }

        .empty-title {
            font-size: 14px;
            font-weight: 800;
        }

        .empty-description {
            margin-top: 8px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.6;
        }

        .result-info {
            margin-bottom: 13px;
            color: var(--muted);
            font-size: 11px;
        }

        /* RESPONSIVE */

        @media (max-width: 1000px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .filter-panel {
                flex-wrap: wrap;
            }

            .filter-field.search-field {
                flex-basis: 100%;
            }
        }

        @media (max-width: 700px) {
            .content {
                padding: 23px 17px 35px;
            }

            .topbar {
                padding: 0 17px;
            }

            .page-heading {
                flex-direction: column;
                align-items: flex-start;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .month-header {
                padding: 15px;
                gap: 10px;
            }

            .month-amount {
                display: none;
            }

            .month-count {
                font-size: 9px;
            }

            .filter-field {
                flex: 1;
                min-width: 110px;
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

    @include('partials.kn-topbar',['pageTitle'=>'Arsip Invoice'])

    <div class="content">

        <!-- JUDUL HALAMAN -->

        <div class="page-heading">

            <div>
                <div class="eyebrow">
                    BILLING / DOKUMEN TRANSAKSI
                </div>

                <h1 class="page-title">
                    Arsip Invoice
                </h1>

                <p class="page-description">
                    Kelola dan akses kembali dokumen invoice pembayaran
                    pelanggan berdasarkan periode bulanan.
                </p>
            </div>

            <a href="{{ url('/pembayaran/history') }}" class="btn-history">
                Riwayat Pembayaran
            </a>

        </div>

        <!-- STATISTIK -->

        <section class="stats-grid">

            <div class="stat-card" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'invoice','kind'=>'count'] + $filters, false) }}">

                <div class="stat-top">
                    <span class="stat-label">TOTAL INVOICE</span>

                    <div class="stat-icon">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <path d="M14 2v6h6M8 13h8M8 17h8"/>
                        </svg>
                    </div>
                </div>

                <div class="stat-value" id="totalInvoices">
                    {{ number_format($totalInvoices, 0, ',', '.') }}
                </div>

                <div class="stat-note">
                    Dokumen invoice dalam hasil pencarian
                </div>

            </div>

            <div class="stat-card" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'invoice','kind'=>'amount'] + $filters, false) }}">

                <div class="stat-top">
                    <span class="stat-label">TOTAL NOMINAL</span>

                    <div class="stat-icon green">
                        Rp
                    </div>
                </div>

                <div class="stat-value money" id="totalAmount">
                    Rp {{ number_format($totalAmount, 0, ',', '.') }}
                </div>

                <div class="stat-note">
                    Total nominal transaksi yang ditampilkan
                </div>

            </div>

            <div class="stat-card" data-kn-stat data-url="{{ route('statistics.detail', ['scope'=>'invoice','kind'=>'periods'] + $filters, false) }}">

                <div class="stat-top">
                    <span class="stat-label">PERIODE ARSIP</span>

                    <div class="stat-icon purple">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                            <path d="M16 3v4M8 3v4M3 10h18"/>
                        </svg>
                    </div>
                </div>

                <div class="stat-value" id="totalPeriods">
                    {{ $invoiceGroups->count() }}
                </div>

                <div class="stat-note">
                    Periode bulanan yang ditampilkan
                </div>

            </div>

        </section>

        <!-- FILTER ARSIP -->

        <div class="section-heading">

            <h2 class="section-title">
                Daftar Arsip Bulanan
            </h2>

            <div class="section-description">
                Pilih periode atau cari pelanggan untuk menemukan invoice.
            </div>

        </div>

        <form method="GET" action="{{ route('invoice.index') }}" class="filter-panel">

            <div class="filter-field search-field">

                <label class="filter-label" for="invoiceSearch">
                    PENCARIAN INVOICE
                </label>

                <input
                    type="search"
                    class="filter-input"
                    id="invoiceSearch" name="search" maxlength="120"
                    placeholder="Cari nama pelanggan atau nomor invoice..."
                    value="{{ $search ?? '' }}"
                    autocomplete="off"
                >

            </div>

            <div class="filter-field">

                <label class="filter-label" for="monthFilter">
                    BULAN
                </label>

                <select class="filter-input" id="monthFilter" name="month">

                    <option value="all" @selected($month === null)>Semua Bulan</option>
                    <option value="01" @selected($month === 1)>Januari</option>
                    <option value="02" @selected($month === 2)>Februari</option>
                    <option value="03" @selected($month === 3)>Maret</option>
                    <option value="04" @selected($month === 4)>April</option>
                    <option value="05" @selected($month === 5)>Mei</option>
                    <option value="06" @selected($month === 6)>Juni</option>
                    <option value="07" @selected($month === 7)>Juli</option>
                    <option value="08" @selected($month === 8)>Agustus</option>
                    <option value="09" @selected($month === 9)>September</option>
                    <option value="10" @selected($month === 10)>Oktober</option>
                    <option value="11" @selected($month === 11)>November</option>
                    <option value="12" @selected($month === 12)>Desember</option>

                </select>

            </div>

            <div class="filter-field">

                <label class="filter-label" for="yearFilter">
                    TAHUN
                </label>

                <select class="filter-input" id="yearFilter" name="year">

                    <option value="all" @selected($year === null)>Semua Tahun</option>

                    @foreach($availableYears as $availableYear)

                        <option value="{{ $availableYear }}" @selected($year === (int) $availableYear)>
                            {{ $availableYear }}
                        </option>

                    @endforeach

                </select>

            </div>

            <div class="kn-btn-group" style="display:flex;gap:8px;flex-wrap:wrap">
                <button class="kn-btn primary" type="submit">Cari</button>
                <a href="{{ route('invoice.index') }}" class="kn-btn secondary">Reset</a>
            </div>

        </form>

        <div class="result-info" id="resultInfo">
            Menampilkan {{ $totalInvoices }} invoice
            dalam {{ $invoiceGroups->count() }} periode.
        </div>

        <!-- ARSIP INVOICE PER BULAN -->

        <section class="archive-list">

            @forelse($invoiceGroups as $period => $summary)

                @php
                    $periodDate = \Carbon\Carbon::createFromFormat('Y-m-d', $period . '-01');

                    $monthName = $periodDate
                        ->locale('id')
                        ->translatedFormat('F Y');
                @endphp

                <article
                    class="month-card {{ $period === $openPeriod ? 'open' : '' }}"
                    data-year="{{ substr($period, 0, 4) }}"
                    data-month="{{ substr($period, 5, 2) }}"
                >

                    <!-- HEADER FOLDER BULAN -->

                    <a
                        href="{{ route('invoice.index', array_merge($filters, ['period' => $period === $openPeriod ? 'closed' : $period])) }}"
                        class="month-header"
                        style="text-decoration:none;color:inherit;text-align:left"
                        aria-expanded="{{ $period === $openPeriod ? 'true' : 'false' }}"
                    >

                        <div class="folder-icon">

                            <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                <path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            </svg>

                        </div>

                        <div class="month-info">

                            <div class="month-title">
                                {{ $monthName }}
                            </div>

                            <div class="month-subtitle">
                                Arsip dokumen pembayaran
                            </div>

                        </div>

                        <div class="month-amount">

                            <div class="month-amount-label">
                                TOTAL PEMBAYARAN
                            </div>

                            <div class="month-amount-value">
                                Rp {{ number_format($summary->invoice_total, 0, ',', '.') }}
                            </div>

                        </div>

                        <span class="month-count">
                            {{ $summary->invoice_count }} Invoice
                        </span>

                        <svg class="chevron" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>

                    </a>

                    <!-- ISI FOLDER BULAN -->
                    @if($period === $openPeriod && $selectedInvoices !== null)

                    <div class="month-body">

                        <div class="table-wrapper">

                            <table class="invoice-table">

                                <thead>
                                    <tr>
                                        <th>NO.</th>
                                        <th>NOMOR INVOICE</th>
                                        <th>PELANGGAN</th>
                                        <th>TANGGAL BAYAR</th>
                                        <th>METODE</th>
                                        <th>NOMINAL</th>
                                        <th>STATUS</th>
                                        <th>DOKUMEN</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    @foreach($selectedInvoices as $pay)

                                        @php
                                            $invoiceNumber = 'INV-' . str_pad($pay->id, 5, '0', STR_PAD_LEFT);

                                            $customerName = $pay->pelanggan->customer_name ?? 'Pelanggan tidak tersedia';

                                            $packageName = $pay->pelanggan->paket->package_name ?? 'Layanan Internet';

                                            $paymentStatus = $pay->status_payment ?? '-';

                                            $isPaid = strtolower($paymentStatus) === 'lunas';

                                            $searchText = strtolower(
                                                $customerName . ' ' .
                                                $invoiceNumber . ' ' .
                                                $packageName
                                            );
                                        @endphp

                                        <tr
                                            class="invoice-row"
                                            data-search="{{ $searchText }}"
                                            data-amount="{{ $pay->amount_paid }}"
                                        >

                                            <td class="row-number">
                                                {{ $selectedInvoices->firstItem() + $loop->index }}
                                            </td>

                                            <td>
                                                <span class="invoice-number">
                                                    {{ $invoiceNumber }}
                                                </span>
                                            </td>

                                            <td>

                                                <div class="customer-cell">

                                                    <div class="customer-avatar">
                                                        {{ strtoupper(substr($customerName, 0, 1)) }}
                                                    </div>

                                                    <div>

                                                        <div class="customer-name">
                                                            {{ $customerName }}
                                                        </div>

                                                        <div class="customer-package">
                                                            {{ $packageName }}
                                                        </div>

                                                    </div>

                                                </div>

                                            </td>

                                            <td>
                                                {{ \Carbon\Carbon::parse($pay->payment_date)->locale('id')->translatedFormat('d M Y') }}
                                            </td>

                                            <td>

                                                <span class="method-tag">

                                                    {{ strtolower($pay->payment_method ?? '') === 'cash'
                                                        ? 'Tunai'
                                                        : ucfirst($pay->payment_method ?? '-') }}

                                                </span>

                                            </td>

                                            <td class="payment-amount">
                                                Rp {{ number_format($pay->amount_paid, 0, ',', '.') }}
                                            </td>

                                            <td>

                                                <span class="status-tag {{ $isPaid ? 'paid' : '' }}">
                                                    {{ strtoupper($paymentStatus) }}
                                                </span>

                                            </td>

                                            <td>

                                                <a
                                                    href="{{ route('invoice.print', $pay->id) }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="btn-invoice"
                                                >

                                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                                        <path d="M14 2v6h6M8 13h8M8 17h8"/>
                                                    </svg>

                                                    Lihat Invoice

                                                </a>

                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                        <div class="month-footer">

                            <span class="month-footer-count">
                                {{ $summary->invoice_count }} dokumen invoice
                            </span>

                            <span>
                                Periode {{ $monthName }}
                            </span>

                        </div>

                        @include('partials.performance-pagination', ['paginator'=>$selectedInvoices, 'unit'=>'invoice'])
                    </div>
                    @endif

                </article>

            @empty

                <div class="empty-state">

                    <div class="empty-icon">

                        <svg width="45" height="45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <path d="M14 2v6h6M8 13h8M8 17h8"/>
                        </svg>

                    </div>

                    <div class="empty-title">
                        Invoice Tidak Ditemukan
                    </div>

                    <div class="empty-description">
                        Coba sesuaikan periode atau pencarian. Invoice hanya berasal dari pembayaran yang tercatat lunas.
                    </div>

                </div>

            @endforelse

            <!-- HASIL PENCARIAN KOSONG -->

            <div class="empty-state" id="noSearchResult" style="display:none;">

                <div class="empty-icon">

                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="m20 20-4-4"/>
                    </svg>

                </div>

                <div class="empty-title">
                    Invoice Tidak Ditemukan
                </div>

                <div class="empty-description">
                    Coba gunakan nama pelanggan, nomor invoice,
                    atau periode yang berbeda.
                </div>

            </div>

        </section>

    </div>

</main>

@include('partials.loading-overlay')

</body>
</html>
