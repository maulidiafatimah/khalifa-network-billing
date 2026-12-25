@extends('pembayaran.validation-layout')
@section('title', 'Pembayaran')

@section('module-heading')
    @php $moduleMonths = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember']; @endphp
    <h1>Input Pembayaran</h1>
    <p class="pay-muted">Periode {{ $moduleMonths[$now->month] }} {{ $now->year }}</p>
    <a class="pay-module-history" href="{{ route('pembayaran.history') }}">Lihat Riwayat Pembayaran</a><span class="pay-muted" style="margin:0 8px">·</span>
    <a class="pay-module-history" href="{{ route('whatsapp.index') }}">WhatsApp Gateway</a>
@endsection

@section('content')
    @php
        $isCollector = auth()->user()->role === 'kolektor';
        $months = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    @endphp

    @if($isCollector)
        <div class="pay-heading">
            <div>
                <h1>Input Pembayaran</h1>
                <p class="pay-muted">Periode {{ $months[$now->month] }} {{ $now->year }}</p>
            </div>
            <div class="pay-actions">
                <a class="pay-btn secondary" href="{{ route('kolektor.riwayat') }}">Riwayat pengajuan</a>
            </div>
        </div>
    @endif

    @if($isCollector)
        <div class="pay-panel">
            <div class="pay-panel-body pay-grid">
                <div>
                    <div class="pay-muted">Nama Kolektor</div>
                    <strong>{{ auth()->user()->name }}</strong>
                </div>
                <div>
                    <div class="pay-muted">Warung Mitra</div>
                    <strong>{{ auth()->user()->collector->warung_name }}</strong>
                </div>
            </div>
        </div>
    @endif

    <div class="pay-panel">
        <div class="pay-panel-head">
            <h2>Pembayaran Pelanggan</h2>
            <span class="pay-customer-count">{{ $eligibleCount }} pelanggan belum bayar</span>
        </div>

        @if($eligibleCount === 0)
            <div class="pay-empty">
                Tidak ada pelanggan yang bisa dibayarkan pada periode ini.
                <div class="pay-hint">Pelanggan yang sudah lunas atau sedang diverifikasi tidak ditampilkan.</div>
            </div>
        @else
            <form class="pay-panel-body" method="POST" action="{{ $isCollector ? route('kolektor.pembayaran.store') : route('pembayaran.store') }}">
                @csrf

                @if(request('customer_id') && !$selected_customer)
                    <div class="pay-alert info">Pelanggan dari tautan tidak tersedia untuk pembayaran bulan ini.</div>
                @endif

                <div class="pay-grid">
                    <div class="pay-field full">
                        <label for="customerSearch">Cari pelanggan</label>
                        <input class="pay-input" type="search" id="customerSearch" placeholder="Cari nama pelanggan, ID, atau paket..." autocomplete="off">
                        <div class="pay-hint" id="searchCount">Menampilkan {{ $pelanggans->count() }} dari {{ $eligibleCount }} pelanggan. Cari nama untuk melihat pelanggan lainnya.</div>
                    </div>
                    <div class="pay-field full">
                        <label for="customerSelect">Pilih pelanggan</label>
                        <select class="pay-input" name="customer_id" id="customerSelect" required>
                            <option value="">Pilih pelanggan</option>
                            @foreach($pelanggans as $customer)
                                <option value="{{ $customer->id }}"
                                    data-amount="{{ $customer->paket->price ?? 0 }}"
                                    data-package="{{ $customer->paket->package_name ?? 'Belum ada paket' }}"
                                    @selected((string) old('customer_id', $selected_customer->id ?? '') === (string) $customer->id)>
                                    {{ $customer->customer_name }} · {{ $customer->paket->package_name ?? 'Belum ada paket' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pay-field">
                        <label>Tagihan paket</label>
                        <div class="pay-price" id="expectedAmount">Rp 0</div>
                        <div class="pay-hint" id="packageName">Pilih pelanggan terlebih dahulu.</div>
                    </div>

                    <div class="pay-field">
                        <label for="amountPaid">Nominal diterima (Rp)</label>
                        <input class="pay-input" type="number" id="amountPaid" name="amount_paid" value="{{ old('amount_paid') }}" min="1" step="0.01" required>
                        <div class="pay-hint" id="amountHint">Masukkan jumlah pembayaran yang diterima.</div>
                    </div>

                    <div class="pay-field">
                        <label for="paymentDate">Tanggal pembayaran</label>
                        <input class="pay-input" id="paymentDate" type="date" name="payment_date"
                            value="{{ $isCollector ? $now->toDateString() : old('payment_date', $now->toDateString()) }}"
                            min="{{ $now->copy()->startOfMonth()->toDateString() }}" max="{{ $now->toDateString() }}" required
                            @if($isCollector) readonly @endif>
                    </div>

                    <div class="pay-field">
                        <label for="paymentMethod">Metode pembayaran</label>
                        @if($isCollector)
                            <input type="hidden" name="payment_method" value="cash">
                            <input class="pay-input" id="paymentMethod" value="Tunai" readonly>
                        @else
                            <select class="pay-input" name="payment_method" id="paymentMethod" required>
                                <option value="cash" @selected(old('payment_method') === 'cash')>Tunai</option>
                                <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer Bank</option>
                            </select>
                        @endif
                    </div>
                </div>

                <div class="pay-alert info" style="margin:23px 0 15px">
                    @if($isCollector)
                        Pengajuan akan menunggu validasi admin. Pelanggan tidak bisa dibayarkan ulang selama proses ini.
                    @else
                        Pembayaran langsung tercatat lunas. Pengajuan kolektor yang masih menunggu tidak dapat dibayar ulang dari halaman ini.
                    @endif
                </div>

                <button class="pay-btn primary" id="paySubmit" type="submit">
                    {{ $isCollector ? 'Ajukan Pembayaran' : 'Simpan Pembayaran' }}
                </button>
            </form>
        @endif
    </div>
@endsection

@section('scripts')
<script>
    const customerSelect = document.getElementById('customerSelect');
    if (customerSelect) {
        const search = document.getElementById('customerSearch');
        const lookupUrl = @json($isCollector ? route('kolektor.pembayaran') : route('pembayaran.index'));
        const searchCount = document.getElementById('searchCount');
        let pending = null, debounce = null, requestId = 0;
        const amount = document.getElementById('amountPaid');
        const expected = document.getElementById('expectedAmount');
        const packageName = document.getElementById('packageName');
        const amountHint = document.getElementById('amountHint');
        const formatter = new Intl.NumberFormat('id-ID', {style:'currency', currency:'IDR', maximumFractionDigits:2});

        // Search the eligible database set; keep the current selection until a successful response.
        search.addEventListener('input', function () {
            clearTimeout(debounce);
            if (pending) pending.abort();
            const serial = ++requestId;
            searchCount.textContent = 'Mencari pelanggan...';
            debounce = setTimeout(async () => {
                const controller = new AbortController();
                pending = controller;
                try {
                    const url = new URL(lookupUrl, location.href);
                    url.searchParams.set('lookup', 'customers');
                    url.searchParams.set('search', search.value.trim());
                    const response = await fetch(url, {
                        headers:{'Accept':'application/json'}, cache:'no-store',
                        credentials:'same-origin', signal:controller.signal
                    });
                    if (!response.ok) throw new Error('Pencarian gagal');
                    const data = await response.json();
                    if (serial !== requestId) return;
                    if (!Array.isArray(data.customers)) throw new Error('Data tidak valid');
                    const current = customerSelect.value;
                    const currentOption = customerSelect.selectedOptions[0];
                    const options = data.customers.map(customer => {
                        const option = new Option(customer.name + ' · ' + customer.package, String(customer.id));
                        option.dataset.amount = String(customer.amount);
                        option.dataset.package = customer.package;
                        return option;
                    });
                    // Preserve a previously chosen customer while user searches another name.
                    // The server still rechecks eligibility and price at submission under a lock.
                    if (current && !options.some(option => option.value === current) && currentOption) {
                        options.unshift(currentOption);
                    }
                    customerSelect.replaceChildren(new Option('Pilih pelanggan', ''), ...options);
                    customerSelect.value = current;
                    searchCount.textContent = data.customers.length + ' hasil' +
                        (data.more ? ' (persempit pencarian untuk hasil lainnya)' : '') +
                        (current && !data.customers.some(c => String(c.id) === current) ? ' · Pilihan sebelumnya tetap tersedia' : '');
                    syncCustomer(customerSelect.value !== current);
                } catch (error) {
                    if (serial !== requestId || controller.signal.aborted) return;
                    searchCount.textContent = 'Pencarian gagal. Coba lagi. Pilihan sebelumnya tidak diubah.';
                }
            }, 280);
        });

        function syncCustomer(resetAmount) {
            const opt = customerSelect.selectedOptions[0];
            const total = Number(opt?.dataset.amount || 0);
            expected.textContent = formatter.format(total);
            packageName.textContent = opt?.dataset.package || 'Pilih pelanggan terlebih dahulu.';
            if (resetAmount) amount.value = total > 0 ? total : '';
            document.getElementById('paySubmit').disabled = !customerSelect.value || total <= 0;
            if (total <= 0) amountHint.textContent = 'Pilih pelanggan dengan paket aktif.';
            else if (Number(amount.value) !== total) amountHint.textContent = 'Nominal berbeda dengan tagihan paket.';
            else amountHint.textContent = 'Nominal sesuai tagihan paket.';
        }
        customerSelect.addEventListener('change', () => syncCustomer(true));
        amount.addEventListener('input', () => syncCustomer(false));
        syncCustomer(!amount.value);
    }
</script>
@endsection
