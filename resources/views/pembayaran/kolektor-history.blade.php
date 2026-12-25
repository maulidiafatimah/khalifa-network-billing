@extends('pembayaran.validation-layout')
@section('title', 'Riwayat Kolektor')

@section('content')
    @php
        $months = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        $currentYear = now('Asia/Jakarta')->year;
        $labels = ['Pending'=>'Menunggu Validasi','Approved'=>'Disetujui','Correction'=>'Perlu Koreksi','Cancelled'=>'Dibatalkan'];
    @endphp

    <div class="pay-heading">
        <div>
            <h1>Riwayat Pembayaran</h1>
            <p class="pay-muted">{{ auth()->user()->collector->warung_name }} · {{ $months[(int)$bulan] }} {{ $tahun }}</p>
        </div>
        <a class="pay-btn primary" href="{{ route('kolektor.pembayaran') }}">+ Input Pembayaran</a>
    </div>

    <div class="pay-stats">
        @foreach($labels as $key => $label)
            <div class="pay-stat">
                <span>{{ $label }}</span>
                <strong>{{ $counts[$key] ?? 0 }}</strong>
            </div>
        @endforeach
        <div class="pay-stat">
            <span>Total disetujui</span>
            <strong style="font-size:18px">Rp {{ number_format($total_pendapatan, 0, ',', '.') }}</strong>
        </div>
    </div>

    <div class="pay-panel">
        <div class="pay-panel-body">
            <form method="GET" action="{{ route('kolektor.riwayat') }}" class="pay-inline">
                <div class="pay-field">
                    <label for="bulan">Bulan</label>
                    <select class="pay-input" name="bulan" id="bulan">
                        @foreach($months as $n => $label)
                            <option value="{{ $n }}" @selected((int)$bulan === $n)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="pay-field">
                    <label for="tahun">Tahun</label>
                    <input class="pay-input" type="number" name="tahun" id="tahun" min="2000" max="2100" value="{{ $tahun }}" required>
                </div>
                <button class="pay-btn primary" type="submit">Tampilkan</button>
            </form>
        </div>
    </div>

    <div class="pay-panel">
        <div class="pay-panel-head"><h2>Riwayat Pengajuan Saya</h2></div>
        <div class="pay-table-wrap">
            <table class="pay-table">
                <thead>
                    <tr><th>Pelanggan</th><th>Tanggal & Jam (WIB)</th><th>Nominal</th><th>Status</th><th>Catatan Admin / Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse($submissions as $submission)
                        <tr>
                            <td>
                                <strong>{{ $submission->pelanggan->customer_name ?? 'Pelanggan' }}</strong>
                                <div class="pay-hint">VAL-{{ $submission->payment_date->format('ym') }}-{{ str_pad($submission->id, 5, '0', STR_PAD_LEFT) }}</div>
                            </td>
                            <td>{{ $submission->payment_date->format('d/m/Y') }}<div class="pay-hint">{{ $submission->payment_time }}</div></td>
                            <td>Rp {{ number_format($submission->amount_paid, 0, ',', '.') }}</td>
                            <td>
                                <span class="pay-badge {{ $submission->status }}">{{ $submission->status_label }}</span>
                                @if($submission->validated_at)
                                    <div class="pay-hint">Ditinjau {{ $submission->validated_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</div>
                                @endif
                            </td>
                            <td>
                                @if($submission->validation_note)
                                    <div class="pay-note">{{ $submission->validation_note }}</div>
                                @endif
                                @if($submission->status === 'Correction')
                                    <details style="margin-top:9px">
                                        <summary class="pay-btn amber">Perbaiki Pengajuan</summary>
                                        <form method="POST" class="pay-review" style="margin-top:11px" action="{{ route('kolektor.pembayaran.koreksi', $submission->id) }}">
                                            @csrf
                                            <label class="pay-hint" for="amount{{ $submission->id }}">Nominal diterima</label>
                                            <input class="pay-input" type="number" id="amount{{ $submission->id }}" name="amount_paid" value="{{ $submission->amount_paid }}" min="1" step="0.01" required>
                                            <div class="pay-hint">Tagihan: Rp {{ number_format($submission->expected_amount, 0, ',', '.') }}</div>
                                            <label class="pay-hint" for="response{{ $submission->id }}">Catatan koreksi</label>
                                            <textarea class="pay-input" id="response{{ $submission->id }}" name="collector_note" maxlength="500" required placeholder="Jelaskan perbaikan"></textarea>
                                            <button class="pay-btn primary" type="submit">Kirim Ulang</button>
                                        </form>
                                    </details>
                                @elseif($submission->status === 'Approved' && $submission->payment_id)
                                    <a class="pay-btn secondary" style="margin-top:8px" href="{{ route('kolektor.pembayaran.struk', $submission->payment_id) }}" target="_blank" rel="noopener">Lihat Struk</a>
                                @elseif($submission->status === 'Pending')
                                    <div class="pay-hint">Menunggu pemeriksaan admin.</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="pay-empty">Belum ada pengajuan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($submissions->hasPages())
            <div class="pay-pagination">
                <span class="pay-muted">{{ $submissions->firstItem() }}–{{ $submissions->lastItem() }} dari {{ $submissions->total() }}</span>
                <div class="pay-actions">
                    @if($submissions->previousPageUrl()) <a class="pay-btn secondary" href="{{ $submissions->previousPageUrl() }}">Sebelumnya</a> @endif
                    @if($submissions->nextPageUrl()) <a class="pay-btn secondary" href="{{ $submissions->nextPageUrl() }}">Berikutnya</a> @endif
                </div>
            </div>
        @endif
    </div>

    <div class="pay-panel">
        <div class="pay-panel-head">
            <h2>Pelanggan Belum Bayar</h2>
            <span class="pay-muted">{{ $belum_bayar->total() }} pelanggan</span>
        </div>
        <div class="pay-table-wrap">
            <table class="pay-table" style="min-width:490px">
                <thead><tr><th>Nama Pelanggan</th><th>Paket</th><th>Tagihan</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse($belum_bayar as $customer)
                    <tr>
                        <td><strong>{{ $customer->customer_name }}</strong></td>
                        <td>{{ $customer->paket->package_name ?? '-' }}</td>
                        <td>Rp {{ number_format($customer->paket->price ?? 0, 0, ',', '.') }}</td>
                        <td>
                            @if((int)$bulan === (int)now('Asia/Jakarta')->month && (int)$tahun === $currentYear)
                                <a class="pay-btn secondary" href="{{ route('kolektor.pembayaran', ['customer_id'=>$customer->id]) }}">Bayar</a>
                            @else
                                <span class="pay-muted">Periode lampau</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="pay-empty">Tidak ada pelanggan yang belum bayar.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.performance-pagination', ['paginator'=>$belum_bayar, 'unit'=>'pelanggan'])
    </div>
@endsection
