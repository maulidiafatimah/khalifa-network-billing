@extends('pembayaran.validation-layout')
@section('title', 'WhatsApp Gateway')

@section('content')
@php
    $labels = [
        'all'=>'Semua status','Queued'=>'Menunggu Dikirim','Opened'=>'WA Dibuka',
        'Sending'=>'Sedang Diproses','Uncertain'=>'Perlu Cek WA','Sent'=>'Terkirim','Failed'=>'Gagal Dikirim','Skipped'=>'Dilewati','Cancelled'=>'Dibatalkan',
    ];
    $types = ['all'=>'Semua jenis pesan','Reminder'=>'Reminder sebelum jatuh tempo','DueToday'=>'Jatuh Tempo Hari H','Invoice'=>'Invoice Pembayaran'];
@endphp

<style>
    .wa-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.2fr);gap:18px}
    .wa-badge.Queued{background:#fef3c7;color:#92400e}
    .wa-badge.Sending,.wa-badge.Opened{background:#dbeafe;color:#1d4ed8}
    .wa-badge.Sent{background:#dcfce7;color:#166534}
    .wa-badge.Uncertain,.wa-badge.Failed,.wa-badge.Cancelled{background:#ffe4e6;color:#be123c}
    .wa-badge.Skipped{background:#f1f5f9;color:#475569}
    .wa-check{display:flex;align-items:center;gap:8px;font-size:12px;line-height:1.5;color:var(--text)}
    .wa-check input{accent-color:var(--blue);width:16px;height:16px;flex-shrink:0}
    .wa-days{display:flex;gap:8px;flex-wrap:wrap}
    .wa-days label{background:#f8fafc;border:1px solid var(--border);padding:8px 10px;border-radius:8px}
    .wa-template{width:100%;resize:vertical;min-height:188px;line-height:1.6}
    .wa-details summary{cursor:pointer;color:var(--blue);font-size:12px;font-weight:600;margin-top:7px}
    .wa-details p{white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.6;background:#f8fafc;border-radius:8px;padding:11px;font-size:11px;max-width:340px}
    .wa-review{display:grid;gap:8px;min-width:200px}
    .wa-review textarea{font-size:11px;resize:vertical;min-height:55px}
    .wa-authorize{display:grid;gap:8px;max-width:265px}
    .kn-wa-connection-header{display:flex;align-items:center;gap:12px}
    .kn-wa-connection-icon{display:grid;place-items:center;width:46px;height:46px;flex-shrink:0;color:#15803d;background:#e8f7ef;border:1px solid #d4eddf;border-radius:13px}
    .kn-wa-connection-header h2{margin:0 0 4px;font-size:16px}
    .kn-wa-connection-header p{margin:0}
    .kn-wa-status-list{margin:16px 0;border-top:1px solid var(--border);border-bottom:1px solid var(--border);padding:5px 0}
    .kn-wa-status-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 0;font-size:13px}
    .kn-wa-status-row + .kn-wa-status-row{border-top:1px solid var(--border)}
    .kn-wa-connection-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px}
    .kn-wa-connection-actions .pay-btn{min-height:44px}
    .kn-wa-connection-actions svg{width:17px;height:17px}
    .kn-wa-connection-note{margin:12px 0 0;padding:12px 14px;border-radius:9px;border:1px solid #d5e3f6;background:#f2f7ff;color:#1e40af;font-size:12px;line-height:1.6}
    .kn-wa-connection-note.error{background:#fff1f2;border-color:#fecdd3;color:#be123c}
    .kn-wa-disconnect-dialog{width:min(460px,calc(100% - 28px));max-width:460px;border:1px solid var(--border);border-radius:15px;padding:23px;color:var(--text);background:#fff;box-shadow:0 20px 60px rgba(15,23,42,.2)}
    .kn-wa-disconnect-dialog::backdrop{background:rgba(15,23,42,.52)}
    .kn-wa-disconnect-dialog h3{margin:0 0 10px;font-size:18px}
    .kn-wa-disconnect-dialog .pay-input{margin:7px 0 12px}
    @media(max-width:540px){.kn-wa-connection-actions{grid-template-columns:1fr}.kn-wa-connection-header h2{font-size:15px}}
    @media(max-width:1100px){.wa-grid{grid-template-columns:1fr}}
</style>

<div class="pay-heading">
    <div>
        <h1>WhatsApp Gateway</h1>
        <p class="pay-muted">Pengingat tagihan dan invoice PDF pelanggan</p>
        <div class="pay-hint" style="margin-top:7px">
            Jatuh tempo global: <strong>{{ $globalDueDate !== '' ? 'Tanggal '.$globalDueDate.' setiap bulan' : 'Belum diatur' }}</strong>
            · <a href="{{ route('settings.index') }}" style="color:var(--blue)">Ubah di Pengaturan</a>
        </div>
    </div>
    <div class="pay-actions">
        <a class="pay-btn secondary" href="{{ route('pembayaran.index') }}">Pembayaran</a>
        <a class="pay-btn green" href="https://web.whatsapp.com/" target="_blank" rel="noopener">Buka WhatsApp Web</a>
    </div>
</div>

<nav class="kn-wa-nav" aria-label="Navigasi WhatsApp Gateway">
    <a href="#connectionPanel" data-no-loading>Koneksi</a>
    <a href="#knWaSettings" data-no-loading>Pengaturan pesan</a>
    <a href="#recipients" data-no-loading>Penerima notifikasi</a>
    <a href="#queue" data-no-loading>Antrean &amp; riwayat</a>
</nav>
<div class="pay-panel" id="connectionPanel">
    <div class="pay-panel-head">
        <div class="kn-wa-connection-header">
            <div class="kn-wa-connection-icon">@include('partials.kn-icon',['name'=>'message'])</div>
            <div><h2>Koneksi WhatsApp</h2><p class="pay-muted">Pengelolaan notifikasi pelanggan</p></div>
        </div>
        <span id="waConnectionBadge" class="pay-badge Pending" aria-live="polite">Memeriksa koneksi...</span>
    </div>
    <div class="pay-panel-body" style="display:flex;align-items:flex-start;gap:25px;flex-wrap:wrap">
        <div id="waQrContainer" hidden style="text-align:center;flex-shrink:0;border:1px solid var(--border);padding:12px;border-radius:12px">
            <img id="waQrImage" width="220" height="220" alt="QR untuk menghubungkan perangkat WhatsApp">
            <div class="pay-hint">WhatsApp → Perangkat tertaut → Tautkan perangkat</div>
        </div>
        <div style="flex:1;min-width:220px">
            <h3 id="waConnectionTitle" style="margin:0 0 8px;font-size:16px">Memeriksa gateway...</h3>
            <div id="waConnectionHint" class="pay-muted" aria-live="polite"></div>
            <div class="kn-wa-status-list">
                <div class="kn-wa-status-row"><span>Gateway WhatsApp</span><span id="waGatewayBadge" class="pay-badge Pending">Memeriksa</span></div>
                <div class="kn-wa-status-row"><span>Worker pengiriman</span><span id="waWorkerBadge" class="pay-badge Pending">Memeriksa</span></div>
                <div class="kn-wa-status-row"><span>Penjadwalan otomatis</span><span id="waSchedulerBadge" class="pay-badge Pending">Memeriksa</span></div>
                <div class="kn-wa-status-row"><span>Pengiriman otomatis</span><span id="waAutoSendBadge" class="pay-badge {{ $gateway->auto_send ? 'Approved' : 'Cancelled' }}">{{ $gateway->auto_send ? 'Aktif' : 'Nonaktif' }}</span></div>
            </div>
            <p class="pay-hint" id="waTestInfo"></p>
            <div id="waConnectionNotice" class="kn-wa-connection-note" role="status" aria-live="polite" hidden></div>
            <div class="kn-wa-connection-actions">
                <button type="button" id="waRefreshStatus" class="pay-btn secondary">@include('partials.kn-icon',['name'=>'wifi']) Periksa Koneksi</button>
                <button type="button" id="waDisconnectButton" class="pay-btn red" disabled>@include('partials.kn-icon',['name'=>'logout']) Putuskan Koneksi</button>
            </div>
            <div class="pay-actions" style="margin-top:10px">
                <a href="{{ request()->fullUrl() }}" class="pay-btn secondary" data-kn-reload>Perbarui Antrean</a>
            </div>
        </div>
    </div>
</div>
<dialog id="waDisconnectDialog" class="kn-wa-disconnect-dialog" aria-labelledby="waDisconnectTitle">
    <h3 id="waDisconnectTitle">Putuskan koneksi WhatsApp?</h3>
    <p class="pay-muted" style="line-height:1.6">Perangkat WhatsApp akan dilepas. Setelah berhasil, QR baru akan muncul. Pengiriman otomatis dinonaktifkan sampai Admin mengaktifkannya kembali. Antrean dan riwayat pesan tetap disimpan.</p>
    <form id="waDisconnectForm" method="POST" action="{{ route('whatsapp.disconnect', [], false) }}" data-kn-ux-skip data-no-loading>
        @csrf
        <input type="hidden" name="connection_id" id="waDisconnectId" value="">
        <label for="waDisconnectPassword" style="font-size:13px;font-weight:600">Password Admin</label>
        <input class="pay-input" id="waDisconnectPassword" name="password" type="password" autocomplete="current-password" required>
        <label class="wa-check"><input type="checkbox" name="confirm" value="1" required> Saya ingin melepas perangkat WhatsApp yang saat ini tertaut.</label>
        <p id="waDisconnectError" role="alert" style="font-size:12px;color:#be123c;line-height:1.5;margin:12px 0" hidden></p>
        <div class="kn-wa-connection-actions">
            <button type="button" id="waDisconnectCancel" class="pay-btn secondary">Batal</button>
            <button type="submit" id="waDisconnectSubmit" class="pay-btn red">Putuskan Koneksi</button>
        </div>
    </form>
</dialog>
<div class="pay-alert info">
    Auto-send menggunakan layanan gateway WhatsApp dan worker Laravel. Hanya pelanggan berizin yang diproses. Status terkirim berarti gateway menerima hasil pengiriman, bukan bukti pesan dibaca. Mode manual tetap tersedia saat diperlukan.
</div>

<div class="pay-alert info" id="dueDateNotice" hidden>
    Jatuh tempo berubah. Antrean sudah disinkronkan.
    Simpan isian yang belum selesai, lalu <button type="button" class="pay-btn secondary" id="dueDateReload">Muat Tampilan Baru</button>.
</div>

<div class="pay-stats">
    <div class="pay-stat"><span>Menunggu Dikirim</span><strong style="color:#b45309">{{ $counts['Queued'] ?? 0 }}</strong></div>
    <div class="pay-stat"><span>WA Dibuka</span><strong style="color:#2563eb">{{ $counts['Opened'] ?? 0 }}</strong></div>
    <div class="pay-stat"><span>Terkirim</span><strong style="color:#15803d">{{ $counts['Sent'] ?? 0 }}</strong></div>
    <div class="pay-stat"><span>Gagal / Perlu Cek</span><strong style="color:#be123c">{{ ($counts['Failed'] ?? 0) + ($counts['Uncertain'] ?? 0) }}</strong></div>
</div>

<div class="pay-panel" id="knWaSettings">
    <div class="pay-panel-head">
        <h2>Pengaturan Pesan WhatsApp</h2>
        <span class="pay-badge {{ $gateway->auto_queue ? 'Approved' : 'Cancelled' }}">{{ $gateway->auto_queue ? 'Antrean otomatis aktif' : 'Antrean otomatis nonaktif' }}</span>
    </div>
    <form method="POST" action="{{ route('whatsapp.settings') }}" class="pay-panel-body">
        @csrf
        <div class="wa-grid">
            <div>
                <label class="wa-check" style="margin-bottom:8px">
                    <input type="checkbox" name="auto_send" value="1" @checked(old('auto_send', $gateway->auto_send))>
                    <strong>Kirim pesan dan PDF otomatis melalui Node.js</strong>
                </label>
                <div class="pay-hint" style="margin-bottom:20px">Jika aktif, pesan yang berstatus Menunggu Dikirim akan diproses saat gateway dan worker berjalan. Periksa antrean serta izin penerima testing di bawah sebelum mengaktifkan.</div>
                <label class="wa-check">
                    <input type="checkbox" name="auto_queue" value="1" @checked(old('auto_queue', $gateway->auto_queue))>
                    Aktifkan pembuatan antrean terjadwal
                </label>
                <div class="pay-hint">Worker membuat antrean harian mulai pukul 08.00 WIB. Pengiriman mengikuti pengaturan auto-send.</div>

                <label class="wa-check" style="margin-top:18px">
                    <input type="checkbox" name="auto_invoice" value="1" @checked(old('auto_invoice', $gateway->auto_invoice))>
                    Siapkan invoice otomatis setelah pembayaran lunas
                </label>
                <div class="pay-hint">Berlaku untuk pembayaran langsung admin dan pembayaran kolektor yang disetujui admin, jika izin invoice aktif.</div>
                <div class="pay-field" style="margin-top:24px">
                    <label>Jadwal sebelum jatuh tempo</label>
                    <div class="wa-days">
                        @foreach([14,10,7,5,3,2,1,0] as $n)
                            <label class="wa-check">
                                <input type="checkbox" name="reminder_days[]" value="{{ $n }}"
                                    @checked(in_array($n, array_map('intval', (array)old('reminder_days', $gateway->reminder_days)), true))>
                                {{ $n === 0 ? 'Hari H' : 'H-'.$n }}
                            </label>
                        @endforeach
                    </div>
                    <div class="pay-hint">Periode mengikuti bulan tagihan saat ini. Jadwal sebelum awal bulan tidak dibuat.</div>
                </div>

                <div class="pay-field" style="margin-top:20px">
                    <label>Jeda pengiriman gateway</label>
                    <input class="pay-input" value="20 detik · maksimal 3 pembukaan per menit" readonly>
                    <div class="pay-hint">Batas laju lokal, bukan jaminan akun bebas pembatasan WhatsApp.</div>
                </div>
            </div>
            <div style="display:grid;gap:16px">
                <div class="pay-field">
                    <label for="messageTemplate">1. Reminder sebelum jatuh tempo (H-1 dan jadwal lainnya)</label>
                    <textarea class="pay-input wa-template" id="messageTemplate" name="message_template" maxlength="1200" required>{{ old('message_template', $gateway->message_template) }}</textarea>
                </div>
                <div class="pay-field">
                    <label for="dueTodayTemplate">2. Jatuh Tempo Hari H</label>
                    <textarea class="pay-input wa-template" id="dueTodayTemplate" name="due_today_template" maxlength="1200" required>{{ old('due_today_template', $gateway->due_today_template ?? \App\Services\WhatsAppReminderService::DEFAULT_DUE_TODAY_TEMPLATE) }}</textarea>
                    <div class="pay-hint">Variabel kedua template tagihan: {nama}, {perusahaan}, {periode}, {paket}, {nominal}, {jatuh_tempo}</div>
                </div>
                <div class="pay-field">
                    <label for="invoiceTemplate">3. Invoice Pembayaran — melalui Admin</label>
                    <textarea class="pay-input wa-template" id="invoiceTemplate" name="invoice_template" maxlength="1200" required>{{ old('invoice_template', \App\Services\WhatsAppInvoiceDetailsService::adminTemplate($gateway)) }}</textarea>
                    <div class="pay-hint">Variabel umum: {nama}, {perusahaan}, {invoice}, {periode}, {tanggal_bayar}, {jam_bayar}, {paket}, {metode}, {nominal}, {kanal_pembayaran}</div>
                </div>
                <div class="pay-field">
                    <label for="collectorInvoiceTemplate">4. Invoice Pembayaran — melalui Mitra Kolektor</label>
                    <textarea class="pay-input wa-template" id="collectorInvoiceTemplate" name="collector_invoice_template" maxlength="1200" required>{{ old('collector_invoice_template', $gateway->collector_invoice_template ?? \App\Services\WhatsAppReminderService::DEFAULT_COLLECTOR_INVOICE_TEMPLATE) }}</textarea>
                    <div class="pay-hint">Variabel tambahan untuk Kolektor: {nama_mitra}, {nama_kolektor}, {status_validasi}, {waktu_validasi}. Jam bayar mengikuti waktu transaksi dicatat Kolektor, bukan waktu ACC Admin.</div>
                    <div class="pay-hint">Kanal, jam, nama mitra dan Kolektor ditambahkan otomatis bila variabel yang relevan belum ada di template. Auto-send melampirkan PDF sesuai jalur pembayaran.</div>
                </div>
            </div>
        </div>
        <div class="pay-actions" style="margin-top:19px;justify-content:flex-end">
            <button type="submit" class="pay-btn primary">Simpan Pengaturan</button>
        </div>
    </form>
</div>

<div class="pay-panel" id="recipients">
    <div class="pay-panel-head">
        <h2>Pelanggan Penerima Notifikasi</h2>
        <span class="pay-muted">{{ $customers->total() }} pelanggan dengan nomor telepon</span>
    </div>
    <div class="pay-panel-body">
        <p class="pay-muted" style="margin-bottom:13px">Nomor diambil dari data pelanggan. Aktifkan hanya jika pelanggan telah menyetujui notifikasi. Izin invoice dikonfirmasi terpisah setelah izin reminder aktif. Ini bukan pendaftaran akun pelanggan.</p>
        @if($testMode)
            <div class="pay-alert info" style="margin-bottom:12px">
                Mode testing: aktifkan <strong>Izin Testing</strong> hanya pada pelanggan yang telah menyetujui uji pengiriman. Tambah atau cabut izin kapan saja tanpa mengubah nomor di terminal. Reminder dan invoice tetap mengikuti izin masing-masing. Antrean lama yang layak dapat terkirim ketika izin dan auto-send aktif.
            </div>
        @endif
        <form method="GET" action="{{ route('whatsapp.index') }}#recipients" class="pay-inline">
            <input type="hidden" name="search" value="{{ $search }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="hidden" name="type" value="{{ $type }}">
            <input type="hidden" name="reminder_page" value="{{ $reminders->currentPage() }}">
            <div class="pay-field search">
                <label for="customerSearch">Cari pelanggan</label>
                <input class="pay-input" id="customerSearch" type="search" name="customer_search" value="{{ $customerSearch }}" placeholder="Nama pelanggan atau nomor WA">
            </div>
            <button class="pay-btn secondary" type="submit">Cari</button>
        </form>
    </div>
    <div class="pay-table-wrap">
        <table class="pay-table" style="min-width:700px">
            <thead><tr><th>Nama Pelanggan</th><th>Nomor WhatsApp</th><th>Izin Notifikasi</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($customers as $customer)
                @include('whatsapp._recipient-row', [
                    'customer'=>$customer, 'recipientPhone'=>$normalized[$customer->id] ?? null,
                    'recipientRecord'=>$recipients->get($customer->id), 'testMode'=>$testMode,
                ])
            @empty
                <tr><td colspan="4" class="pay-empty">Tidak ada nomor pelanggan yang sesuai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($customers->hasPages())
        <div class="pay-pagination">
            <span class="pay-muted">{{ $customers->firstItem() }}–{{ $customers->lastItem() }} dari {{ $customers->total() }}</span>
            <div class="pay-actions">
                @if($customers->previousPageUrl())<a class="pay-btn secondary" href="{{ $customers->previousPageUrl() }}#recipients">Sebelumnya</a>@endif
                @if($customers->nextPageUrl())<a class="pay-btn secondary" href="{{ $customers->nextPageUrl() }}#recipients">Berikutnya</a>@endif
            </div>
        </div>
    @endif
</div>

<div class="pay-panel" id="queue">
    <div class="pay-panel-head">
        <h2>Antrean dan Riwayat Pesan</h2>
        <form method="POST" action="{{ route('whatsapp.prepare') }}">
            @csrf
            <button class="pay-btn primary" type="submit">Siapkan Antrean Hari Ini</button>
        </form>
    </div>
    <div class="pay-panel-body">
        <form method="GET" action="{{ route('whatsapp.index') }}#queue" class="pay-inline">
            <input type="hidden" name="customer_search" value="{{ $customerSearch }}">
            <input type="hidden" name="customer_page" value="{{ $customers->currentPage() }}">
            <div class="pay-field search">
                <label for="search">Cari pesan</label>
                <input type="search" id="search" class="pay-input" name="search" value="{{ $search }}" placeholder="Nama atau nomor WhatsApp">
            </div>
            <div class="pay-field">
                <label for="type">Jenis Pesan</label>
                <select id="type" class="pay-input" name="type">
                    @foreach($types as $key=>$label)
                        <option value="{{ $key }}" @selected($key === $type)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pay-field">
                <label for="status">Status</label>
                <select id="status" class="pay-input" name="status">
                    @foreach($labels as $key=>$label)
                        <option value="{{ $key }}" @selected($key === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="pay-btn secondary">Tampilkan</button>
        </form>
        <p class="pay-hint" id="waCooldown" aria-live="polite">
            @if($wait > 0) Tunggu {{ $wait }} detik sebelum membuka pesan berikutnya.
            @else Siap membuka pesan melalui WhatsApp Web. @endif
        </p>
    </div>
    <div class="pay-table-wrap">
        <table class="pay-table" style="min-width:980px">
            <thead><tr><th>Pelanggan</th><th>Tagihan</th><th>Jadwal</th><th>Status / Catatan</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($reminders as $reminder)
                @php
                    $queueRecipient = $queueRecipients->get($reminder->customer_id);
                    $queueTestingAllowed = $queueRecipient && $queueRecipient->enabled && $queueRecipient->testing_enabled
                        && $queueRecipient->phone === $reminder->phone;
                @endphp
                <tr>
                    <td>
                        <strong>{{ $reminder->customer_name }}</strong>
                        <div class="pay-hint">{{ $reminder->phone }}</div>
                        <span class="pay-badge" style="margin-top:6px;background:{{ $reminder->message_type === 'Invoice' ? '#dcfce7' : ($reminder->message_type === 'DueToday' ? '#fef3c7' : '#dbeafe') }};color:#334155">{{ $reminder->type_label }}</span>
                        <details class="wa-details">
                            <summary>Lihat isi pesan</summary>
                            @if($reminder->message_type==='Invoice' && $reminder->invoice_context)
                                <div class="pay-hint" style="margin-top:6px">Melalui {{ $reminder->invoice_context['channel'] }}@if($reminder->invoice_context['isCollector']) · {{ $reminder->invoice_context['partner'] }}@endif</div>
                            @endif
                            <p>{{ $reminder->message }}</p>
                        </details>
                    </td>
                    <td>
                        <strong>Rp {{ number_format($reminder->amount, 0, ',', '.') }}</strong>
                        <div class="pay-hint">{{ $reminder->message_type === 'Invoice' ? 'Tanggal bayar' : 'Jatuh tempo' }} {{ $reminder->due_on->format('d/m/Y') }}</div>
                    </td>
                    <td>{{ $reminder->scheduled_on->format('d/m/Y') }}<div class="pay-hint">{{ $reminder->source === 'Scheduled' ? 'Terjadwal' : ($reminder->source === 'Payment' ? 'Pembayaran disetujui' : 'Manual') }}</div></td>
                    <td>
                        <span class="pay-badge wa-badge {{ $reminder->status }}">{{ $reminder->status_label }}</span>
                        @if($testMode && $reminder->status === 'Queued')
                            <div class="pay-hint" data-kn-wa-queue-customer="{{ $reminder->customer_id }}" data-kn-wa-queue-phone="{{ $reminder->phone }}" @if($queueTestingAllowed) hidden @endif>Auto-send ditahan: belum ada izin testing.</div>
                        @endif
                        @if($reminder->note)<div class="pay-note">{{ $reminder->note }}</div>@endif
                        @if($reminder->opened_at)<div class="pay-hint">Dibuka {{ $reminder->opened_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</div>@endif
                        @if($reminder->confirmed_at)<div class="pay-hint">Dikonfirmasi {{ $reminder->confirmed_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</div>@endif
                    </td>
                    <td>
                        @if($reminder->message_type === 'Invoice' && $reminder->payment_id)
                            <a href="{{ route('whatsapp.invoice.pdf', $reminder->id) }}" class="pay-btn secondary" target="_blank" rel="noopener" style="margin-bottom:8px">Lihat PDF Invoice</a>
                            <div class="pay-hint" style="margin-bottom:8px">PDF dilampirkan saat gateway mengirim otomatis.</div>
                        @endif
                        @if(in_array($reminder->status, ['Queued','Failed']))
                            @if($reminder->status === 'Failed' && $reminder->dispatch_mode === 'Auto' && !$reminder->dispatch_key)
                                <form method="POST" action="{{ route('whatsapp.retry', $reminder->id) }}" style="margin-bottom:8px">
                                    @csrf
                                    <button type="submit" class="pay-btn primary">Antrekan Ulang</button>
                                </form>
                            @endif
                            <form class="wa-open-form" method="POST" action="{{ route('whatsapp.open', $reminder->id) }}" target="_blank">
                                @csrf
                                <button type="submit" class="pay-btn green wa-open-button" @disabled($wait > 0)>
                                    {{ $reminder->status === 'Failed' ? 'Coba Buka Lagi' : 'Buka di WhatsApp Web' }}
                                </button>
                            </form>
                            <details class="wa-details">
                                <summary>Batalkan pesan</summary>
                                <form class="wa-review" method="POST" action="{{ route('whatsapp.confirm', $reminder->id) }}">
                                    @csrf
                                    <textarea name="note" class="pay-input" maxlength="500" placeholder="Alasan pembatalan" required></textarea>
                                    <button type="submit" class="pay-btn red" name="decision" value="cancel">Batalkan</button>
                                </form>
                            </details>
                        @elseif($reminder->status === 'Sending')
                            <span class="pay-muted">Sedang dikirim gateway. Jangan buka WA secara manual.</span>
                        @elseif($reminder->status === 'Uncertain')
                            <p class="pay-hint">Periksa chat penerima pada perangkat WhatsApp sebelum mengambil tindakan. Tidak diulang otomatis.</p>
                            <form class="wa-review" method="POST" action="{{ route('whatsapp.confirm', $reminder->id) }}">
                                @csrf
                                <textarea class="pay-input" name="note" maxlength="500" placeholder="Catatan hasil pemeriksaan (wajib jika batal)"></textarea>
                                <div class="pay-actions">
                                    <button type="submit" class="pay-btn green" name="decision" value="sent" onclick="return confirm('Sudah memastikan dokumen/pesan benar-benar terkirim di chat?')">Konfirmasi Terkirim</button>
                                    <button type="submit" class="pay-btn secondary" name="decision" value="cancel" onclick="return confirm('Batalkan antrean ini setelah memeriksa chat?')">Batalkan</button>
                                </div>
                            </form>
                        @elseif($reminder->status === 'Opened')
                            <form class="wa-review" method="POST" action="{{ route('whatsapp.confirm', $reminder->id) }}">
                                @csrf
                                <textarea class="pay-input" name="note" maxlength="500" placeholder="Catatan (wajib jika gagal/batal)"></textarea>
                                <div class="pay-actions">
                                    <button type="submit" class="pay-btn green" name="decision" value="sent" onclick="return confirm('Apakah pesan sudah benar-benar dikirim di WhatsApp Web?')">Sudah Dikirim</button>
                                    <button type="submit" class="pay-btn red" name="decision" value="failed">Gagal</button>
                                    <button type="submit" class="pay-btn secondary" name="decision" value="cancel">Batal</button>
                                </div>
                            </form>
                        @else
                            <span class="pay-muted">Selesai</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="pay-empty">Belum ada pesan dalam antrean.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($reminders->hasPages())
        <div class="pay-pagination">
            <span class="pay-muted">{{ $reminders->firstItem() }}–{{ $reminders->lastItem() }} dari {{ $reminders->total() }}</span>
            <div class="pay-actions">
                @if($reminders->previousPageUrl())<a class="pay-btn secondary" href="{{ $reminders->previousPageUrl() }}#queue">Sebelumnya</a>@endif
                @if($reminders->nextPageUrl())<a class="pay-btn secondary" href="{{ $reminders->nextPageUrl() }}#queue">Berikutnya</a>@endif
            </div>
        </div>
    @endif
</div>
@endsection

@section('scripts')
<script src="{{ asset('khalifa/wa-ux.js') }}?v=20261224-1"></script>
<script src="{{ asset('khalifa/wa-connection-poll.js') }}?v=20261229-1"></script>
<script>
(function () {
    const endpoint = @json(route('whatsapp.connection', [], false));
    const initialDueDate = @json($globalDueDate);
    const dueDateNotice = document.getElementById('dueDateNotice');
    const badge = document.getElementById('waConnectionBadge');
    const title = document.getElementById('waConnectionTitle');
    const hint = document.getElementById('waConnectionHint');
    const container = document.getElementById('waQrContainer');
    const image = document.getElementById('waQrImage');
    const worker = document.getElementById('waWorkerBadge');
    const gateway = document.getElementById('waGatewayBadge');
    const scheduler = document.getElementById('waSchedulerBadge');
    const autoSend = document.getElementById('waAutoSendBadge');
    const test = document.getElementById('waTestInfo');
    const disconnectButton=document.getElementById('waDisconnectButton');
    const dialog=document.getElementById('waDisconnectDialog');
    const form=document.getElementById('waDisconnectForm');
    const submit=document.getElementById('waDisconnectSubmit');
    const cancel=document.getElementById('waDisconnectCancel');
    const error=document.getElementById('waDisconnectError');
    const notice=document.getElementById('waConnectionNotice');
    let checking=false, submitting=false, connectionId=null, revision=0, lastAutoSend=null;
    const descriptions = {
        Ready:['Terhubung','Sesi WhatsApp tersimpan. Tidak perlu scan ulang selama perangkat masih tertaut.'],
        ScanQR:['Scan QR','Scan QR melalui Perangkat tertaut pada WhatsApp bisnis atau nomor testing.'],
        Connecting:['Menghubungkan','Tunggu proses autentikasi WhatsApp.'],
        Starting:['Memulai','Gateway sedang memulai browser.'],
        Disconnected:['Terputus','Gateway mencoba menyambung kembali. Tunggu QR jika perangkat sudah tidak tertaut.'],
        Disconnecting:['Memutuskan koneksi','Perangkat sedang dilepas. Tunggu hingga QR baru muncul.'],
        LogoutSlow:['Proses logout masih berjalan','Jangan ulangi permintaan. Pengiriman ditahan hingga status dapat dipastikan.'],
        LogoutFailed:['Logout belum terkonfirmasi','Gateway memeriksa ulang koneksi. Jika perlu, lepas perangkat melalui WhatsApp di ponsel.'],
        AuthFailed:['Autentikasi gagal','Gateway mencoba ulang tanpa menghapus sesi atau riwayat.'],
        AuthTimeout:['WhatsApp belum siap','Batas waktu pemuatan terlampaui. Browser lama ditutup sebelum gateway mencoba kembali.'],
        ProfileBusy:['Profil browser masih terkunci','Hentikan gateway lain yang menggunakan profil ini. Hubungi pengelola jika tidak pulih.'],
        BrowserClosing:['Menutup browser sebelumnya','Gateway menunggu browser berhenti sebelum membuka sesi baru.'], 
        Offline:['Gateway tidak terjangkau','Layanan gateway tidak terjangkau. Hubungi pengelola server jika status tidak pulih.'],
        NotConfigured:['Belum dikonfigurasi','Periksa konfigurasi gateway pada server.'],
        Unauthorized:['Token tidak cocok','Token Laravel dan gateway Node harus sama. Hubungi pengelola server.']
    };
    function badgeSet(target,label,kind) {
        target.textContent=label;
        target.className='pay-badge '+kind;
    }
    function showNotice(message,failed=false) {
        notice.hidden=false;
        notice.className='kn-wa-connection-note'+(failed?' error':'');
        notice.textContent=message;
    }
    function autoSendOff() {
        const checkbox=document.querySelector('#knWaSettings input[name="auto_send"]');
        if(checkbox) checkbox.checked=false;
        badgeSet(autoSend,'Nonaktif','Cancelled');
        lastAutoSend=false;
    }
    async function refresh() {
        if (checking || submitting || document.hidden) return;
        checking=true;
        const currentRevision=revision;
        // Bound a read-only browser request; never time-limit or replay
        // actual logout/send/permission POSTs with this controller.
        const abort = new AbortController();
        const timer = setTimeout(()=>abort.abort(),5000);
        try {
            const response=await fetch(endpoint,{headers:{Accept:'application/json'},cache:'no-store',credentials:'same-origin',signal:abort.signal});
            if(!response.ok) throw new Error('status');
            const data=await response.json();
            if(currentRevision!==revision)return;
            if (typeof data.due_date === 'string') {
                dueDateNotice.hidden = data.due_date === String(initialDueDate);
            }
            const [label,detail]=descriptions[data.state] || descriptions.Offline;
            badgeSet(badge,label,data.state==='Ready'?'Approved':'Pending');
            title.textContent=data.state==='Ready' && data.sender ? 'Terhubung · '+data.sender : label;
            hint.textContent=detail;
            const show=data.state==='ScanQR' && typeof data.qr==='string' && data.qr.startsWith('data:image/png;base64,');
            container.hidden=!show;
            if(data.state==='ScanQR' && !show) hint.textContent='Gateway belum memberikan gambar QR yang valid. Tunggu sebentar.';
            if(show) { if(image.getAttribute('src')!==data.qr) image.src=data.qr; }
            else image.removeAttribute('src');
            badgeSet(gateway,data.gateway_online?'Aktif':'Tidak tersedia',data.gateway_online?'Approved':'Cancelled');
            badgeSet(worker,data.worker_online?'Aktif':'Belum aktif',data.worker_online?'Approved':'Pending');
            badgeSet(scheduler,!data.auto_queue?'Nonaktif':(data.worker_online?'Aktif':'Menunggu worker'),
                !data.auto_queue?'Cancelled':(data.worker_online?'Approved':'Pending'));
            if(lastAutoSend===true && data.auto_send===false)autoSendOff();
            lastAutoSend=!!data.auto_send;
            const sendReady=data.state==='Ready' && data.worker_online;
            badgeSet(autoSend,!data.auto_send?'Nonaktif':(sendReady?'Aktif':'Menunggu layanan'),
                !data.auto_send?'Cancelled':(sendReady?'Approved':'Pending'));
            connectionId=typeof data.connection_id==='string'?data.connection_id:null;
            disconnectButton.disabled=!(data.can_disconnect && connectionId && data.state==='Ready');
            disconnectButton.title=!data.disconnect_supported?'Perbarui gateway Node':(data.busy?'Gateway sedang memproses pesan.':'');
            test.textContent=data.test_mode
                ? (data.state==='Ready' && data.test_policy!=='dashboard-v1'
                    ? 'Gateway masih versi lama. Restart Node.js setelah memasang patch.'
                    : 'Mode testing: pengiriman otomatis hanya untuk pelanggan yang diberi Izin Testing di dashboard.')
                : 'Mode produksi: pastikan persetujuan pelanggan dan nomor bisnis.';
            if(!data.disconnect_supported && data.state==='Ready') test.textContent+=' · Fitur putus koneksi memerlukan pembaruan Node.';
            return data.state;
        } catch {
            if(currentRevision!==revision)return;
            badgeSet(badge,'Status tidak tersedia','Pending');
            hint.textContent='Periksa sesi login dan koneksi aplikasi. Coba Periksa Koneksi.';
            [gateway,worker,scheduler,autoSend].forEach(item=>badgeSet(item,'Tidak diketahui','Pending'));
            connectionId=null; disconnectButton.disabled=true;
            container.hidden=true; image.removeAttribute('src');
            return 'Offline';
        } finally { clearTimeout(timer); checking=false; }
    }
    const poll=window.KhalifaWaPoll.create({run:refresh,visible:()=>!document.hidden});
    disconnectButton.addEventListener('click',()=>{
        if(!connectionId || submitting || disconnectButton.disabled)return;
        form.reset();
        document.getElementById('waDisconnectId').value=connectionId;
        error.hidden=true;
        dialog.showModal();
        document.getElementById('waDisconnectPassword').focus();
    });
    cancel.addEventListener('click',()=>{if(!submitting)dialog.close();});
    dialog.addEventListener('cancel',event=>{if(submitting)event.preventDefault();});
    dialog.addEventListener('close',()=>form.reset());
    form.addEventListener('submit',async event=>{
        event.preventDefault();
        if(submitting)return;
        submitting=true; revision++; poll.pause();
        submit.disabled=true; cancel.disabled=true; disconnectButton.disabled=true; error.hidden=true;
        const data=new FormData(form);
        document.getElementById('waDisconnectPassword').value='';
        try {
            const response=await fetch(form.action,{
                method:'POST',body:data,credentials:'same-origin',headers:{Accept:'application/json'},
                cache:'no-store'
            });
            const result=await response.json();
            if(result.auto_send===false)autoSendOff();
            if(!response.ok || !result.ok)throw new Error(result.message || 'Permintaan belum berhasil.');
            connectionId=null;
            dialog.close(); showNotice(result.message);
        } catch(e) {
            error.textContent=e.message || 'Koneksi tidak dapat dipastikan. Periksa status sebelum mencoba kembali.';
            error.hidden=false;
        } finally {
            submitting=false; submit.disabled=false; cancel.disabled=false;
            poll.resume();
        }
    });
    document.getElementById('waRefreshStatus')?.addEventListener('click',poll.refresh);
    document.addEventListener('visibilitychange',poll.visibilityChanged);
    window.addEventListener('focus',poll.refresh);
    // Prevent cached pages from retaining a timer after navigating away.
    window.addEventListener('pagehide',poll.pause);
    window.addEventListener('pageshow',event=>{if(event.persisted)poll.resume();});
    void poll.refresh();
})();
(function () {
    let wait = @json($wait);
    let opening = false;
    const label = document.getElementById('waCooldown');
    const buttons = document.querySelectorAll('.wa-open-button');
    function update() {
        buttons.forEach(b => { b.disabled = wait > 0; });
        label.textContent = wait > 0
            ? 'Tunggu ' + wait + ' detik sebelum membuka pesan berikutnya.'
            : 'Siap membuka pesan melalui WhatsApp Web.';
    }
    update();
    const timer = setInterval(() => {
        if (wait > 0) { wait--; update(); }
        else clearInterval(timer);
    }, 1000);
    document.querySelectorAll('.wa-open-form').forEach(form => {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (wait > 0 || opening) return;
            const tab = window.open('about:blank', '_blank');
            if (!tab) {
                alert('Izinkan pop-up agar WhatsApp Web bisa dibuka.');
                return;
            }
            tab.opener = null;
            opening = true;
            buttons.forEach(b => { b.disabled = true; });
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {'Accept':'application/json'},
                    body: new FormData(form),
                    credentials: 'same-origin'
                });
                const data = await response.json();
                if (!response.ok || !data.url) {
                    tab.close();
                    alert(data.message || 'Pesan tidak dapat dibuka. Muat ulang halaman.');
                    window.KhalifaUX ? window.KhalifaUX.reload() : window.location.reload();
                    return;
                }
                tab.location.href = data.url;
                window.KhalifaUX ? window.KhalifaUX.reload() : window.location.reload();
            } catch (error) {
                tab.close();
                alert('Gagal membuka WhatsApp Web. Periksa jaringan dan muat ulang halaman.');
                window.KhalifaUX ? window.KhalifaUX.reload() : window.location.reload();
            }
        });
    });
})();
// Cek perubahan global ketika tab WA terbuka bersamaan dengan Pengaturan.
(function () {
    // The connection poll now returns the current due date; only the
    // unsaved-form protection belongs in this handler.
    let dirty = false;
    ['input','change'].forEach(type => document.addEventListener(type, event => {
        if (event.target.closest('#knWaSettings form, .wa-review, form[method="GET"]')) dirty = true;
    }));
    document.querySelector('[data-kn-reload]')?.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (!dirty || confirm('Muat ulang halaman? Perubahan isian yang belum disimpan dapat hilang.')) {
            window.KhalifaUX ? window.KhalifaUX.reload() : window.location.reload();
        }
    });
    document.getElementById('dueDateReload').addEventListener('click', () => {
        if (!dirty || confirm('Muat ulang halaman? Perubahan isian yang belum disimpan dapat hilang.')) {
            window.KhalifaUX ? window.KhalifaUX.reload() : window.location.reload();
        }
    });
})();
</script>
@endsection
