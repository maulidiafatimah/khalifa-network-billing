@extends('partials.kn-shell')

@section('title', 'Paket Internet')

@push('head')
<style>
    .pkg-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        margin-bottom: 24px;
        flex-wrap: wrap;
    }

    .pkg-heading h1 {
        margin: 0 0 6px;
        font-size: 27px;
        font-weight: 800;
        letter-spacing: -.6px;
    }

    .pkg-heading p {
        margin: 0;
        font-size: 13px;
        color: var(--kn-muted);
    }

    .pkg-stats {
        margin-bottom: 24px;
    }

    .pkg-stat {
        min-height: 140px;
    }

    .pkg-stat small {
        color: var(--kn-muted);
        font-size: 12px;
    }

    .pkg-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 17px 20px;
        gap: 12px;
        flex-wrap: wrap;
    }

    .pkg-search {
        position: relative;
        width: 340px;
        max-width: 100%;
    }

    .pkg-search svg {
        position: absolute;
        top: 50%;
        left: 13px;
        transform: translateY(-50%);
        color: var(--kn-muted);
        pointer-events: none;
    }

    .pkg-search input {
        width: 100%;
        padding: 11px 13px 11px 40px;
        background: #fff;
        border: 1px solid var(--kn-line);
        border-radius: 9px;
        outline: none;
    }

    .pkg-table {
        min-width: 780px;
    }

    .pkg-table td {
        height: 66px;
    }

    .pkg-code {
        display: inline-flex;
        align-items: center;
        padding: 6px 9px;
        border-radius: 7px;
        border: 1px solid #dce6fa;
        background: #edf3ff;
        color: var(--kn-blue);
        font-size: 12px;
        font-weight: 750;
        letter-spacing: .4px;
        white-space: nowrap;
    }

    .pkg-name {
        font-size: 13px;
        font-weight: 750;
        color: var(--kn-text);
        overflow-wrap: anywhere;
    }

    .pkg-price {
        font-weight: 750;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .pkg-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .pkg-delete {
        background: #fff1f3;
        color: #b42336;
        border-color: #f6d2d7 !important;
    }

    .pkg-delete:hover {
        background: #ffe4e8;
    }

    .pkg-actions button:disabled {
        background: #f3f5f8;
        color: #94a3b8;
        border-color: #e6eaf0 !important;
        cursor: not-allowed;
    }

    .pkg-highlight td {
        background: #edf4ff;
    }

    .pkg-highlight-label {
        display: inline-block;
        margin-top: 5px;
        color: var(--kn-blue);
        font-size: 10px;
        font-weight: 750;
    }

    .pkg-pagination {
        display: flex;
        align-items: center;
        gap: 7px;
        flex-wrap: wrap;
    }

    .pkg-pagination .kn-btn {
        min-width: 35px;
        padding: 8px 12px;
    }

    .pkg-pagination button:disabled {
        opacity: .45;
        cursor: not-allowed;
    }

    .pkg-alert {
        padding: 14px 17px;
        margin-bottom: 18px;
        border: 1px solid #bbf7d0;
        border-radius: 10px;
        background: #f0fdf4;
        color: #166534;
        font-size: 13px;
    }

    .pkg-alert.error {
        border-color: #fecaca;
        background: #fef2f2;
        color: #991b1b;
    }

    .pkg-alert ul {
        margin: 5px 0;
        padding-left: 20px;
    }

    .pkg-dialog {
        width: min(460px, calc(100% - 28px));
        max-height: calc(100dvh - 32px);
        padding: 0;
        border: 1px solid var(--kn-line);
        border-radius: 17px;
        background: #fff;
        color: var(--kn-text);
        box-shadow: 0 20px 60px #10254d38;
        overflow-y: auto;
    }

    .pkg-dialog::backdrop {
        background: #15224185;
        backdrop-filter: blur(3px);
    }

    .pkg-dialog-header {
        padding: 22px 24px 18px;
        border-bottom: 1px solid var(--kn-line);
    }

    .pkg-dialog-header h2 {
        margin: 0;
        font-size: 18px;
        font-weight: 750;
    }

    .pkg-dialog-header p {
        margin: 6px 0 0;
        color: var(--kn-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .pkg-dialog-body {
        display: grid;
        gap: 17px;
        padding: 23px 24px;
    }

    .pkg-field label {
        display: block;
        margin-bottom: 8px;
        font-size: 12px;
        font-weight: 700;
    }

    .pkg-field input {
        width: 100%;
        padding: 11px 12px;
        border: 1px solid var(--kn-line);
        border-radius: 9px;
        background: #fff;
        outline: none;
    }

    .pkg-field input:focus {
        border-color: var(--kn-blue);
    }

    .pkg-hint {
        margin-top: 6px;
        color: var(--kn-muted);
        font-size: 11px;
    }

    .pkg-dialog-footer {
        display: flex;
        justify-content: flex-end;
        gap: 9px;
        padding: 17px 24px;
        border-top: 1px solid var(--kn-line);
    }

    .pkg-danger {
        background: #be123c;
        color: #fff;
        border-color: #be123c !important;
    }

    @media(max-width: 700px) {
        .pkg-stats {
            grid-template-columns: 1fr !important;
            gap: 12px;
        }

        .pkg-stat {
            min-height: auto;
        }

        .pkg-search {
            width: 100%;
        }

        .pkg-heading .kn-btn {
            width: 100%;
        }

        .pkg-dialog-header,
        .pkg-dialog-body,
        .pkg-dialog-footer {
            padding: 18px;
        }
    }
</style>
@endpush

@section('content')

@php
    $packageCode = static fn ($id) =>
        'PKT-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);

    $usage = \Illuminate\Support\Facades\DB::table('customers')
        ->whereIn('package_id', $pakets->pluck('id')->all())
        ->selectRaw('package_id, COUNT(*) as total')
        ->groupBy('package_id')
        ->pluck('total', 'package_id');

    $popular = $pakets->sortByDesc(
        fn ($package) => (int) $usage->get($package->id, 0)
    )->first();

    $popularCount = $popular
        ? (int) $usage->get($popular->id, 0)
        : 0;

    $rupiah = static fn ($value) =>
        'Rp ' . number_format(
            (float) $value,
            (float) $value == floor((float) $value) ? 0 : 2,
            ',',
            '.'
        );
@endphp

<div class="pkg-heading">

    <div>
        <h1>Paket Internet</h1>

        <p>
            Kelola paket layanan, kecepatan, dan tarif berlangganan pelanggan.
        </p>
    </div>

    <button
        type="button"
        class="kn-btn primary"
        id="pkgAdd"
    >
        Tambah Paket
    </button>

</div>

{{-- NOTIFIKASI --}}

@if(session('success'))
    <div data-kn-flash="success" class="pkg-alert" role="status">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div data-kn-flash="error" class="pkg-alert error" role="alert">
        {{ session('error') }}
    </div>
@endif

@if($errors->any())
    <div data-kn-validation class="pkg-alert error" role="alert">
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- STATISTIK --}}

<section class="kn-grid three pkg-stats">

    <div class="kn-card kn-kpi pkg-stat">

        <div class="kn-kpi-top">
            Total Paket

            <span class="kn-kpi-icon">
                @include('partials.kn-icon', ['name' => 'wifi'])
            </span>
        </div>

        <div class="kn-kpi-value">
            {{ number_format($pakets->count(), 0, ',', '.') }}
        </div>

        <small>Paket internet terdaftar</small>

    </div>

    <div class="kn-card kn-kpi pkg-stat">

        <div class="kn-kpi-top">
            Paket Terpopuler

            <span class="kn-kpi-icon green">
                @include('partials.kn-icon', ['name' => 'users'])
            </span>
        </div>

        <div class="kn-kpi-value">
            {{ $popularCount > 0 ? $popular->package_name : 'Belum ada' }}
        </div>

        <small>
            {{ $popularCount }} pelanggan menggunakan paket ini
        </small>

    </div>

    <div class="kn-card kn-kpi pkg-stat">

        <div class="kn-kpi-top">
            Rata-rata Harga

            <span class="kn-kpi-icon">
                @include('partials.kn-icon', ['name' => 'wallet'])
            </span>
        </div>

        <div class="kn-kpi-value">
            Rp {{ number_format($pakets->avg('price') ?? 0, 0, ',', '.') }}
        </div>

        <small>Tarif paket per bulan</small>

    </div>

</section>

{{-- DAFTAR PAKET --}}

<section class="kn-card">

    <div class="kn-card-title">

        <h2>Daftar Paket Internet</h2>

        <span class="kn-status">
            {{ $pakets->count() }} Paket
        </span>

    </div>

    <div class="pkg-toolbar">

        <div class="pkg-search">

            @include('partials.kn-icon', ['name' => 'search'])

            <input
                type="search"
                id="pkgSearch"
                placeholder="Cari ID atau nama paket..."
                aria-label="Cari paket internet"
                autocomplete="off"
            >

        </div>

    </div>

    <div class="table-responsive">

        <table class="kn-table pkg-table">

            <thead>
                <tr>
                    <th>ID Paket</th>
                    <th>Nama Paket</th>
                    <th>Kecepatan</th>
                    <th>Harga per Bulan</th>
                    <th>Pelanggan</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                @foreach($pakets as $p)

                    @php
                        $count = (int) $usage->get($p->id, 0);

                        $highlight =
                            (int) session('highlight_paket_id', 0)
                            === (int) $p->id;
                    @endphp

                    <tr
                        class="pkg-row {{ $highlight ? 'pkg-highlight' : '' }}"
                        data-id="{{ $p->id }}"
                        data-code="{{ $packageCode($p->id) }}"
                        data-name="{{ $p->package_name }}"
                        data-speed="{{ $p->speed }}"
                        data-price="{{ $p->price }}"
                        data-count="{{ $count }}"
                        data-update-url="{{ route('paket.update', $p->id) }}"
                        data-delete-url="{{ route('paket.destroy', $p->id) }}"
                    >

                        <td>
                            <span class="pkg-code">
                                {{ $packageCode($p->id) }}
                            </span>
                        </td>

                        <td class="pkg-name">

                            {{ $p->package_name }}

                            @if($highlight)
                                <br>

                                <span class="pkg-highlight-label">
                                    {{ session('highlight_label', 'BERHASIL DIPROSES') }}
                                </span>
                            @endif

                        </td>

                        <td>
                            {{ $p->speed }} Mbps
                        </td>

                        <td class="pkg-price">
                            {{ $rupiah($p->price) }}
                        </td>

                        <td>
                            <span class="kn-status {{ $count > 0 ? 'green' : '' }}">
                                {{ $count }} pelanggan
                            </span>
                        </td>

                        <td>

                            <div class="pkg-actions">

                                <button
                                    type="button"
                                    class="kn-btn secondary pkg-edit"
                                >
                                    Edit
                                </button>

                                <button
                                    type="button"
                                    class="kn-btn pkg-delete"
                                    @if($count > 0)
                                        disabled
                                        title="Paket masih digunakan pelanggan"
                                    @endif
                                >
                                    Hapus
                                </button>

                            </div>

                            @if($count > 0)
                                <small>Masih digunakan</small>
                            @endif

                        </td>

                    </tr>

                @endforeach

                <tr
                    id="pkgEmpty"
                    @if($pakets->isNotEmpty()) hidden @endif
                >
                    <td colspan="6" class="pay-empty">
                        Belum ada paket internet.
                    </td>
                </tr>

            </tbody>

        </table>

    </div>

    {{-- PAGINATION --}}

    <div class="kn-pager">

        <span id="pkgPageInfo" aria-live="polite">
            {{ $pakets->count() }} paket
        </span>

        <div
            class="pkg-pagination"
            id="pkgPageNav"
        ></div>

    </div>

</section>

{{-- MODAL TAMBAH DAN EDIT --}}

<dialog
    class="pkg-dialog"
    id="pkgDialog"
    aria-labelledby="pkgModalTitle"
>

    <form
        method="POST"
        id="pkgForm"
        action="{{ route('paket.store') }}"
        data-store-url="{{ route('paket.store') }}"
        data-has-errors="{{ $errors->any() ? '1' : '0' }}"
        data-old-edit="{{ old('editing_id', '') }}"
        data-old-name="{{ old('package_name', '') }}"
        data-old-speed="{{ old('speed', '') }}"
        data-old-price="{{ old('price', '') }}"
    >

        @csrf

        <input
            type="hidden"
            name="_method"
            id="pkgMethod"
            value="PUT"
            disabled
        >

        <input
            type="hidden"
            name="editing_id"
            id="pkgEditingId"
        >

        <div class="pkg-dialog-header">

            <h2 id="pkgModalTitle">
                Tambah Paket
            </h2>

            <p id="pkgModalDesc">
                Isi informasi paket internet baru.
            </p>

        </div>

        <div class="pkg-dialog-body">

            @if($errors->any())
                <div data-kn-validation class="pkg-alert error" style="margin:0;">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="pkg-field">

                <label for="pkgName">
                    Nama Paket
                </label>

                <input
                    type="text"
                    name="package_name"
                    id="pkgName"
                    maxlength="255"
                    placeholder="Contoh: Bronze"
                    required
                >

            </div>

            <div class="pkg-field">

                <label for="pkgSpeed">
                    Kecepatan (Mbps)
                </label>

                <input
                    type="number"
                    name="speed"
                    id="pkgSpeed"
                    min="1"
                    max="2147483647"
                    step="1"
                    placeholder="Contoh: 10"
                    required
                >

            </div>

            <div class="pkg-field">

                <label for="pkgPrice">
                    Harga per Bulan (Rp)
                </label>

                <input
                    type="number"
                    name="price"
                    id="pkgPrice"
                    min="0"
                    max="9999999999999.99"
                    step="0.01"
                    placeholder="Contoh: 100000"
                    required
                >

                <div class="pkg-hint">
                    Masukkan nominal tanpa pemisah ribuan.
                </div>

            </div>

        </div>

        <div class="pkg-dialog-footer">

            <button
                type="button"
                class="kn-btn secondary"
                id="pkgCancel"
            >
                Batal
            </button>

            <button
                type="submit"
                class="kn-btn primary"
            >
                Simpan Paket
            </button>

        </div>

    </form>

</dialog>

{{-- MODAL KONFIRMASI HAPUS --}}

<dialog
    class="pkg-dialog"
    id="pkgDeleteDialog"
    aria-labelledby="pkgDeleteTitle"
>

    <form
        method="POST"
        id="pkgDeleteForm"
    >

        @csrf
        @method('DELETE')

        <div class="pkg-dialog-header">

            <h2 id="pkgDeleteTitle">
                Hapus Paket
            </h2>

            <p>
                Konfirmasi penghapusan paket internet.
            </p>

        </div>

        <div class="pkg-dialog-body">

            <p
                id="pkgDeleteText"
                style="margin:0;font-size:13px;line-height:1.7;"
            ></p>

        </div>

        <div class="pkg-dialog-footer">

            <button
                type="button"
                class="kn-btn secondary"
                id="pkgDeleteCancel"
            >
                Batal
            </button>

            <button
                type="submit"
                class="kn-btn pkg-danger"
            >
                Hapus Paket
            </button>

        </div>

    </form>

</dialog>

@endsection

@push('scripts')

<script>
(() => {

    'use strict';

    const byId = id => document.getElementById(id);

    const rows = [
        ...document.querySelectorAll('.pkg-row')
    ];

    const search = byId('pkgSearch');
    const empty = byId('pkgEmpty');
    const pageInfo = byId('pkgPageInfo');
    const pageNav = byId('pkgPageNav');

    const perPage = 8;
    const previous = window.KhalifaUX?.listState('packages');
    let page = previous ? Math.max(1, Number(previous.page) || 1) : 1;
    if (previous && typeof previous.search === 'string') search.value = previous.search;
    window.KhalifaUX?.registerList('packages', () => ({search:search.value.slice(0,160), page}));

    // SEARCH DAN PAGINATION

    function render() {

        const keyword = search.value
            .toLocaleLowerCase('id-ID')
            .trim();

        const matches = rows.filter(row => {

            const searchText = (
                row.dataset.code + ' ' +
                row.dataset.name + ' ' +
                row.dataset.speed + ' Mbps'
            ).toLocaleLowerCase('id-ID');

            return searchText.includes(keyword);

        });

        const pages = Math.max(
            1,
            Math.ceil(matches.length / perPage)
        );

        page = Math.min(Math.max(1, page), pages);

        const start = (page - 1) * perPage;

        const visible = new Set(
            matches.slice(start, start + perPage)
        );

        rows.forEach(row => {
            row.hidden = !visible.has(row);
        });

        empty.hidden = matches.length > 0;

        empty.firstElementChild.textContent =
            rows.length
                ? 'Paket tidak ditemukan.'
                : 'Belum ada paket internet.';

        pageInfo.textContent = matches.length
            ? 'Menampilkan ' + (start + 1) +
              '–' + Math.min(start + perPage, matches.length) +
              ' dari ' + matches.length + ' paket'
            : 'Menampilkan 0 paket';

        pageNav.replaceChildren();

        function button(label, target, disabled, current = false) {

            const btn = document.createElement('button');

            btn.type = 'button';

            btn.className = 'kn-btn ' +
                (current ? 'primary' : 'secondary');

            btn.textContent = label;
            btn.disabled = disabled;

            if (current) {
                btn.setAttribute('aria-current', 'page');
            }

            btn.addEventListener('click', () => {

                page = target;
                render();

            });

            pageNav.append(btn);

        }

        if (pages > 1) {

            button('Sebelumnya', page - 1, page === 1);

            const numbers = [
                ...new Set([
                    1,
                    page - 1,
                    page,
                    page + 1,
                    pages
                ])
            ]
                .filter(n => n >= 1 && n <= pages)
                .sort((a, b) => a - b);

            numbers.forEach((n, i) => {

                if (i && n > numbers[i - 1] + 1) {

                    const gap = document.createElement('span');

                    gap.textContent = '…';

                    pageNav.append(gap);

                }

                button(
                    String(n),
                    n,
                    false,
                    n === page
                );

            });

            button('Berikutnya', page + 1, page === pages);

        }

    }

    // HIGHLIGHT DATA TERBARU

    const highlightedIndex = rows.findIndex(
        row => row.classList.contains('pkg-highlight')
    );

    if (highlightedIndex >= 0 && !previous) {

        page = Math.floor(
            highlightedIndex / perPage
        ) + 1;

    }

    search.addEventListener('input', () => {

        page = 1;
        render();

    });

    render();

    if (highlightedIndex >= 0) {

        if (!window.KhalifaUX?.restoring) rows[highlightedIndex].scrollIntoView({
            block: 'nearest'
        });

        setTimeout(() => {

            rows[highlightedIndex]
                .classList.remove('pkg-highlight');

            rows[highlightedIndex]
                .querySelector('.pkg-highlight-label')
                ?.remove();

        }, 4000);

    }

    // MODAL TAMBAH DAN EDIT

    const dialog = byId('pkgDialog');
    const form = byId('pkgForm');

    const method = byId('pkgMethod');
    const editingId = byId('pkgEditingId');

    const name = byId('pkgName');
    const speed = byId('pkgSpeed');
    const price = byId('pkgPrice');

    function openPackage(row = null, restore = false) {

        form.reset();

        method.disabled = row === null;

        form.action = row
            ? row.dataset.updateUrl
            : form.dataset.storeUrl;

        editingId.value = row
            ? row.dataset.id
            : '';

        byId('pkgModalTitle').textContent = row
            ? 'Edit Paket'
            : 'Tambah Paket';

        byId('pkgModalDesc').textContent = row
            ? 'Perbarui informasi ' + row.dataset.code + '.'
            : 'Isi informasi paket internet baru.';

        name.value = restore
            ? form.dataset.oldName
            : (row?.dataset.name ?? '');

        speed.value = restore
            ? form.dataset.oldSpeed
            : (row?.dataset.speed ?? '');

        price.value = restore
            ? form.dataset.oldPrice
            : (row?.dataset.price ?? '');

        if (!dialog.open) {
            dialog.showModal();
        }

        name.focus();

    }

    byId('pkgAdd').addEventListener('click', () => {
        openPackage();
    });

    byId('pkgCancel').addEventListener('click', () => {
        dialog.close();
    });

    // MODAL HAPUS

    const deleteDialog = byId('pkgDeleteDialog');
    const deleteForm = byId('pkgDeleteForm');

    byId('pkgDeleteCancel').addEventListener('click', () => {
        deleteDialog.close();
    });

    rows.forEach(row => {

        row.querySelector('.pkg-edit')
            .addEventListener('click', () => {

                openPackage(row);

            });

        row.querySelector('.pkg-delete')
            .addEventListener('click', () => {

                if (Number(row.dataset.count) > 0) {
                    return;
                }

                deleteForm.action = row.dataset.deleteUrl;

                byId('pkgDeleteText').textContent =
                    'Yakin ingin menghapus paket ' +
                    row.dataset.name + ' (' +
                    row.dataset.code + ')? ' +
                    'Tindakan ini tidak dapat dibatalkan.';

                deleteDialog.showModal();

            });

    });

    form.addEventListener('submit', () => {
        dialog.close();
    });

    deleteForm.addEventListener('submit', () => {
        deleteDialog.close();
    });

    // BUKA KEMBALI MODAL JIKA VALIDASI GAGAL

    if (form.dataset.hasErrors === '1') {

        const oldId = form.dataset.oldEdit;

        const oldRow = oldId
            ? rows.find(row => row.dataset.id === oldId)
            : null;

        if (!oldId || oldRow) {
            openPackage(oldRow || null, true);
        }

    }

})();
</script>

@endpush