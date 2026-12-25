<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $number }}</title>
<style>
@page { margin: 42px; }
body { font-family: DejaVu Sans,sans-serif; font-size:11px; color:#17233c; }
table { width:100%; border-collapse:collapse; }
td { vertical-align:top; }
.muted { color:#64748b; }
.brand { color:#1d4ed8; font-size:21px; font-weight:bold; }
.title { font-size:24px; font-weight:bold; }
.right { text-align:right; }
.pill { display:inline-block; padding:6px 11px; color:#166534; background:#dcfce7; font-weight:bold; }
.rule { border-bottom:1px solid #dfe6ee; padding-bottom:23px; margin-bottom:26px; }
.label { font-size:10px; color:#64748b; text-transform:uppercase; margin-bottom:7px; }
.details td { width:50%; padding-bottom:24px; line-height:1.6; }
.channel { margin:0 0 24px; padding:14px 16px; border:1px solid #dce5ef; background:#f8fafc; }
.channel td { line-height:1.6; padding:3px 0; }
.items th { text-align:left; padding:12px; background:#f1f5f9; color:#475569; font-size:10px; }
.items td { padding:18px 12px; border-bottom:1px solid #dfe6ee; }
.total { margin-top:22px; background:#eff6ff; padding:17px 15px; }
.notes { margin-top:28px; padding:15px; border:1px solid #e2e8f0; line-height:1.6; }
</style>
</head>
<body>
<table class="rule">
<tr>
<td><div class="brand">{{ $company }}</div><div class="muted">Layanan Internet</div></td>
<td class="right"><div class="title">INVOICE</div><div style="margin-top:8px"><span class="pill">LUNAS</span></div><div style="margin-top:12px">{{ $number }}</div></td>
</tr>
</table>
<table class="details">
<tr>
<td><div class="label">Pelanggan</div><strong>{{ $customer }}</strong><div class="muted">{{ $address }}</div></td>
<td><div class="label">Informasi pembayaran</div>Periode: {{ $period }}<br>Tanggal bayar: {{ $paidDate }}<br>Jam bayar: {{ $paidTime }}<br>Metode: {{ $method }}</td>
</tr>
</table>
<div class="channel">
    <div class="label">Pembayaran melalui</div>
    <table>
        <tr><td style="width:40%">Kanal pembayaran</td><td><strong>{{ $channel }}</strong></td></tr>
        @if($isCollector)
            <tr><td>Nama Mitra / Warung</td><td><strong>{{ $partner }}</strong></td></tr>
            <tr><td>Nama Kolektor</td><td>{{ $collector }}</td></tr>
            <tr><td>Status validasi</td><td>{{ $validation }}</td></tr>
            <tr><td>Waktu validasi</td><td>{{ $validatedAt }}</td></tr>
        @endif
    </table>
</div>
<table class="items">
<thead><tr><th>DESKRIPSI LAYANAN</th><th style="text-align:right">NOMINAL</th></tr></thead>
<tbody><tr><td><strong>Paket {{ $package }}</strong><div class="muted" style="margin-top:6px">Tagihan internet bulanan · {{ $period }}</div></td><td class="right"><strong>{{ $amount }}</strong></td></tr></tbody>
</table>
<div class="total"><table><tr><td style="padding-top:5px;font-weight:bold">TOTAL BAYAR</td><td class="right" style="font-size:20px;color:#1d4ed8;font-weight:bold">{{ $amount }}</td></tr></table></div>
<div class="notes"><strong>{{ $isCollector ? 'Pembayaran melalui mitra telah disetujui Admin.' : 'Pembayaran telah diterima oleh Admin.' }}</strong><br><span class="muted">Dokumen ini merupakan bukti pembayaran yang tercatat pada sistem billing {{ $company }}. Terima kasih atas pembayaran Anda.</span></div>
</body>
</html>
