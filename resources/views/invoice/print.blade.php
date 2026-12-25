<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Invoice #{{ str_pad($pembayaran->id, 5, '0', STR_PAD_LEFT) }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-blue: #0052cc;
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --border-color: #e2e8f0;
            --bg-light: #f9faff;
        }

        body { 
            font-family: 'Inter', sans-serif; 
            background-color: var(--bg-light);
            color: var(--text-dark);
            line-height: 1.5;
            margin: 0;
            padding: 40px 20px;
        }

        /* TOMBOL AKSI SEBELUM PRINT */
        .no-print { 
            max-width: 750px;
            margin: 0 auto 20px;
            text-align: right;
        }

        .btn-print {
            background-color: var(--primary-blue);
            color: white;
            padding: 10px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(0, 82, 204, 0.15);
        }

        .btn-print:hover { 
            background-color: #0040a3;
            transform: translateY(-1px);
        }

        /* KOTAK INVOICE UTAMA (SINKRON PREMIUM BENTO CARD) */
        .invoice-box { 
            max-width: 750px; 
            margin: auto; 
            background: #fff;
            padding: 50px; 
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.02);
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
            box-sizing: border-box;
        }

        /* WATERMARK STEMPEL LUNAS KHAS DASHBOARD */
        .stamp-lunas {
            position: absolute;
            top: 38%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-15deg);
            font-size: 80px;
            font-weight: 900;
            color: rgba(0, 82, 204, 0.04);
            text-transform: uppercase;
            letter-spacing: 8px;
            border: 6px double rgba(0, 82, 204, 0.04);
            padding: 5px 25px;
            border-radius: 12px;
            pointer-events: none;
            user-select: none;
        }

        /* HEADER SECTION */
        .invoice-header { 
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 1px solid var(--border-color); 
            padding-bottom: 25px; 
            margin-bottom: 35px; 
        }

        .brand-title { 
            font-weight: 800; 
            font-size: 24px; 
            color: var(--primary-blue); 
            letter-spacing: -1px;
            margin: 0;
        }

        .brand-sub { 
            font-size: 12px; 
            color: var(--text-gray); 
            margin-top: 6px; 
            line-height: 1.5; 
        }

        .invoice-meta { 
            text-align: right; 
        }

        .invoice-label { 
            font-size: 26px; 
            font-weight: 800; 
            color: var(--text-dark); 
            margin: 0; 
            letter-spacing: -0.5px;
        }

        .status-pill { 
            font-size: 11px; 
            font-weight: 800; 
            padding: 4px 14px; 
            background: #eef4ff; 
            color: var(--primary-blue); 
            border-radius: 6px; 
            display: inline-block; 
            margin-top: 8px; 
            text-transform: uppercase; 
        }

        /* GRID INFORMASI DATA */
        .invoice-details-grid { 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            gap: 40px; 
            margin-bottom: 35px; 
        }

        .details-column h4 { 
            font-size: 11px; 
            color: var(--text-gray); 
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
            margin: 0 0 10px 0; 
        }

        .details-column p { 
            margin: 4px 0; 
            font-size: 14px; 
            line-height: 1.5; 
        }

        /* TABEL LAYANAN INTERNET */
        .invoice-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 40px; 
        }

        .invoice-table th { 
            text-align: left; 
            padding: 12px 10px; 
            font-size: 11px; 
            font-weight: 700; 
            color: var(--text-gray); 
            text-transform: uppercase; 
            border-bottom: 2px solid var(--border-color); 
        }

        .invoice-table td { 
            padding: 20px 10px; 
            font-size: 14px; 
            border-bottom: 1px solid var(--border-color); 
        }

        /* ITEM SUMMARY & TOTAL AKHIR */
        .invoice-footer-layout { 
            display: flex; 
            justify-content: space-between; 
            align-items: flex-start; 
            gap: 30px; 
        }

        .invoice-notes { 
            width: 55%; 
            background: #f8fafc; 
            border: 1px solid var(--border-color); 
            padding: 20px; 
            border-radius: 12px; 
            box-sizing: border-box; 
        }

        .invoice-notes strong { 
            font-size: 13px; 
            display: block; 
            margin-bottom: 5px; 
        }

        .invoice-notes p { 
            margin: 0; 
            font-size: 12px; 
            color: var(--text-gray); 
            line-height: 1.5; 
        }

        .invoice-calc-box { 
            width: 38%; 
        }

        .calc-item { 
            display: flex; 
            justify-content: space-between; 
            font-size: 14px; 
            margin-bottom: 10px; 
        }

        .calc-item.final-total { 
            border-top: 2px dashed var(--border-color); 
            padding-top: 15px; 
            margin-top: 15px; 
            font-weight: 800; 
        }

        .footer-thanks {
            text-align: center;
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px dashed var(--border-color);
            font-size: 12px;
            color: var(--text-gray);
            line-height: 1.6;
        }

        /* MEDIA CETAK KERTAS (PRINTER STYLING) */
        @media print { 
            body { 
                background-color: white; 
                padding: 0; 
            }
            .invoice-box { 
                box-shadow: none; 
                border: none; 
                width: 100%; 
                padding: 20px 0;
            }
            .no-print { 
                display: none; 
            } 
            .invoice-notes {
                background: #f8fafc !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .status-pill {
                background: #eef4ff !important;
                color: #0052cc !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="no-print">
        <button class="btn-print" onclick="window.print()">Cetak Faktur Sekarang 📄</button>
    </div>
    
    <div class="invoice-box">
        <div class="stamp-lunas">Lunas</div>

        <div class="invoice-header">
            <div>
                <h1 class="brand-title">{{ \App\Models\Setting::where('key', 'company_name')->first()->value ?? 'NetManage' }}</h1>
                <div class="brand-sub">
                    Sistem Billing Integrasi Infrastruktur Jaringan<br>
                    Lembar Dokumen Autentik Digital
                </div>
            </div>
            <div class="invoice-meta">
                <h3 class="invoice-label">INVOICE</h3>
                <span class="status-pill">Lunas</span>
                <p style="font-size: 12px; color: var(--text-gray); margin: 12px 0 0 0; line-height: 1.4;">
                    <strong>No. Seri:</strong> #INV-{{ str_pad($pembayaran->id, 5, '0', STR_PAD_LEFT) }}<br>
                    <strong>Tanggal Bayar:</strong> {{ date('d M Y', strtotime($pembayaran->payment_date)) }}
                </p>
            </div>
        </div>

        <div class="invoice-details-grid">
            <div class="details-column">
                <h4>Ditagihkan Kepada:</h4>
                <p><strong>{{ $pembayaran->pelanggan->customer_name }}</strong></p>
                <p style="color: var(--text-gray); font-size: 13px;">
                    {{ $pembayaran->pelanggan->address ?? 'Alamat Terdaftar Berlangganan' }}
                </p>
            </div>
            <div class="details-column" style="padding-left: 20px;">
                <h4>Informasi Transaksi:</h4>
                <p><strong>Metode Pembayaran:</strong> {{ $pembayaran->payment_method }}</p>
                <p><strong>Status Jaringan:</strong> <span style="color: #16a34a; font-weight: bold;">Aktif Terkendali</span></p>
            </div>
        </div>

        <table class="invoice-table">
            <thead>
                <tr>
                    <th style="width: 75%">Deskripsi Layanan Jaringan</th>
                    <th style="text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div style="font-weight: 700; color: var(--text-dark);">
                            Paket {{ $pembayaran->pelanggan->paket->package_name ?? 'Layanan Internet' }}
                        </div>
                        <div style="font-size: 12px; color: var(--text-gray); margin-top: 4px;">
                            Biaya bulanan langganan internet paket bandwidth regular kuota unlimited.
                        </div>
                    </td>
                    <td style="text-align: right; font-weight: 700; color: var(--text-dark); font-size: 15px;">
                        Rp {{ number_format($pembayaran->amount_paid, 0, ',', '.') }}
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="invoice-footer-layout">
            <div class="invoice-notes">
                <strong>Catatan Sistem:</strong>
                <p>Pembayaran sudah terverifikasi lunas secara otomatis oleh billing core engine. Dokumen ini sah dan dicetak via dashboard utama tanpa membutuhkan tanda tangan basah.</p>
            </div>

            <div class="invoice-calc-box">
                <div class="calc-item">
                    <span style="color: var(--text-gray);">Subtotal Layanan</span>
                    <span>Rp {{ number_format($pembayaran->amount_paid, 0, ',', '.') }}</span>
                </div>
                <div class="calc-item final-total">
                    <span style="font-size: 14px; color: var(--text-dark);">TOTAL SELESAI</span>
                    <span style="font-size: 22px; color: var(--primary-blue);">Rp {{ number_format($pembayaran->amount_paid, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <div class="footer-thanks">
            Terima kasih telah menggunakan layanan dari <strong>{{ \App\Models\Setting::where('key', 'company_name')->first()->value ?? 'NetManage' }}</strong>.<br>
            Simpan bukti pembayaran digital ini sebagai referensi pelaporan resmi instansi lo.
        </div>
    </div>

    @include('partials.loading-overlay')
</body>
</html>