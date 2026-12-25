<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 40px;
            background: #f1f5f9;
            font-family: Arial, sans-serif;
            color: #1e293b;
        }

        .receipt {
            width: 380px;
            margin: 0 auto;
            background: white;
            padding: 28px;
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        }

        .header {
            text-align: center;
            border-bottom: 1px dashed #cbd5e1;
            padding-bottom: 18px;
            margin-bottom: 18px;
        }

        .company {
            font-size: 20px;
            font-weight: 800;
            color: #1e3a8a;
        }

        .title {
            margin-top: 5px;
            font-size: 13px;
            font-weight: 700;
            color: #64748b;
        }

        .success {
            text-align: center;
            background: #ecfdf5;
            color: #047857;
            padding: 10px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .row {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 11px;
            font-size: 13px;
        }

        .label {
            color: #64748b;
        }

        .value {
            text-align: right;
            font-weight: 700;
        }

        .total {
            border-top: 1px dashed #cbd5e1;
            margin-top: 18px;
            padding-top: 18px;
        }

        .total .value {
            font-size: 20px;
            color: #0052cc;
        }

        .footer {
            text-align: center;
            border-top: 1px dashed #cbd5e1;
            margin-top: 20px;
            padding-top: 18px;
            font-size: 11px;
            color: #64748b;
            line-height: 1.5;
        }

        .actions {
            width: 380px;
            margin: 20px auto 0;
            display: flex;
            gap: 10px;
        }

        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            font-size: 13px;
        }

        .btn-print {
            background: #0052cc;
            color: white;
        }

        .btn-back {
            background: white;
            color: #1e293b;
            border: 1px solid #cbd5e1;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .receipt {
                width: 100%;
                box-shadow: none;
                border-radius: 0;
            }

            .actions {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="receipt">

        <div class="header">
            <div class="company">
                {{ \App\Models\Setting::where('key', 'company_name')->first()->value ?? 'NetManage' }}
            </div>

            <div class="title">
                STRUK PEMBAYARAN
            </div>
        </div>

        <div class="success">
            ✓ PEMBAYARAN BERHASIL
        </div>

        <div class="row">
            <span class="label">Pelanggan</span>
            <span class="value">
                {{ $pembayaran->pelanggan->customer_name }}
            </span>
        </div>

        <div class="row">
            <span class="label">Paket</span>
            <span class="value">
                {{ $pembayaran->pelanggan->paket->package_name ?? '-' }}
            </span>
        </div>

        <div class="row">
            <span class="label">Metode</span>
            <span class="value">
                Pembayaran Tunai
            </span>
        </div>

        <div class="row">
            <span class="label">Tanggal</span>
            <span class="value">
                {{ date('d-m-Y', strtotime($pembayaran->payment_date)) }}
            </span>
        </div>

        <div class="row">
            <span class="label">Jam</span>
            <span class="value">
                {{ $pembayaran->payment_time ?? '-' }}
            </span>
        </div>

        @php
            $collector = auth()->user()->isKolektor()
                ? auth()->user()->collector
                : null;
        @endphp

        @if($collector)

            <div class="row">
                <span class="label">Kolektor</span>
                <span class="value">
                    {{ $collector->user->name }}
                </span>
            </div>

            <div class="row">
                <span class="label">Warung</span>
                <span class="value">
                    {{ $collector->warung_name }}
                </span>
            </div>

            <div class="row">
                <span class="label">Titik Layanan</span>
                <span class="value">
                    {{ $collector->servicePoint->name ?? '-' }}
                </span>
            </div>

        @endif

        <div class="row total">
            <span class="label">TOTAL BAYAR</span>

            <span class="value">
                Rp {{ number_format($pembayaran->amount_paid, 0, ',', '.') }}
            </span>
        </div>

        <div class="footer">
            Status pembayaran: <strong>LUNAS</strong><br>
            Terima kasih telah melakukan pembayaran.
        </div>

    </div>

    <div class="actions">

        <button
            class="btn btn-print"
            onclick="window.print()"
        >
            Cetak Struk
        </button>

        <a
            href="{{ route('kolektor.riwayat') }}"
            class="btn btn-back"
        >
            Kembali
        </a>

    </div>

    @include('partials.loading-overlay')
</body>
</html>