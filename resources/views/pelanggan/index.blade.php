<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Pelanggan | Khalifa Network</title>

    <style>
        :root {
            --blue: #2563eb;
            --blue-dark: #1d4ed8;
            --green: #16a34a;
            --red: #e11d48;
            --bg: #f5f7fb;
            --text: #17233c;
            --muted: #71809a;
            --border: #e6ebf2;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            display: flex;
            min-height: 100vh;
            height: 100vh;
            overflow: hidden;
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
        }

        .main {
            flex: 1;
            min-width: 0;
            height: 100vh;
            overflow-y: auto;
        }

        .top-nav {
            height: 70px;
            padding: 0 30px;
            background: white;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .top-title {
            font-weight: 700;
            font-size: 14px;
        }

        .profile-wrapper {
            position: relative;
        }

        .profile-trigger {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
        }

        .profile-text {
            text-align: right;
            line-height: 1.5;
            font-size: 13px;
            font-weight: 700;
        }

        .profile-role {
            color: var(--muted);
            font-size: 10px;
            font-weight: 500;
        }

        .avatar {
            display: grid;
            place-items: center;
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: #e6efff;
            color: var(--blue);
            font-weight: 800;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            top: 52px;
            right: 0;
            width: 230px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 10px 25px #00000012;
            overflow: hidden;
            z-index: 1000;
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-header {
            padding: 14px;
            background: #f8fafc;
            border-bottom: 1px solid var(--border);
            overflow-wrap: anywhere;
        }

        .logout-button {
            width: 100%;
            padding: 13px 15px;
            background: white;
            border: 0;
            color: var(--red);
            text-align: left;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        .logout-button:hover {
            background: #fff1f2;
        }

        .container {
            padding: 30px;
            max-width: 1500px;
            margin: auto;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 25px;
        }

        h1 {
            font-size: 27px;
            margin: 0;
            letter-spacing: -.5px;
        }

        .description {
            color: var(--muted);
            font-size: 13px;
            margin: 7px 0 0;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 15px;
            border: 0;
            border-radius: 9px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-blue {
            background: var(--blue);
            color: white;
        }

        .btn-blue:hover {
            background: var(--blue-dark);
        }

        .btn-green {
            background: var(--green);
            color: white;
        }

        .btn-light {
            background: #eef2f7;
            color: #334155;
        }

        .alert {
            padding: 14px 17px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 13px;
            line-height: 1.6;
        }

        .alert-success {
            color: #166534;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
        }

        .alert-danger {
            color: #991b1b;
            background: #fef2f2;
            border: 1px solid #fecaca;
        }

        .table-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 12px #00000005;
        }

        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            padding: 17px;
            background: #fcfdfe;
            border-bottom: 1px solid var(--border);
        }

        .filter-input {
            flex: 1;
            min-width: 150px;
            padding: 11px 12px;
            border: 1px solid #dfe5ee;
            border-radius: 9px;
            background: white;
            font: inherit;
            font-size: 12px;
            outline: none;
        }

        .filter-input:focus {
            border-color: var(--blue);
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1100px;
            border-collapse: collapse;
        }

        th {
            padding: 15px 17px;
            background: #f8fafc;
            border-bottom: 1px solid var(--border);
            color: var(--muted);
            font-size: 10px;
            letter-spacing: .5px;
            text-transform: uppercase;
            text-align: left;
            white-space: nowrap;
        }

        td {
            padding: 15px 17px;
            border-bottom: 1px solid #edf0f5;
            font-size: 12px;
            vertical-align: middle;
        }

        .customer-name {
            display: block;
            font-size: 13px;
            font-weight: 700;
        }

        .customer-id {
            display: block;
            margin-top: 5px;
            color: var(--muted);
            font-size: 10px;
        }

        .badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 7px;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 10px;
            font-weight: 700;
        }

        .badge-point {
            background: #f0fdf4;
            color: #166534;
        }

        .status-active {
            padding: 5px 9px;
            border-radius: 20px;
            background: #dcfce7;
            color: #166534;
            font-size: 10px;
            font-weight: 800;
        }

        .status-inactive {
            padding: 5px 9px;
            border-radius: 20px;
            background: #fee2e2;
            color: #991b1b;
            font-size: 10px;
            font-weight: 800;
        }

        .action-buttons {
            display: flex;
            gap: 7px;
        }

        .btn-small {
            padding: 7px 10px;
            border: 0;
            border-radius: 7px;
            cursor: pointer;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
        }

        .btn-edit {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .btn-delete {
            background: #fff1f2;
            color: #be123c;
        }

        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 17px;
            background: #fcfdfe;
        }

        .page-info {
            color: var(--muted);
            font-size: 11px;
        }

        .page-nav {
            display: flex;
            gap: 5px;
        }

        .page-number {
            min-width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            padding: 0 7px;
            border: 1px solid var(--border);
            border-radius: 7px;
            background: white;
            color: var(--text);
            cursor: pointer;
        }

        .page-number.active {
            color: white;
            border-color: var(--blue);
            background: var(--blue);
        }

        .modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: #0f172a80;
            align-items: center;
            justify-content: center;
            padding: 15px;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            width: 480px;
            max-width: 100%;
            max-height: 92vh;
            overflow-y: auto;
            padding: 25px;
            border-radius: 16px;
            background: white;
            box-shadow: 0 20px 50px #00000020;
        }

        .modal-content h2 {
            margin: 0 0 7px;
            font-size: 19px;
        }

        .modal-description {
            margin-bottom: 22px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-size: 12px;
            font-weight: 700;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #dfe5ee;
            border-radius: 9px;
            background: white;
            font: inherit;
            font-size: 13px;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--blue);
            outline: none;
        }

        .upload-area {
            padding: 25px 15px;
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            background: #f8fafc;
            text-align: center;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .modal-actions button {
            flex: 1;
        }

        .empty {
            padding: 35px;
            color: var(--muted);
            text-align: center;
        }

        @media (max-width: 760px) {
            .container {
                padding: 18px;
            }

            .top-nav {
                padding: 0 18px;
            }

            .page-header {
                align-items: flex-start;
            }

            .actions {
                width: 100%;
            }

            .filter-input {
                min-width: 100%;
            }
        }

        /* HIGHLIGHT DATA CRUD */
.customer-row.crud-highlight td {
    animation: crudHighlight 4s ease forwards;
}

@keyframes crudHighlight {
    0%, 65% {
        background-color: #fff0a8;
    }

    100% {
        background-color: transparent;
    }
}

.crud-highlight-label {
    display: inline-block;
    margin-top: 6px;
    padding: 4px 7px;
    border-radius: 5px;
    background: #fef3c7;
    color: #92400e;
    font-size: 9px;
    font-weight: 800;
    animation: badgeFade 4s ease forwards;
}

@keyframes badgeFade {
    0%, 70% {
        opacity: 1;
    }

    100% {
        opacity: 0;
    }
}
    </style>
    <link rel="stylesheet" href="{{ asset('khalifa/staff.css') }}?v=20261223-r2">
    @include('partials.ux-head')
</head>

<body class="kn-staff">

    {{-- Sidebar bersama berdasarkan role login --}}
    @include('partials.admin-sidebar')

    @php
        // Fallback agar daftar titik tersedia selama controller menampilkan halaman.
        $servicePoints = $servicePoints
            ?? \App\Models\ServicePoint::orderBy('name')->get();
    @endphp

    <main class="main">

        @include('partials.kn-topbar',['pageTitle'=>'Pelanggan'])

        <section class="container">

            @if(session('success'))
                <div data-kn-flash="success" class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div data-kn-flash="error" class="alert alert-danger">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div data-kn-validation class="alert alert-danger">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @if(session('kn_import_summary'))
                @php
                    $summary = session('kn_import_summary');
                @endphp
                <div class="alert alert-success" role="status">
                    <strong>Hasil import:</strong> {{ $summary['added'] }} ditambahkan · {{ $summary['duplicate'] }} duplikat dilewati · {{ $summary['invalid'] }} baris tidak valid.
                    @if($summary['issues'])
                        <details style="margin-top:8px"><summary>Lihat baris yang perlu diperbaiki (maks. 20)</summary>
                            @foreach($summary['issues'] as $issue)
                                <div>{{ $issue }}</div>
                            @endforeach
                        </details>
                    @endif
                </div>
            @endif
            <div class="page-header">
                <div>
                    <h1>Data Pelanggan</h1>
                    <p class="description">
                        Kelola pelanggan, paket internet, dan titik layanan.
                    </p>
                </div>

                @if(auth()->user()->role === 'admin')
                    <div class="actions">
                        <a href="{{ route('pelanggan.download-template') }}"
                           class="btn btn-light">
                            Download Template CSV
                        </a>

                        <button type="button"
                                class="btn btn-green"
                                onclick="openImportModal()">
                            Import Pelanggan
                        </button>

                        <button type="button"
                                class="btn btn-blue"
                                onclick="openAddModal()">
                            + Pelanggan Baru
                        </button>
                    </div>
                @endif
            </div>

            <div class="table-card">

                <form class="filter-bar" method="GET" action="{{ route('pelanggan') }}">
                    <input type="search" name="search" id="filterSearch" class="filter-input"
                           placeholder="Cari nama, ID, atau nomor WhatsApp..."
                           value="{{ $search }}" maxlength="120" autocomplete="off" aria-label="Cari pelanggan">
                    <select name="status" id="filterStatus" class="filter-input" aria-label="Status">
                        <option value="">Semua Status</option>
                        <option value="AKTIF" @selected($status === 'AKTIF')>Aktif</option>
                        <option value="NONAKTIF" @selected($status === 'NONAKTIF')>Nonaktif</option>
                    </select>
                    <select name="package" id="filterPaket" class="filter-input" aria-label="Paket">
                        <option value="">Semua Paket</option>
                        @foreach($pakets as $paket)
                            <option value="{{ $paket->id }}" @selected($packageId === (string) $paket->id)>
                                {{ $paket->package_name }}
                            </option>
                        @endforeach
                    </select>
                    <select name="point" id="filterPoint" class="filter-input" aria-label="Titik layanan">
                        <option value="">Semua Titik Layanan</option>
                        @foreach($servicePoints as $sp)
                            <option value="{{ $sp->id }}" @selected($pointId === (string) $sp->id)>{{ $sp->name }}</option>
                        @endforeach
                    </select>
                    <button class="kn-btn primary" type="submit">Cari</button>
                    <a class="kn-btn secondary" href="{{ route('pelanggan') }}">Reset</a>
                </form>

                <div class="table-responsive">
                    <table id="customerTable">
                        <thead>
                            <tr>
                                <th>Pelanggan</th>
                                <th>Paket Internet</th>
                                <th>No. WhatsApp</th>
                                <th>Alamat</th>
                                <th>Titik Layanan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody id="tableBody">
                            @forelse($pelanggans as $p)
                                @php
                                    $status = strtoupper($p->status ?? 'AKTIF');
                                    $status = in_array($status, ['AKTIF', 'ACTIVE'])
                                        ? 'AKTIF'
                                        : 'NONAKTIF';

                                    $pointName = $p->servicePoint->name ?? 'Belum diatur';
                                @endphp

                                @php
                                    $isHighlighted = (int) session('highlight_customer_id', 0) === (int) $p->id;
                                @endphp

                                <tr class="customer-row {{ $isHighlighted ? 'crud-highlight' : '' }}"
                                    data-id="{{ $p->id }}"
                                    data-name="{{ $p->customer_name }}"
                                    data-package="{{ $p->package_id }}"
                                    data-phone="{{ $p->phone }}"
                                    data-address="{{ $p->address }}"
                                    data-point="{{ $p->service_point_id ?? '' }}"
                                    data-status="{{ $status }}">

                                    <td class="search-name">
                                        <span class="customer-name">
                                            {{ $p->customer_name }}
                                        </span>

                                        @if($isHighlighted)
                                            <span class="crud-highlight-label" data-highlight-badge>
                                                {{ session('highlight_label', 'BERHASIL DIPROSES') }}
                                            </span>
                                        @endif

                                        <span class="customer-id">
                                            ID: #{{ 88290 + $p->id }}
                                        </span>
                                    </td>

                                    <td class="search-paket">
                                        <span class="badge">
                                            {{ $p->paket->package_name ?? 'Basic' }}
                                        </span>
                                    </td>

                                    <td class="search-phone">
                                        {{ $p->phone }}
                                    </td>

                                    <td>
                                        {{ $p->address }}
                                    </td>

                                    <td class="search-point">
                                        <span class="badge badge-point">
                                            {{ $pointName }}
                                        </span>
                                    </td>

                                    <td class="search-status">
                                        @if($status === 'AKTIF')
                                            <span class="status-active">AKTIF</span>
                                        @else
                                            <span class="status-inactive">NONAKTIF</span>
                                        @endif
                                    </td>

                                    <td>
                                        @if(auth()->user()->role === 'admin')
                                            <div class="action-buttons">
                                                <button type="button"
                                                        class="btn-small btn-edit"
                                                        onclick="openEditModal(this.closest('tr'))">
                                                    Edit
                                                </button>

                                                <form action="{{ route('pelanggan.destroy', $p->id) }}"
                                                      method="POST"
                                                      onsubmit="return confirm('Yakin ingin menghapus pelanggan ini?')">
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit"
                                                            class="btn-small btn-delete">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="empty">
                                        Tidak ada pelanggan yang sesuai dengan pencarian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @include('partials.performance-pagination', ['paginator'=>$pelanggans, 'unit'=>'pelanggan'])
            </div>

        </section>
    </main>

    {{-- MODAL TAMBAH / EDIT PELANGGAN --}}
    <div id="customerModal" class="modal">
        <div class="modal-content">
            <h2 id="customerModalTitle">Tambah Pelanggan</h2>

            <p class="modal-description">
                Isi informasi pelanggan dan pilih titik layanan tempat pelanggan tersebut terdaftar.
            </p>

            <form id="customerForm"
                  action="{{ route('pelanggan.store') }}"
                  method="POST">

                @csrf
                <input type="hidden" name="kn_customer_form" value="customer">
                <input type="hidden" name="kn_editing_customer" id="knEditingCustomer" value="">
                @if($errors->any() && old('kn_customer_form') === 'customer')
                    <div class="alert alert-error" role="alert" data-kn-validation>
                        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                @endif
                <input type="hidden"
                       name="_method"
                       id="formMethod"
                       value="POST">

                <div class="form-group">
                    <label for="in_name">Nama Pelanggan</label>
                    <input type="text"
                           name="customer_name"
                           id="in_name"
                           maxlength="255"
                           required>
                </div>

                <div class="form-group">
                    <label for="in_package">Paket Internet</label>
                    <select name="package_id" id="in_package" required>
                        <option value="">Pilih paket internet</option>
                        @foreach($pakets as $paket)
                            <option value="{{ $paket->id }}">
                                {{ $paket->package_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="in_service_point">Titik Layanan</label>
                    <select name="service_point_id"
                            id="in_service_point"
                            required>
                        <option value="">Pilih titik layanan</option>
                        @foreach($servicePoints as $sp)
                            <option value="{{ $sp->id }}">
                                {{ $sp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="in_phone">Nomor WhatsApp</label>
                    <input type="text"
                           name="phone"
                           id="in_phone"
                           maxlength="30"
                           required>
                </div>

                <div class="form-group">
                    <label for="in_address">Alamat Pelanggan</label>
                    <input type="text"
                           name="address"
                           id="in_address"
                           maxlength="1000"
                           required>
                </div>

                <div class="modal-actions">
                    <button type="button"
                            class="btn btn-light"
                            onclick="closeCustomerModal()">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-blue">
                        Simpan Pelanggan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL IMPORT PELANGGAN --}}
    <div id="importModal" class="modal">
        <div class="modal-content" style="max-height:90vh;overflow-y:auto">
            <h2>Import Pelanggan</h2>

            <p class="modal-description">
                Pilih titik layanan untuk seluruh pelanggan baru di file CSV ini.
                Pelanggan yang diimpor akan ditempatkan pada titik layanan yang dipilih.
            </p>

            <div style="background:#eff6ff;padding:12px;border-radius:10px;margin:12px 0;font-size:12px;line-height:1.6">
                <strong>Cara import pelanggan</strong>
                <ol style="padding-left:18px;margin:6px 0">
                    <li><a href="{{ route('pelanggan.download-template') }}" data-no-loading>Unduh template CSV</a>. Jangan ubah judul kolom.</li>
                    <li>Isi nama pelanggan dan <strong>package_id</strong> sesuai ID di bawah. Nomor WhatsApp dan alamat boleh kosong. Di Excel format nomor sebagai teks agar angka 0 tidak hilang.</li>
                    <li>Simpan sebagai CSV UTF-8 (koma atau titik koma). Pilih titik layanan dan unggah.</li>
                    <li>Nama dan nomor yang sama akan dilewati; baris tanpa nama atau paket valid dilaporkan.</li>
                </ol>
                <details><summary style="cursor:pointer;font-weight:700">Daftar ID paket yang valid</summary>
                    <div style="max-height:140px;overflow:auto">
                        @if($pakets->isEmpty())
                            <div>Buat paket dahulu.</div>
                        @else
                            @foreach($pakets as $paket)
                                <div><strong>{{ $paket->id }}</strong> — {{ $paket->package_name }}</div>
                            @endforeach
                        @endif
                    </div>
                </details>
            </div>
            <form action="{{ route('pelanggan.import') }}"
                  method="POST"
                  enctype="multipart/form-data">

                @csrf
                <input type="hidden" name="kn_customer_form" value="import">
                @if($errors->any() && old('kn_customer_form') === 'import')
                    <div class="alert alert-error" role="alert" data-kn-validation>
                        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                        <div>Pilih kembali file CSV sebelum mengirim.</div>
                    </div>
                @endif

                <div class="form-group">
                    <label for="import_service_point">
                        Titik Layanan
                    </label>

                    <select name="service_point_id"
                            id="import_service_point"
                            required>
                        <option value="">Pilih titik layanan</option>
                        @foreach($servicePoints as $sp)
                            <option value="{{ $sp->id }}" @selected(old('service_point_id') == $sp->id)>
                                {{ $sp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="excelFile">File CSV</label>

                    <div class="upload-area">
                        <input type="file"
                               name="file_excel"
                               id="excelFile"
                               accept=".csv,.txt"
                               required>

                        <p style="margin:10px 0 0;color:#71809a;font-size:11px;">
                            Gunakan template CSV dari halaman Pelanggan.
                        </p>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="button"
                            class="btn btn-light"
                            onclick="closeImportModal()">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-green">
                        Proses Import
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Dropdown profil


        // Modal pelanggan
        const customerModal = document.getElementById('customerModal');
        const customerForm = document.getElementById('customerForm');

        function openAddModal() {
            document.getElementById('customerModalTitle').textContent =
                'Tambah Pelanggan';

            customerForm.action = "{{ route('pelanggan.store') }}";
            customerForm.reset();
            document.getElementById('formMethod').value = 'POST';
            document.getElementById('knEditingCustomer').value = '';

            customerModal.classList.add('show');
        }

        function openEditModal(row) {
            document.getElementById('customerModalTitle').textContent =
                'Edit Pelanggan';

            customerForm.action =
                "{{ url('/pelanggan') }}/" + row.dataset.id;

            document.getElementById('formMethod').value = 'PUT';
            document.getElementById('knEditingCustomer').value = row.dataset.id;
            document.getElementById('in_name').value = row.dataset.name;
            document.getElementById('in_package').value = row.dataset.package;
            document.getElementById('in_service_point').value = row.dataset.point;
            document.getElementById('in_phone').value = row.dataset.phone;
            document.getElementById('in_address').value = row.dataset.address;

            customerModal.classList.add('show');
        }

        function closeCustomerModal() {
            customerModal.classList.remove('show');
        }

        // Modal import
        const importModal = document.getElementById('importModal');

        function openImportModal() {
            importModal.classList.add('show');
        }

        function closeImportModal() {
            importModal.classList.remove('show');
        }

        // Tutup modal saat area luar diklik
        [customerModal, importModal].forEach(function (modal) {
            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    modal.classList.remove('show');
                }
            });
        });

        // Restore the failed form only; the controller still validates the same fields.
        @if($errors->any() && old('kn_customer_form') === 'customer')
            {
                const editing = @js((string)old('kn_editing_customer', ''));
                if (editing === '') {
                    openAddModal();
                } else if (/^\d+$/.test(editing)) {
                    customerForm.action = @js(url('/pelanggan')) + '/' + editing;
                    document.getElementById('customerModalTitle').textContent = 'Edit Pelanggan';
                    document.getElementById('formMethod').value = 'PUT';
                    document.getElementById('knEditingCustomer').value = editing;
                    customerModal.classList.add('show');
                }
                if (customerModal.classList.contains('show')) {
                    document.getElementById('in_name').value = @js(old('customer_name', ''));
                    document.getElementById('in_package').value = @js(old('package_id', ''));
                    document.getElementById('in_service_point').value = @js(old('service_point_id', ''));
                    document.getElementById('in_phone').value = @js(old('phone', ''));
                    document.getElementById('in_address').value = @js(old('address', ''));
                }
            }
        @elseif($errors->any() && old('kn_customer_form') === 'import')
            document.getElementById('import_service_point').value = @js(old('service_point_id', ''));
            openImportModal();
        @endif

        // Filter dan pagination dilakukan pada database, bukan DOM.
// Scroll dan hapus highlight setelah 4 detik
const highlightedRow = document.querySelector('.crud-highlight');

if (highlightedRow) {

    setTimeout(function () {
        highlightedRow.classList.remove('crud-highlight');

        const badge = highlightedRow.querySelector('[data-highlight-badge]');

        if (badge) {
            badge.remove();
        }
    }, 4000);

    setTimeout(function () {
        if (!window.KhalifaUX?.restoring) highlightedRow.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });
    }, 100);
}    </script>

    @include('partials.loading-overlay')
</body>
</html>