@extends('pembayaran.validation-layout')
@section('title', 'Validasi Pembayaran Kolektor')

@section('module-heading')
    <h1>Validasi Pembayaran Kolektor</h1>
    <p class="pay-muted">Periksa pengajuan sebelum dicatat sebagai pembayaran resmi.</p>
@endsection

@section('content')
    @php
        $labels = ['Pending'=>'Menunggu Validasi','Approved'=>'Disetujui','Correction'=>'Perlu Koreksi','Cancelled'=>'Dibatalkan'];
    @endphp

    <div class="pay-stats">
        @foreach($labels as $key => $label)
            <a class="pay-stat" style="text-decoration:none" href="{{ route('pembayaran.validasi', ['status'=>$key]) }}">
                <span>{{ $label }}</span>
                <strong>{{ $counts[$key] ?? 0 }}</strong>
            </a>
        @endforeach
    </div>

    <div class="pay-panel">
        <div class="pay-panel-body">
            <form method="GET" action="{{ route('pembayaran.validasi') }}" class="pay-inline">
                <div class="pay-field search">
                    <label for="search">Pencarian</label>
                    <input class="pay-input" id="search" name="search" value="{{ $search }}" placeholder="Nama pelanggan, kolektor, atau warung">
                </div>
                <div class="pay-field">
                    <label for="status">Status</label>
                    <select class="pay-input" id="status" name="status">
                        <option value="all" @selected($status === 'all')>Semua pengajuan</option>
                        @foreach($labels as $key => $label)
                            <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="pay-btn primary" type="submit">Tampilkan</button>
            </form>
        </div>
    </div>

    <div class="pay-panel">
        <div class="pay-panel-head">
            <h2>Daftar Pengajuan</h2>
            <span class="pay-muted">{{ $submissions->total() }} pengajuan</span>
        </div>

        <div class="pay-table-wrap">
            <table class="pay-table" style="min-width:970px">
                <thead>
                    <tr>
                        <th>Pengajuan / Pelanggan</th>
                        <th>Kolektor</th>
                        <th>Waktu bayar (WIB)</th>
                        <th>Nominal</th>
                        <th>Status / Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($submissions as $submission)
                        @php $mismatch = (float)$submission->amount_paid !== (float)$submission->expected_amount; @endphp
                        <tr>
                            <td>
                                <strong>{{ $submission->pelanggan->customer_name ?? 'Pelanggan' }}</strong>
                                <div class="pay-hint">{{ $submission->pelanggan->paket->package_name ?? '-' }}</div>
                                <div class="pay-hint">VAL-{{ $submission->payment_date->format('ym') }}-{{ str_pad($submission->id, 5, '0', STR_PAD_LEFT) }}</div>
                            </td>
                            <td>
                                <strong>{{ $submission->collector_name }}</strong>
                                <div class="pay-hint">{{ $submission->warung_name }}</div>
                            </td>
                            <td>{{ $submission->payment_date->format('d/m/Y') }}<div class="pay-hint">{{ $submission->payment_time }}</div></td>
                            <td>
                                <strong>Rp {{ number_format($submission->amount_paid, 0, ',', '.') }}</strong>
                                <div class="pay-hint">Tagihan: Rp {{ number_format($submission->expected_amount, 0, ',', '.') }}</div>
                                @if($mismatch)
                                    <div style="color:#b45309;font-size:11px;margin-top:5px">Nominal belum sesuai</div>
                                @endif
                            </td>
                            <td>
                                <span class="pay-badge {{ $submission->status }}">{{ $submission->status_label }}</span>
                                @if($submission->validation_note)
                                    <div class="pay-note">Admin: {{ $submission->validation_note }}</div>
                                @endif
                                @if($submission->collector_note)
                                    <div class="pay-note">Kolektor: {{ $submission->collector_note }}</div>
                                @endif
                                @if($submission->validated_at)
                                    <div class="pay-hint">Diproses {{ $submission->validator->name ?? 'Admin' }} pada {{ $submission->validated_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
                                @endif
                            </td>
                            <td>
                                @if(in_array($submission->status, ['Pending','Correction']))
                                    <form class="pay-review" method="POST" action="{{ route('pembayaran.validasi.update', $submission->id) }}">
                                        @csrf
                                        <label class="pay-hint" for="note{{ $submission->id }}">Catatan admin (wajib untuk koreksi/batal)</label>
                                        <textarea id="note{{ $submission->id }}" name="validation_note" class="pay-input" maxlength="500" placeholder="Alasan atau instruksi koreksi"></textarea>
                                        <div class="pay-actions">
                                            <button class="pay-btn green" name="decision" value="approve" type="submit" @disabled($mismatch)
                                                onclick="return confirm('Setujui pengajuan dan catat pembayaran resmi?')">Setujui</button>
                                            <button class="pay-btn amber" name="decision" value="correction" type="submit">Koreksi</button>
                                            <button class="pay-btn red" name="decision" value="cancel" type="submit"
                                                onclick="return confirm('Batalkan pengajuan? Pelanggan dapat dibayarkan kembali.')">Batal</button>
                                        </div>
                                    </form>
                                @elseif($submission->status === 'Approved' && $submission->payment_id)
                                    <a class="pay-btn secondary" href="{{ route('invoice.print', $submission->payment_id) }}" target="_blank" rel="noopener">Lihat Invoice</a>
                                @else
                                    <span class="pay-muted">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="pay-empty">Tidak ada pengajuan dengan filter ini.</td></tr>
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
@endsection
