@extends('pembayaran.validation-layout')
@section('title', 'Riwayat Pembayaran')

@section('content')
    @php
        $months = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        $isAdmin = auth()->user()->role === 'admin';
        $now = now('Asia/Jakarta');
    @endphp
    <div class="pay-heading">
        <div>
            <h1>Riwayat Pembayaran</h1>
            <p class="pay-muted">{{ $months[(int)$bulan] }} {{ $tahun }}</p>
        </div>
        @if($isAdmin)
            <div class="pay-actions">
                <a class="pay-btn secondary" href="{{ route('pembayaran.index') }}">Input Pembayaran</a>
                <a class="pay-btn primary" href="{{ route('pembayaran.validasi') }}">Validasi Kolektor</a>
            </div>
        @endif
    </div>
    <div class="pay-stats">
        <div class="pay-stat"><span>Total Pembayaran Resmi</span><strong style="font-size:20px">Rp {{ number_format($total_pendapatan, 0, ',', '.') }}</strong></div>
        <div class="pay-stat"><span>Transaksi Lunas</span><strong>{{ $paidTotal }}</strong></div>
        <div class="pay-stat"><span>Dalam Proses Validasi</span><strong style="color:#b45309">{{ $pendingTotal }}</strong></div>
        <div class="pay-stat"><span>Pelanggan Belum Bayar</span><strong>{{ $unpaidTotal }}</strong></div>
    </div>
    <div class="pay-panel">
        <div class="pay-panel-body">
            <form method="GET" action="{{ route('pembayaran.history') }}" class="pay-inline">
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
                    <input class="pay-input" name="tahun" id="tahun" type="number" value="{{ $tahun }}" min="2000" max="2100" required>
                </div>
                <div class="pay-field search">
                    <label for="historySearch">Cari pelanggan, paket, atau kolektor</label>
                    <input type="search" name="search" id="historySearch" class="pay-input" value="{{ $search }}" maxlength="120" placeholder="Cari pada seluruh periode ini...">
                </div>
                <button class="pay-btn primary" type="submit">Tampilkan</button>
                <a class="pay-btn secondary" href="{{ route('pembayaran.history', ['bulan'=>$bulan, 'tahun'=>$tahun]) }}">Reset</a>
            </form>
        </div>
    </div>
    <div class="pay-panel">
        <div class="pay-panel-head">
            <h2>Lunas</h2>
            <span class="pay-muted">{{ $sudah_bayar->total() }} transaksi</span>
        </div>
        <div class="pay-table-wrap">
            <table class="pay-table">
                <thead><tr><th>Pelanggan</th><th>Paket</th><th>Tanggal</th><th>Metode</th><th>Nominal</th><th>Aksi</th></tr></thead>
                <tbody data-history-list>
                @forelse($sudah_bayar as $pay)
                    <tr data-searchable>
                        <td><strong>{{ $pay->pelanggan->customer_name ?? '-' }}</strong></td>
                        <td>{{ $pay->pelanggan->paket->package_name ?? '-' }}</td>
                        <td>{{ \Carbon\Carbon::parse($pay->payment_date)->format('d/m/Y') }}</td>
                        <td>{{ $pay->payment_method }}</td>
                        <td>Rp {{ number_format($pay->amount_paid, 0, ',', '.') }}</td>
                        <td>
                            <div class="pay-actions">
                                <a class="pay-btn secondary" href="{{ route('invoice.print', $pay->id) }}" target="_blank" rel="noopener">Lihat Invoice</a>
                                @if($isAdmin && !in_array($pay->id, $protectedPaymentIds))
                                    <form method="POST" action="{{ route('pembayaran.destroy', $pay->id) }}" onsubmit="return confirm('Hapus transaksi ini? Pelanggan bisa dibayar ulang.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="pay-btn red" type="submit">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="pay-empty">Belum ada transaksi lunas.</td></tr>
                @endforelse

                </tbody>
            </table>
        </div>
        @include('partials.performance-pagination', ['paginator'=>$sudah_bayar, 'unit'=>'transaksi'])
    </div>
    <div class="pay-panel">
        <div class="pay-panel-head">
            <h2>Dalam Proses Validasi</h2>
            @if($isAdmin)
                <a class="pay-btn secondary" href="{{ route('pembayaran.validasi', ['status'=>'all']) }}">Buka Validasi</a>
            @endif
        </div>
        <div class="pay-table-wrap">
            <table class="pay-table">
                <thead><tr><th>Pelanggan</th><th>Kolektor</th><th>Waktu (WIB)</th><th>Nominal</th><th>Status</th></tr></thead>
                <tbody data-history-list>
                @forelse($pending as $submission)
                    <tr data-searchable>
                        <td><strong>{{ $submission->pelanggan->customer_name ?? '-' }}</strong><div class="pay-hint">{{ $submission->pelanggan->paket->package_name ?? '-' }}</div></td>
                        <td>{{ $submission->collector_name }}<div class="pay-hint">{{ $submission->warung_name }}</div></td>
                        <td>{{ $submission->payment_date->format('d/m/Y') }}<div class="pay-hint">{{ $submission->payment_time }}</div></td>
                        <td>Rp {{ number_format($submission->amount_paid, 0, ',', '.') }}</td>
                        <td><span class="pay-badge {{ $submission->status }}">{{ $submission->status_label }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="pay-empty">Tidak ada pengajuan yang masih diproses.</td></tr>
                @endforelse

                </tbody>
            </table>
        </div>
        @include('partials.performance-pagination', ['paginator'=>$pending, 'unit'=>'pengajuan'])
    </div>
    <div class="pay-panel">
        <div class="pay-panel-head">
            <h2>Belum Bayar</h2>
            <span class="pay-muted">{{ $belum_bayar->total() }} pelanggan</span>
        </div>
        <div class="pay-table-wrap">
            <table class="pay-table">
                <thead><tr><th>Pelanggan</th><th>Paket</th><th>Tagihan</th><th>Aksi</th></tr></thead>
                <tbody data-history-list>
                @forelse($belum_bayar as $customer)
                    <tr data-searchable>
                        <td><strong>{{ $customer->customer_name }}</strong></td>
                        <td>{{ $customer->paket->package_name ?? '-' }}</td>
                        <td>Rp {{ number_format($customer->paket->price ?? 0, 0, ',', '.') }}</td>
                        <td>
                            @if($isAdmin && (int)$bulan === $now->month && (int)$tahun === $now->year)
                                <a class="pay-btn primary" href="{{ route('pembayaran.index', ['customer_id'=>$customer->id]) }}">Bayar</a>
                            @else
                                <span class="pay-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="pay-empty">Tidak ada pelanggan belum bayar.</td></tr>
                @endforelse

                </tbody>
            </table>
        </div>
        @include('partials.performance-pagination', ['paginator'=>$belum_bayar, 'unit'=>'pelanggan'])
    </div>
@endsection

