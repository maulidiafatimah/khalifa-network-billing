<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $periodName }} | {{ $companyName }}</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            display: flex;
            height: 100vh;
            overflow: hidden;
            background: #f4f6fa;
            color: #17233c;
            font-family: Inter, sans-serif;
        }

        .main {
            flex: 1;
            min-width: 0;
            height: 100vh;
            overflow-y: auto;
        }

        .topbar {
            height: 70px;
            padding: 0 32px;
            background: white;
            border-bottom: 1px solid #e5eaf1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .topbar-title {
            font-size: 14px;
            font-weight: 700;
        }

        .profile-wrapper {
            position: relative;
        }

        .profile-trigger {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
        }

        .profile-text {
            text-align: right;
            font-size: 13px;
            font-weight: 700;
        }

        .profile-role {
            margin-top: 4px;
            color: #8290a5;
            font-size: 10px;
            font-weight: 500;
        }

        .avatar {
            width: 40px;
            height: 40px;
            display: grid;
            place-items: center;
            background: #e8efff;
            color: #2563eb;
            border-radius: 12px;
            font-weight: 800;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            top: 52px;
            right: 0;
            width: 220px;
            background: white;
            border: 1px solid #e5eaf1;
            border-radius: 11px;
            box-shadow: 0 10px 25px #00000012;
            overflow: hidden;
            z-index: 1000;
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-header {
            padding: 14px;
            background: #f8fafc;
            border-bottom: 1px solid #e5eaf1;
        }

        .logout-button {
            width: 100%;
            padding: 13px 15px;
            border: 0;
            background: white;
            color: #be123c;
            text-align: left;
            font-family: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        .container {
            max-width: 1500px;
            padding: 30px;
            margin: auto;
        }

        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        h1 {
            margin: 0;
            font-size: 26px;
            letter-spacing: -.5px;
        }

        .description {
            color: #8190a6;
            font-size: 12px;
            margin-top: 7px;
        }

        .filter-panel {
            display: flex;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 12px;
            padding: 18px;
            margin-bottom: 22px;
            background: white;
            border: 1px solid #e5eaf1;
            border-radius: 13px;
        }

        .filter-group {
            min-width: 160px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 7px;
            color: #8190a6;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .5px;
        }

        .filter-group select {
            width: 100%;
            padding: 11px;
            border: 1px solid #e0e6ef;
            border-radius: 8px;
            background: white;
            font-family: inherit;
            font-size: 12px;
        }

        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            padding: 11px 17px;
            border: 0;
            border-radius: 8px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary {
            background: #2563eb;
            color: white;
        }

        .btn-dark {
            background: #172b4d;
            color: white;
        }

        /* HEADER DOKUMEN */
        .report-document {
            padding: 28px;
            margin-bottom: 22px;
            background: white;
            border: 1px solid #e5eaf1;
            border-radius: 14px;
        }

        .report-brand {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding-bottom: 22px;
            border-bottom: 2px solid #172b4d;
        }

        .brand-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .brand-logo {
            width: 58px;
            height: 58px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #2563eb, #142c59);
            color: white;
            border-radius: 14px;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: -1px;
            box-shadow: 0 6px 15px #2563eb30;
        }

        .brand-name {
            font-size: 17px;
            font-weight: 800;
            color: #172b4d;
        }

        .brand-subtitle {
            margin-top: 5px;
            font-size: 9px;
            color: #8190a6;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .document-info {
            text-align: right;
            font-size: 10px;
            color: #71809a;
            line-height: 1.8;
        }

        .document-title {
            padding: 24px 0 7px;
            text-align: center;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: 1px;
            color: #172b4d;
            text-transform: uppercase;
        }

        .document-period {
            text-align: center;
            color: #2563eb;
            font-size: 13px;
            font-weight: 700;
        }

        .document-caption {
            margin-top: 8px;
            text-align: center;
            color: #8190a6;
            font-size: 10px;
        }

        /* RINGKASAN */
        .section-heading {
            margin: 25px 0 14px;
            font-size: 13px;
            font-weight: 800;
            color: #172b4d;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 22px;
        }

        .stat-card {
            padding: 19px;
            background: white;
            border: 1px solid #e5eaf1;
            border-radius: 12px;
        }

        .stat-label {
            color: #8190a6;
            font-size: 10px;
            font-weight: 700;
            line-height: 1.5;
        }

        .stat-value {
            margin-top: 12px;
            color: #172b4d;
            font-size: 21px;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .stat-note {
            margin-top: 6px;
            color: #94a3b8;
            font-size: 9px;
        }

        .income-methods {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 22px;
        }

        .method-card {
            padding: 19px;
            background: white;
            border: 1px solid #e5eaf1;
            border-radius: 12px;
        }

        .method-title {
            color: #8190a6;
            font-size: 10px;
            font-weight: 800;
        }

        .method-value {
            margin-top: 10px;
            font-size: 19px;
            font-weight: 800;
        }

        /* GRAFIK */
        .panel {
            padding: 23px;
            background: white;
            border: 1px solid #e5eaf1;
            border-radius: 13px;
            margin-bottom: 22px;
        }

        .panel-title {
            font-size: 14px;
            font-weight: 800;
            color: #172b4d;
        }

        .panel-description {
            color: #8190a6;
            font-size: 10px;
            margin-top: 5px;
        }

        .chart {
            display: grid;
            grid-template-columns: repeat(var(--chart-count), minmax(12px, 1fr));
            gap: 8px;
            align-items: end;
            min-height: 230px;
            margin-top: 20px;
            padding: 12px 5px 0;
            border-bottom: 1px solid #e5eaf1;
            overflow-x: auto;
        }

        .chart-column {
            min-width: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            height: 205px;
        }

        .chart-bar-area {
            width: 100%;
            height: 165px;
            display: flex;
            justify-content: center;
            align-items: flex-end;
        }

        .chart-bar {
            width: min(32px, 75%);
            min-height: 0;
            background: linear-gradient(180deg, #60a5fa, #2563eb);
            border-radius: 5px 5px 0 0;
        }

        .chart-label {
            margin-top: 9px;
            color: #71809a;
            font-size: 9px;
            font-weight: 700;
        }

        .chart-value {
            margin-top: 4px;
            color: #94a3b8;
            font-size: 8px;
        }

        /* TABEL TRANSAKSI */
        .table-panel {
            padding: 0;
            overflow: hidden;
        }

        .table-header {
            padding: 20px 22px;
            border-bottom: 1px solid #e5eaf1;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        th {
            padding: 13px 16px;
            background: #f8fafc;
            color: #8190a6;
            font-size: 9px;
            font-weight: 800;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: .4px;
        }

        td {
            padding: 14px 16px;
            border-bottom: 1px solid #edf0f5;
            font-size: 11px;
        }

        .badge {
            display: inline-block;
            padding: 5px 8px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 800;
        }

        .badge-cash {
            color: #166534;
            background: #dcfce7;
        }

        .badge-transfer {
            color: #1d4ed8;
            background: #eff6ff;
        }

        .badge-paid {
            color: #166534;
            background: #dcfce7;
        }

        .badge-other {
            color: #be123c;
            background: #fff1f2;
        }

        .empty {
            padding: 35px;
            text-align: center;
            color: #94a3b8;
        }

        .report-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5eaf1;
            color: #8190a6;
            font-size: 9px;
            line-height: 1.7;
        }

        .signature {
            width: 190px;
            text-align: center;
        }

        .signature-space {
            height: 65px;
        }

        /* Elemen khusus PDF tidak tampil di website */
        .report-document,
        .report-footer {
            display: none;
        }

        /* CETAK / PDF */
        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        @media print {

        /* Elemen dokumen resmi hanya tampil saat dicetak */
            .report-document {
                display: block !important;
            }

            .report-footer {
                display: flex !important;
            }

            .page-header {
                display: none !important;
            }

            body {
                display: block !important;
                height: auto !important;
                overflow: visible !important;
                background: white !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .app-sidebar,
            .topbar,
            .filter-panel,
            .no-print {
                display: none !important;
            }

            .main {
                width: 100% !important;
                height: auto !important;
                overflow: visible !important;
            }

            .container {
                width: 100% !important;
                max-width: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .report-document,
            .stat-card,
            .method-card,
            .panel {
                box-shadow: none !important;
                break-inside: avoid;
            }

            .report-document {
                border: 1px solid #dce3ed !important;
            }

            .stats {
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            }

            .table-panel {
                overflow: visible !important;
                break-inside: auto !important;
            }

            table {
                width: 100% !important;
                min-width: 0 !important;
            }

            thead {
                display: table-header-group;
            }

            tr {
                break-inside: avoid;
            }

            th, td {
                padding: 8px !important;
                font-size: 8px !important;
            }

            .chart {
                overflow: visible !important;
            }
        }

        @media(max-width: 950px) {
            .stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media(max-width: 650px) {
            .container {
                padding: 17px;
            }

            .topbar {
                padding: 0 17px;
            }

            .stats,
            .income-methods {
                grid-template-columns: 1fr;
            }

            .report-brand {
                align-items: flex-start;
                flex-direction: column;
            }

            .document-info {
                text-align: left;
            }
        }
        @media print {
            body.kn-staff:not(.kn-report-full) .main {display:none!important}
            body.kn-staff:not(.kn-report-full)::after {content:"Gunakan tombol Simpan PDF Lengkap agar semua transaksi periode ini tercetak.";display:block;padding:24px;color:#18233e}
        }
    </style>
    <link rel="stylesheet" href="{{ asset('khalifa/staff.css') }}?v=20261223-r2">
    @include('partials.ux-head')
</head>

<body class="kn-staff {{ $printMode ? 'kn-report-full' : '' }}">

    @include('partials.admin-sidebar')

    @php
        $maxChartValue = max($chartData ?: [0]);
    @endphp

    <main class="main">

        @include('partials.kn-topbar',['pageTitle'=>'Pelaporan Keuangan'])

        <section class="container">

            <div class="page-header">
                <div>
                    <h1>Pelaporan</h1>
                    <p class="description">
                        Pusat laporan transaksi dan pendapatan perusahaan.
                    </p>
                </div>
            </div>

            {{-- FILTER PERIODE --}}
            <form action="{{ route('pelaporan.index') }}"
                  method="GET"
                  class="filter-panel no-print">

                <div class="filter-group">
                    <label>JENIS LAPORAN</label>
                    <select name="period" id="periodFilter">
                        <option value="monthly" {{ $period === 'monthly' ? 'selected' : '' }}>
                            Laporan Bulanan
                        </option>
                        <option value="yearly" {{ $period === 'yearly' ? 'selected' : '' }}>
                            Laporan Tahunan
                        </option>
                    </select>
                </div>

                <div class="filter-group" id="monthFilter">
                    <label>BULAN</label>
                    <select name="month">
                        @foreach($monthNames as $index => $name)
                            <option value="{{ $index + 1 }}"
                                {{ $month == $index + 1 ? 'selected' : '' }}>
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label>TAHUN</label>
                    <select name="year">
                        @foreach($years as $availableYear)
                            <option value="{{ $availableYear }}"
                                {{ $year == $availableYear ? 'selected' : '' }}>
                                {{ $availableYear }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    Tampilkan Laporan
                </button>

                @if($printMode)
                    <button type="button" class="btn btn-dark" onclick="window.print()">Simpan PDF</button>
                    <a class="kn-btn secondary" href="{{ route('pelaporan.index', ['period'=>$period, 'month'=>$month, 'year'=>$year]) }}">Kembali ke Laporan</a>
                @else
                    <a class="btn btn-dark" target="_blank" rel="noopener"
                       href="{{ route('pelaporan.index', ['period'=>$period, 'month'=>$month, 'year'=>$year, 'print'=>1]) }}">Simpan PDF Lengkap</a>
                @endif

            </form>

            {{-- IDENTITAS DOKUMEN --}}
            <div class="report-document">

                <div class="report-brand">

                    <div class="brand-left">

                        <img class="brand-logo" src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('khalifa/invoice-logo.png'))) }}" alt="Khalifa Network" style="width:120px;height:48px;object-fit:contain;background:#fff;border-radius:0">

                        <div>
                            <div class="brand-name">
                                {{ $companyName }}
                            </div>

                            <div class="brand-subtitle">
                                BILLING MANAGEMENT SYSTEM
                            </div>
                        </div>

                    </div>

                    <div class="document-info">
                        <div><strong>No. Laporan:</strong> {{ $reportCode }}</div>
                        <div><strong>Tanggal Cetak:</strong> {{ $generatedAt->format('d-m-Y H:i') }}</div>
                        <div><strong>Dibuat Oleh:</strong> {{ auth()->user()->name }}</div>
                    </div>

                </div>

                <div class="document-title">
                    {{ $periodName }}
                </div>

                <div class="document-period">
                    {{ $periodDescription }}
                </div>

                <div class="document-caption">
                    Ringkasan pendapatan dan transaksi pembayaran perusahaan.
                </div>

            </div>

            {{-- RINGKASAN --}}
            <div class="section-heading">
                RINGKASAN KEUANGAN
            </div>

            <div class="stats">

                <div class="stat-card">
                    <div class="stat-label">TOTAL PENDAPATAN</div>
                    <div class="stat-value">
                        Rp{{ number_format($totalIncome, 0, ',', '.') }}
                    </div>
                    <div class="stat-note">
                        Dari transaksi berstatus Lunas
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">TOTAL TRANSAKSI</div>
                    <div class="stat-value">
                        {{ number_format($totalTransactions, 0, ',', '.') }}
                    </div>
                    <div class="stat-note">
                        Seluruh transaksi dalam periode
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">TRANSAKSI LUNAS</div>
                    <div class="stat-value">
                        {{ number_format($totalPaid, 0, ',', '.') }}
                    </div>
                    <div class="stat-note">
                        Transaksi berhasil dibayar
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">TRANSAKSI NON-LUNAS</div>
                    <div class="stat-value">
                        {{ number_format($totalOther, 0, ',', '.') }}
                    </div>
                    <div class="stat-note">
                        Transaksi selain status Lunas
                    </div>
                </div>

            </div>

            {{-- METODE PEMBAYARAN --}}
            <div class="section-heading">
                RINCIAN METODE PEMBAYARAN
            </div>

            <div class="income-methods">

                <div class="method-card">
                    <div class="method-title">
                        PEMBAYARAN TUNAI
                    </div>

                    <div class="method-value">
                        Rp{{ number_format($cashIncome, 0, ',', '.') }}
                    </div>

                    <div class="stat-note">
                        {{ number_format($cashTransactions) }} transaksi Lunas
                    </div>
                </div>

                <div class="method-card">
                    <div class="method-title">
                        PEMBAYARAN TRANSFER
                    </div>

                    <div class="method-value">
                        Rp{{ number_format($transferIncome, 0, ',', '.') }}
                    </div>

                    <div class="stat-note">
                        {{ number_format($transferTransactions) }} transaksi Lunas
                    </div>
                </div>

            </div>

            {{-- GRAFIK --}}
            <div class="panel">

                <div class="panel-title">
                    {{ $chartTitle }}
                </div>

                <div class="panel-description">
                    @if($period === 'monthly')
                        Pergerakan pendapatan harian selama {{ $periodDescription }}.
                    @else
                        Perbandingan pendapatan setiap bulan selama {{ $year }}.
                    @endif
                </div>

                <div class="chart"
                     style="--chart-count: {{ count($chartLabels) }};">

                    @foreach($chartLabels as $index => $label)

                        @php
                            $value = (float) ($chartData[$index] ?? 0);

                            $barHeight = $maxChartValue > 0
                                ? ($value / $maxChartValue) * 100
                                : 0;
                        @endphp

                        <div class="chart-column">

                            <div class="chart-bar-area">

                                <div class="chart-bar"
                                     style="height:{{ $barHeight }}%;"
                                     title="{{ $label }}: Rp{{ number_format($value, 0, ',', '.') }}">
                                </div>

                            </div>

                            <div class="chart-label">
                                {{ $label }}
                            </div>

                            <div class="chart-value">
                                {{ $value > 0
                                    ? number_format($value / 1000000, 1, ',', '.') . ' jt'
                                    : '-' }}
                            </div>

                        </div>

                    @endforeach

                </div>

            </div>

            {{-- DETAIL TRANSAKSI --}}
            <div class="section-heading">
                RINCIAN TRANSAKSI PEMBAYARAN
            </div>

            <div class="panel table-panel">

                <div class="table-header">
                    <div class="panel-title">
                        Daftar Transaksi
                    </div>

                    <div class="panel-description">
                        Periode {{ $periodDescription }} •
                        {{ number_format($totalTransactions) }} transaksi
                    </div>
                </div>

                <div class="table-responsive">

                    <table>
                        <thead>
                            <tr>
                                <th>No. Transaksi</th>
                                <th>Tanggal</th>
                                <th>Jam</th>
                                <th>Nama Pelanggan</th>
                                <th>Paket Internet</th>
                                <th>Metode</th>
                                <th>Nominal</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($payments as $payment)

                                <tr>

                                    <td>
                                        TRX-{{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}
                                    </td>

                                    <td>
                                        {{ \Carbon\Carbon::parse($payment->payment_date)->format('d/m/Y') }}
                                    </td>

                                    <td>
                                        {{ $payment->payment_time
                                            ? \Carbon\Carbon::parse($payment->payment_time)->format('H:i')
                                            : '-' }}
                                    </td>

                                    <td style="font-weight:700;">
                                        {{ $payment->pelanggan->customer_name ?? 'Data pelanggan tidak tersedia' }}
                                    </td>

                                    <td>
                                        {{ $payment->pelanggan->paket->package_name ?? '-' }}
                                    </td>

                                    <td>
                                        @if($payment->payment_method === 'cash')
                                            <span class="badge badge-cash">Tunai</span>
                                        @else
                                            <span class="badge badge-transfer">
                                                {{ ucfirst($payment->payment_method) }}
                                            </span>
                                        @endif
                                    </td>

                                    <td style="font-weight:700;">
                                        Rp{{ number_format($payment->amount_paid, 0, ',', '.') }}
                                    </td>

                                    <td>
                                        @if(strtolower($payment->status_payment) === 'lunas')
                                            <span class="badge badge-paid">Lunas</span>
                                        @else
                                            <span class="badge badge-other">
                                                {{ $payment->status_payment }}
                                            </span>
                                        @endif
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="8" class="empty">
                                        Belum ada transaksi untuk periode ini.
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                        @if($payments->isNotEmpty())
                            <tfoot>
                                <tr style="background:#f8fafc;">
                                    <td colspan="6" style="font-weight:800;">
                                        TOTAL PENDAPATAN LUNAS
                                    </td>

                                    <td colspan="2" style="font-weight:800;color:#166534;">
                                        Rp{{ number_format($totalIncome, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tfoot>
                        @endif

                    </table>

                </div>

                @unless($printMode)
                    @include('partials.performance-pagination', ['paginator'=>$payments, 'unit'=>'transaksi'])
                @endunless

            </div>

            {{-- CATATAN DAN TANDA TANGAN --}}
            <div class="report-footer">

                <div>
                    <strong>{{ $companyName }}</strong><br>
                    Laporan ini dibuat secara otomatis berdasarkan data transaksi
                    pada sistem Billing.<br>
                    Dokumen dibuat pada {{ $generatedAt->format('d-m-Y H:i') }}.
                </div>

                <div class="signature">
                    Mengetahui,<br>
                    Manajemen {{ $companyName }}

                    <div class="signature-space"></div>

                    <strong>( ................................ )</strong>
                </div>

            </div>

        </section>

    </main>

    <script>
        // Dropdown profil


        // Tampilkan / sembunyikan filter bulan sesuai jenis laporan
        const periodFilter = document.getElementById('periodFilter');
        const monthFilter = document.getElementById('monthFilter');

        function toggleMonthFilter() {
            monthFilter.style.display =
                periodFilter.value === 'monthly' ? 'block' : 'none';
        }

        periodFilter.addEventListener('change', toggleMonthFilter);

        toggleMonthFilter();
        @if($printMode)
            window.addEventListener('load', () => window.print(), {once:true});
        @endif
    </script>

    @include('partials.loading-overlay')
</body>
</html>