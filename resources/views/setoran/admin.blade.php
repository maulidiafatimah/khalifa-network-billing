@extends('pembayaran.validation-layout')
@section('title', 'Validasi Setoran Kolektor')

@section('module-heading')
    <h1>Setoran Kolektor</h1>
    <p class="pay-muted">Konfirmasi uang tunai yang telah diterima dari kolektor.</p>
@endsection

@section('content')
@php
    $statuses = ['all'=>'Semua setoran','Pending'=>'Menunggu Validasi','Approved'=>'Setoran Diterima','Rejected'=>'Setoran Ditolak'];
    $rupiah = fn($v) => 'Rp '.number_format((float) $v, (float) $v == floor((float) $v) ? 0 : 2, ',', '.');
@endphp
<style>
    .deposit-badge.Rejected{color:#be123c;background:#ffe4e6}
</style>

<div class="pay-stats">
    <div class="pay-stat">
        <span>Menunggu validasi (semua periode)</span>
        <strong style="color:#b45309">{{ $pendingCount }}</strong>
    </div>
    <div class="pay-stat">
        <span>Menunggu penerimaan (semua periode)</span>
        <strong style="font-size:21px;color:#b45309">{{ $rupiah($pendingTotal) }}</strong>
    </div>
    <div class="pay-stat">
        <span>Total setoran diterima</span>
        <strong style="font-size:21px;color:#15803d">{{ $rupiah($receivedTotal) }}</strong>
        <div class="pay-hint">Seluruh periode</div>
    </div>
</div>

<div class="pay-panel">
    <form class="pay-panel-body pay-inline" method="GET" action="{{ route('setoran.index') }}">
        <div class="pay-field search">
            <label for="search">Pencarian</label>
            <input class="pay-input" type="search" id="search" name="search" value="{{ $search }}" placeholder="Nama kolektor, warung, atau pelanggan">
        </div>
        <div class="pay-field">
            <label for="status">Status</label>
            <select class="pay-input" id="status" name="status">
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="pay-field">
            <label for="periode">Bulan setoran (opsional)</label>
            <input class="pay-input" type="month" id="periode" name="periode" value="{{ $periode }}">
        </div>
        <button class="pay-btn primary" type="submit">Tampilkan</button>
    </form>
</div>

<div class="pay-panel">
    <div class="pay-panel-head">
        <h2>Daftar Setoran</h2>
        <span class="pay-muted">{{ $deposits->total() }} setoran</span>
    </div>
    <div class="pay-table-wrap">
        <table class="pay-table" style="min-width:970px">
            <thead>
                <tr><th>ID Setoran</th><th>Kolektor</th><th>Tanggal & Jam (WIB)</th><th>Jumlah Setoran</th><th>Status / Catatan</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse($deposits as $deposit)
                    <tr>
                        <td>
                            <strong>{{ $deposit->code }}</strong>
                            @include('setoran._detail')
                        </td>
                        <td>
                            <strong>{{ $deposit->collector_name }}</strong>
                            <div class="pay-hint">{{ $deposit->warung_name }}</div>
                        </td>
                        <td>{{ $deposit->deposit_date->format('d/m/Y') }}<div class="pay-hint">{{ $deposit->deposit_time }}</div></td>
                        <td><strong>{{ $rupiah($deposit->amount) }}</strong></td>
                        <td>
                            <span class="pay-badge deposit-badge {{ $deposit->status }}">{{ $deposit->status_label }}</span>
                            @if($deposit->collector_note)<div class="pay-note">Kolektor: {{ $deposit->collector_note }}</div>@endif
                            @if($deposit->validation_note)<div class="pay-note">Admin: {{ $deposit->validation_note }}</div>@endif
                            @if($deposit->validated_at)
                                <div class="pay-hint">{{ $deposit->validator->name ?? 'Admin' }} · {{ $deposit->validated_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
                            @endif
                        </td>
                        <td>
                            @if($deposit->status === 'Pending')
                                <form class="pay-review" method="POST" action="{{ route('setoran.validasi', $deposit->id) }}">
                                    @csrf
                                    <label class="pay-hint" for="note{{ $deposit->id }}">Catatan (wajib jika ditolak)</label>
                                    <textarea class="pay-input" name="validation_note" id="note{{ $deposit->id }}" maxlength="500" placeholder="Alasan atau catatan penerimaan"></textarea>
                                    <div class="pay-actions">
                                        <button class="pay-btn green" type="submit" name="decision" value="approve"
                                            onclick="return confirm('Pastikan uang {{ $rupiah($deposit->amount) }} sudah diterima. Konfirmasi setoran?')">Terima</button>
                                        <button class="pay-btn red" type="submit" name="decision" value="reject"
                                            onclick="return confirm('Tolak setoran? Transaksi akan tersedia kembali untuk pengajuan.')">Tolak</button>
                                    </div>
                                </form>
                            @else
                                <span class="pay-muted">Selesai</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="pay-empty">Tidak ada setoran dengan filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('setoran._pagination')
</div>
@endsection
