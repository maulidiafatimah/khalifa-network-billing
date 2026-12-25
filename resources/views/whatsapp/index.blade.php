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
        <h2>Koneksi WhatsApp</h2>
        <span id="waConnectionBadge" class="pay-badge Pending">Memeriksa koneksi...</span>
    </div>
    <div class="pay-panel-body" style="display:flex;align-items:flex-start;gap:25px;flex-wrap:wrap">
        <div id="waQrContainer" hidden style="text-align:center;flex-shrink:0;border:1px solid var(--border);padding:12px;border-radius:12px">
            <img id="waQrImage" width="220" height="220" alt="QR untuk menghubungkan perangkat WhatsApp">
            <div class="pay-hint">WhatsApp → Perangkat tertaut → Tautkan perangkat</div>
        </div>
        <div style="flex:1;min-width:220px">
            <h3 id="waConnectionTitle" style="margin:0 0 10px;font-size:16px">Memeriksa gateway...</h3>
            <div id="waConnectionHint" class="pay-muted" aria-live="polite"></div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin:14px 0">
                <span class="pay-badge Pending" id="waWorkerBadge">Worker belum diketahui</span>
                <span class="pay-badge {{ $gateway->auto_send ? 'Approved' : 'Pending' }}">{{ $gateway->auto_send ? 'Auto-send aktif' : 'Auto-send nonaktif' }}</span>
            </div>
            <p class="pay-hint" id="waTestInfo"></p>
            <div class="pay-actions">
                <a href="{{ request()->fullUrl() }}" class="pay-btn secondary" data-kn-reload>Perbarui Antrean</a>
            </div>
        </div>
    </div>
</div>
<div class="pay-alert info">
    Auto-send menggunakan gateway Node.js lokal dan worker Laravel. Hanya pelanggan berizin yang diproses. Status terkirim berarti gateway menerima hasil pengiriman, bukan bukti pesan dibaca. Mode manual tetap tersedia saat diperlukan.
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
<script>
(function () {
    const endpoint = @json(route('whatsapp.connection'));
    const badge = document.getElementById('waConnectionBadge');
    const title = document.getElementById('waConnectionTitle');
    const hint = document.getElementById('waConnectionHint');
    const container = document.getElementById('waQrContainer');
    const image = document.getElementById('waQrImage');
    const worker = document.getElementById('waWorkerBadge');
    const test = document.getElementById('waTestInfo');
    let checking = false;
    const descriptions = {
        Ready:['Terhubung','Nomor WhatsApp siap mengirim pesan. Pastikan worker Laravel juga berjalan.'],
        ScanQR:['Scan QR','Scan QR menggunakan nomor WhatsApp khusus testing.'],
        Connecting:['Menghubungkan','Tunggu proses autentikasi WhatsApp.'],
        Starting:['Memulai','Gateway sedang memulai browser.'],
        Disconnected:['Terputus','Jalankan ulang Node.js bila koneksi tidak pulih.'],
        AuthFailed:['Autentikasi gagal','Periksa perangkat tertaut dan restart gateway.'],
        Offline:['Node.js belum aktif','Jalankan npm start di folder wa-node.'],
        NotConfigured:['Belum dikonfigurasi','Jalankan SETUP-WA.ps1, lalu php artisan config:clear.']
    };
    async function refresh() {
        if (checking || document.hidden) return;
        checking=true;
        try {
            const response=await fetch(endpoint,{headers:{Accept:'application/json'},cache:'no-store',credentials:'same-origin'});
            if(!response.ok) throw new Error('status');
            const data=await response.json();
            const [label,detail]=descriptions[data.state] || descriptions.Offline;
            badge.textContent=label;
            badge.className='pay-badge '+(data.state==='Ready'?'Approved':'Pending');
            title.textContent=data.state==='Ready' && data.sender ? 'Terhubung · '+data.sender : label;
            hint.textContent=detail;
            const show=data.state==='ScanQR' && typeof data.qr==='string' && data.qr.startsWith('data:image/png;base64,');
            container.hidden=!show;
            if(show) { if(image.getAttribute('src')!==data.qr) image.src=data.qr; }
            else image.removeAttribute('src');
            worker.textContent=data.worker_online?'Worker aktif':'Worker belum aktif · php artisan wa:dispatch --watch';
            worker.className='pay-badge '+(data.worker_online?'Approved':'Pending');
            test.textContent=data.test_mode
                ? (data.state==='Ready' && data.test_policy!=='dashboard-v1'
                    ? 'Gateway masih versi lama. Restart Node.js setelah memasang patch.'
                    : 'Mode testing: pengiriman otomatis hanya untuk pelanggan yang diberi Izin Testing di dashboard.')
                : 'Mode produksi: pastikan persetujuan pelanggan dan nomor bisnis.';
        } catch {
            badge.textContent='Status tidak tersedia'; container.hidden=true; image.removeAttribute('src');
        } finally { checking=false; }
    }
    refresh();
    setInterval(refresh,4000);
    window.addEventListener('focus',refresh);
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
    const initial = @json($globalDueDate);
    const endpoint = @json(route('whatsapp.due-date'));
    let dirty = false, checking = false;
    const notice = document.getElementById('dueDateNotice');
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
    async function checkDate() {
        if (checking || document.hidden) return;
        checking = true;
        try {
            const result = await fetch(endpoint, {headers:{'Accept':'application/json'},cache:'no-store',credentials:'same-origin'});
            if (!result.ok) return;
            const data = await result.json();
            if (String(data.due_date) !== String(initial)) {
                notice.hidden = false;
            }
        } catch (e) { /* Jaringan sementara gagal: coba pada pemeriksaan berikutnya. */ }
        finally { checking = false; }
    }
    window.addEventListener('focus', checkDate);
    document.addEventListener('visibilitychange', checkDate);
    setInterval(checkDate, 5000);
})();
</script>
@endsection
