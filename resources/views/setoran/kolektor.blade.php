@extends('pembayaran.validation-layout')
@section('title', 'Setoran Kolektor')

@section('content')
@php
    $months = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    $oldIds = array_map('strval', (array) old('submission_ids', []));
    $rupiah = fn($v) => 'Rp '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2, ',', '.');
@endphp

<style>
    .deposit-badge.Rejected{color:#be123c;background:#ffe4e6}
    .deposit-list{max-height:335px;overflow:auto;border:1px solid var(--border);border-radius:10px;margin-top:13px}
    .deposit-list .pay-table{min-width:530px}
    .deposit-list th{position:sticky;top:0;z-index:1}
    .deposit-list input[type=checkbox]{width:17px;height:17px;accent-color:var(--blue);cursor:pointer}
    .deposit-summary{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;margin-top:18px;padding:18px;background:#f8fafc;border:1px solid var(--border);border-radius:12px}
    .deposit-money{font-size:23px;font-weight:800;color:#1d4ed8;margin:5px 0}
</style>

<div class="pay-heading">
    <div>
        <h1>Setoran Kolektor</h1>
        <p class="pay-muted">{{ auth()->user()->name }} · {{ $collector->warung_name }}</p>
    </div>
</div>

<div class="pay-stats">
    <div class="pay-stat">
        <span>Belum diajukan</span>
        <strong style="font-size:21px;color:#1d4ed8">{{ $rupiah($availableTotal) }}</strong>
        <div class="pay-hint">{{ $available->count() }} pembayaran tersedia</div>
    </div>
    <div class="pay-stat">
        <span>Menunggu validasi setoran</span>
        <strong style="font-size:21px;color:#b45309">{{ $rupiah($pendingTotal) }}</strong>
        <div class="pay-hint">Seluruh periode</div>
    </div>
    <div class="pay-stat">
        <span>Total setoran diterima</span>
        <strong style="font-size:21px;color:#15803d">{{ $rupiah($receivedTotal) }}</strong>
        <div class="pay-hint">Seluruh periode</div>
    </div>
</div>

<div class="pay-panel">
    <div class="pay-panel-head">
        <h2>Ajukan Setoran</h2>
        <span class="pay-muted">{{ $available->count() }} transaksi tersedia</span>
    </div>
    @if($available->isEmpty())
        <div class="pay-empty">
            Tidak ada pembayaran yang siap disetorkan.
            <div class="pay-hint">Pembayaran harus sudah disetujui admin dan belum masuk pengajuan setoran lain.</div>
        </div>
    @else
        <form class="pay-panel-body" method="POST" id="depositForm" action="{{ route('kolektor.setoran.store') }}">
            @csrf
            <div class="pay-field">
                <label for="depositSearch">Cari pembayaran</label>
                <input class="pay-input" type="search" id="depositSearch" placeholder="Nama pelanggan, paket, atau tanggal bayar..." autocomplete="off">
            </div>
            <div class="deposit-list">
                <table class="pay-table">
                    <thead>
                        <tr>
                            <th style="width:48px"><input type="checkbox" id="selectAll" aria-label="Pilih semua hasil pencarian"></th>
                            <th>Pelanggan</th>
                            <th>Tanggal Bayar</th>
                            <th style="text-align:right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody id="depositItems">
                        @foreach($available as $submission)
                            @php
                                $customerName = $submission->pelanggan->customer_name ?? 'Pelanggan';
                                $packageName = $submission->pelanggan->paket->package_name ?? '-';
                            @endphp
                            <tr data-deposit-row>
                                <td>
                                    <input type="checkbox"
                                           name="submission_ids[]"
                                           value="{{ $submission->id }}"
                                           data-amount="{{ $submission->amount_paid }}"
                                           aria-label="Pilih {{ $customerName }}"
                                           @checked(in_array((string)$submission->id, $oldIds, true))>
                                </td>
                                <td>
                                    <strong>{{ $customerName }}</strong>
                                    <div class="pay-hint">{{ $packageName }}</div>
                                </td>
                                <td>{{ $submission->payment_date->format('d/m/Y') }}</td>
                                <td style="text-align:right;font-weight:700">{{ $rupiah($submission->amount_paid) }}</td>
                            </tr>
                        @endforeach
                        <tr id="depositNoResult" hidden>
                            <td colspan="4" class="pay-empty">Pembayaran tidak ditemukan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="pay-hint" id="depositListCount">{{ $available->count() }} transaksi tersedia</div>

            <div class="pay-field" style="margin-top:20px">
                <label for="collectorNote">Catatan (opsional)</label>
                <textarea class="pay-input" id="collectorNote" name="collector_note" rows="2" maxlength="500" placeholder="Catatan penyerahan uang">{{ old('collector_note') }}</textarea>
            </div>

            <div class="deposit-summary">
                <div>
                    <div class="pay-muted">Total uang yang disetorkan</div>
                    <div class="deposit-money" id="depositTotal" aria-live="polite">Rp 0</div>
                    <div class="pay-muted" id="depositCount">0 pembayaran dipilih</div>
                </div>
                <button class="pay-btn primary" type="submit" id="depositSubmit" disabled>Ajukan Setoran</button>
            </div>
            <div class="pay-hint">Tanggal dan jam WIB dicatat otomatis saat pengajuan. Ajukan setelah menyerahkan uang kepada admin.</div>
        </form>
    @endif
</div>

<div class="pay-panel">
    <div class="pay-panel-head"><h2>Riwayat Setoran</h2></div>
    <div class="pay-panel-body">
        <form class="pay-inline" method="GET" action="{{ route('kolektor.setoran') }}">
            <div class="pay-field">
                <label for="bulan">Bulan setoran</label>
                <select class="pay-input" id="bulan" name="bulan">
                    @foreach($months as $n => $label)
                        <option value="{{ $n }}" @selected($bulan === $n)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pay-field">
                <label for="tahun">Tahun</label>
                <input class="pay-input" type="number" id="tahun" name="tahun" value="{{ $tahun }}" min="2000" max="2100" required>
            </div>
            <button class="pay-btn secondary" type="submit">Tampilkan</button>
        </form>
    </div>
    <div class="pay-table-wrap">
        <table class="pay-table">
            <thead><tr><th>ID Setoran</th><th>Tanggal & Jam (WIB)</th><th>Jumlah Setoran</th><th>Status</th><th>Catatan</th></tr></thead>
            <tbody>
                @forelse($deposits as $deposit)
                    <tr>
                        <td><strong>{{ $deposit->code }}</strong>@include('setoran._detail')</td>
                        <td>{{ $deposit->deposit_date->format('d/m/Y') }}<div class="pay-hint">{{ $deposit->deposit_time }}</div></td>
                        <td><strong>{{ $rupiah($deposit->amount) }}</strong></td>
                        <td>
                            <span class="pay-badge deposit-badge {{ $deposit->status }}">{{ $deposit->status_label }}</span>
                            @if($deposit->validated_at)
                                <div class="pay-hint">{{ $deposit->validated_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
                            @endif
                        </td>
                        <td>
                            @if($deposit->collector_note)<div class="pay-note">Anda: {{ $deposit->collector_note }}</div>@endif
                            @if($deposit->validation_note)<div class="pay-note">Admin: {{ $deposit->validation_note }}</div>@endif
                            @if($deposit->status === 'Rejected')<div class="pay-hint">Transaksi tersedia untuk diajukan kembali.</div>@endif
                            @if(!$deposit->collector_note && !$deposit->validation_note)<span class="pay-muted">—</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="pay-empty">Belum ada setoran pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('setoran._pagination')
</div>
@endsection

@section('scripts')
<script>
(function () {
    const form = document.getElementById('depositForm');
    if (!form) return;
    const rows = Array.from(document.querySelectorAll('[data-deposit-row]'));
    const all = document.getElementById('selectAll');
    const search = document.getElementById('depositSearch');
    const submit = document.getElementById('depositSubmit');

    function checkbox(row) { return row.querySelector('input[type="checkbox"]'); }
    function cents(amount) {
        const [whole, frac = ''] = String(amount).split('.');
        return BigInt(whole) * 100n + BigInt((frac + '00').slice(0, 2));
    }
    function rupiah(amount) {
        const fraction = amount % 100n;
        return 'Rp ' + (amount / 100n).toLocaleString('id-ID') +
            (fraction ? ',' + fraction.toString().padStart(2, '0') : '');
    }
    function update() {
        const selected = rows.filter(row => checkbox(row).checked);
        const total = selected.reduce((sum, row) => sum + cents(checkbox(row).dataset.amount), 0n);
        const visible = rows.filter(row => !row.hidden);
        const visibleSelected = visible.filter(row => checkbox(row).checked).length;
        all.checked = visible.length > 0 && visibleSelected === visible.length;
        all.indeterminate = visibleSelected > 0 && visibleSelected < visible.length;
        document.getElementById('depositTotal').textContent = rupiah(total);
        document.getElementById('depositCount').textContent = selected.length + ' pembayaran dipilih';
        document.getElementById('depositListCount').textContent = visible.length + ' dari ' + rows.length + ' transaksi ditampilkan';
        document.getElementById('depositNoResult').hidden = visible.length !== 0;
        submit.disabled = !selected.length || selected.length > 500;
        if (selected.length > 500) document.getElementById('depositCount').textContent += ' — maksimal 500 per setoran';
    }
    search.addEventListener('input', function () {
        const keyword = search.value.toLowerCase().trim();
        rows.forEach(row => { row.hidden = !row.textContent.toLowerCase().includes(keyword); });
        update();
    });
    all.addEventListener('change', function () {
        rows.filter(row => !row.hidden).forEach(row => { checkbox(row).checked = all.checked; });
        update();
    });
    rows.forEach(row => checkbox(row).addEventListener('change', update));
    form.addEventListener('submit', function (event) {
        if (!confirm('Pastikan jumlah uang telah diserahkan kepada admin. Ajukan setoran ini?')) {
            event.preventDefault();
            return;
        }
        submit.disabled = true;
    });
    update();
})();
</script>
@endsection
