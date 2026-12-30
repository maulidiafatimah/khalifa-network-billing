<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $number }}</title>
<style>
@page { margin: 35px 45px; }
body { font-family: DejaVu Sans,sans-serif; font-size:11px; color:#172b4d; margin:0; }
table { width:100%; border-collapse:collapse; table-layout:fixed; }
td { vertical-align:top; overflow-wrap:break-word; }
.muted { color:#64748b; } .right { text-align:right; }
.brand { width:150px; height:auto; }
.header { padding-bottom:15px;border-bottom:1px solid #dfe8f3; }
.hero { margin-top:18px; background:#edf4fe; padding:15px 20px; border-radius:12px; }
.hero h1 { font-size:21px; margin:12px 0 7px; color:#153a8a; }
.hero p { margin:0;line-height:1.5; }
.hero img { width:180px;height:auto; }
.pill { padding:5px 10px; background:#dcfce7;color:#166534; font-weight:bold;font-size:10px; }
.label { color:#64748b; font-size:10px; }
.section { margin-top:18px; font-weight:bold;font-size:12px; }
.details { margin-top:6px; } .details td { padding:8px 8px; border-bottom:1px solid #e8edf4; }
.details td:first-child { color:#64748b;width:38%; }
.details td:last-child { text-align:right; }
.amount { margin-top:18px; padding:16px; background:#173b91; color:#fff;border-radius:10px; }
.foot { margin-top:16px; color:#64748b;font-size:9px;text-align:center;line-height:1.6; }
</style>
</head>
<body>
<table class="header"><tr>
<td><img class="brand" src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('khalifa/invoice-logo.png'))) }}" alt="Khalifa Network"><div class="muted" style="margin-top:4px">{{ $company }}</div></td>
<td class="right"><strong style="font-size:16px">INVOICE</strong><br><span class="muted">{{ $number }}</span><br><span style="font-size:10px">{{ $period }}</span></td>
</tr></table>
<div class="hero"><table><tr>
<td style="width:64%"><span class="pill">LUNAS</span><h1>Pembayaran berhasil</h1><p>Halo, <strong>{{ $customer }}</strong>.<br>Terima kasih sudah membayar tagihan internet Anda.</p></td>
<td class="right"><img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('khalifa/invoice-router.png'))) }}" alt=""></td>
</tr></table></div>
<div class="section">Rincian pembayaran</div>
<table class="details">
<tr><td>Nama pelanggan</td><td><strong>{{ $customer }}</strong></td></tr>
<tr><td>Paket internet</td><td>{{ $package }}</td></tr>
<tr><td>Periode</td><td>{{ $period }}</td></tr>
<tr><td>Tanggal bayar</td><td>{{ $paidDate }}</td></tr>
<tr><td>Jam bayar</td><td>{{ $paidTime }}</td></tr>
<tr><td>Metode pembayaran</td><td>{{ $method }}</td></tr>
<tr><td>Pembayaran melalui</td><td>{{ $channel }}</td></tr>
@if($isCollector)
<tr><td>Mitra / Warung</td><td>{{ $partner }}</td></tr>
<tr><td>Kolektor</td><td>{{ $collector }}</td></tr>
<tr><td>Waktu validasi Admin</td><td>{{ $validatedAt }}</td></tr>
@endif
<tr><td>Status validasi</td><td><strong style="color:#166534">{{ $validation }}</strong></td></tr>
</table>
<div class="amount"><table><tr><td style="padding-top:5px;font-size:12px">Total pembayaran</td><td class="right" style="font-size:21px;font-weight:bold">{{ $amount }}</td></tr></table></div>
<div class="foot">Bukti pembayaran resmi yang tercatat pada sistem billing {{ $company }}.<br>Simpan dokumen ini sebagai arsip pembayaran Anda.</div>
</body>
</html>
