<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $companyDisplayName = optional($companyName)->value ?? 'Khalifa Network';
        $currentDueDate = (int) (optional($dueDate)->value ?? 1);
    @endphp

    <title>Pengaturan Sistem | {{ $companyDisplayName }}</title>

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --bg: #f5f7fb;
            --surface: #ffffff;
            --text: #17233c;
            --muted: #71809a;
            --border: #e8edf5;
            --green: #16a34a;
            --red: #dc2626;
            --purple: #9333ea;
            --shadow: 0 8px 24px rgba(15, 23, 42, .045);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
        }

        .main {
            flex: 1;
            min-width: 0;
        }

        /* TOPBAR */
        .topbar {
            height: 72px;
            padding: 0 34px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #fff;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .topbar-label {
            color: var(--muted);
            font-size: 12px;
        }

        .profile-wrapper {
            position: relative;
        }

        .profile-trigger {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 5px;
            border: 0;
            border-radius: 10px;
            background: transparent;
            color: var(--text);
            font-family: inherit;
            cursor: pointer;
        }

        .profile-trigger:hover {
            background: #f8fafc;
        }

        .profile-text {
            text-align: right;
            line-height: 1.5;
        }

        .profile-name {
            font-size: 12px;
            font-weight: 800;
        }

        .profile-role {
            color: var(--muted);
            font-size: 10px;
        }

        .avatar {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: #eaf1ff;
            color: var(--primary);
            font-weight: 800;
        }

        .profile-caret {
            color: var(--muted);
            font-size: 12px;
        }

        .dropdown-menu {
            position: absolute;
            top: 52px;
            right: 0;
            z-index: 1200;
            display: none;
            width: 230px;
            overflow: hidden;
            background: white;
            border: 1px solid var(--border);
            border-radius: 13px;
            box-shadow: 0 15px 35px rgba(15, 23, 42, .13);
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-header {
            padding: 14px 16px;
            background: #f8fafc;
            border-bottom: 1px solid var(--border);
        }

        .dropdown-user-name {
            font-size: 12px;
            font-weight: 800;
        }

        .dropdown-user-email {
            margin-top: 4px;
            color: var(--muted);
            font-size: 10px;
            overflow-wrap: anywhere;
        }

        .logout-button {
            width: 100%;
            padding: 13px 16px;
            border: 0;
            background: white;
            color: var(--red);
            text-align: left;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .logout-button:hover {
            background: #fff1f2;
        }

        /* CONTENT */
        .content {
            max-width: 1300px;
            padding: 32px 36px 50px;
            margin: 0 auto;
        }

        .page-heading {
            margin-bottom: 25px;
        }

        .eyebrow {
            margin-bottom: 8px;
            color: var(--primary);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.1px;
            text-transform: uppercase;
        }

        .page-title {
            margin: 0;
            font-size: 27px;
            font-weight: 800;
            letter-spacing: -.7px;
        }

        .page-description {
            margin: 7px 0 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }

        /* ALERT */
        .alert {
            margin-bottom: 17px;
            padding: 13px 16px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.7;
        }

        .alert-success {
            border: 1px solid #bbf7d0;
            background: #f0fdf4;
            color: #15803d;
        }

        .alert-error {
            border: 1px solid #fecaca;
            background: #fef2f2;
            color: #b91c1c;
        }

        /* SETTINGS CARDS */
        .settings-list {
            display: grid;
            gap: 17px;
        }

        .setting-card {
            padding: 22px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 15px;
            box-shadow: var(--shadow);
        }

        .card-heading {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            margin-bottom: 22px;
        }

        .card-icon {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            border-radius: 12px;
            background: #eff6ff;
            color: var(--primary);
            font-size: 17px;
            font-weight: 800;
        }

        .card-icon.green {
            background: #ecfdf3;
            color: var(--green);
        }

        .card-icon.purple {
            background: #f3e8ff;
            color: var(--purple);
        }

        .card-title {
            margin: 1px 0 0;
            font-size: 14px;
            font-weight: 800;
        }

        .card-description {
            margin-top: 5px;
            color: var(--muted);
            font-size: 10px;
            line-height: 1.6;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 17px;
        }

        .form-group {
            min-width: 0;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #475569;
            font-size: 10px;
            font-weight: 800;
        }

        .form-control {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #dfe5ef;
            border-radius: 9px;
            background: white;
            color: var(--text);
            font-family: inherit;
            font-size: 11px;
            outline: none;
            transition: .2s;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .08);
        }

        .form-control[readonly] {
            background: #f8fafc;
            color: #94a3b8;
            cursor: not-allowed;
        }

        .form-hint {
            margin-top: 7px;
            color: var(--muted);
            font-size: 9px;
            line-height: 1.6;
        }

        .card-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 9px;
            margin-top: 21px;
            padding-top: 17px;
            border-top: 1px solid #f1f5f9;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 11px 16px;
            border: 0;
            border-radius: 9px;
            background: var(--primary);
            color: white;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }

        .current-setting {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 11px;
            padding: 7px 10px;
            border-radius: 8px;
            background: #f0fdf4;
            color: #15803d;
            font-size: 9px;
            font-weight: 700;
        }

        .setting-info {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-top: 16px;
            padding: 12px 13px;
            border: 1px solid #dbeafe;
            border-radius: 9px;
            background: #f8fbff;
            color: #526078;
            font-size: 10px;
            line-height: 1.6;
        }

        .setting-info-icon {
            color: var(--primary);
            font-weight: 800;
        }

        @media (max-width: 750px) {
            .topbar {
                height: 62px;
                padding: 0 17px;
            }

            .topbar-label {
                display: none;
            }

            .content {
                padding: 23px 16px 35px;
            }

            .page-title {
                font-size: 23px;
            }

            .setting-card {
                padding: 18px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }
        }

        @media (max-width: 420px) {
            .card-footer {
                align-items: stretch;
            }

            .card-footer .btn-primary {
                width: 100%;
            }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('khalifa/staff.css') }}?v=20261223-r2">
    @include('partials.ux-head')
</head>

<body class="kn-staff">

    @include('partials.admin-sidebar')

    <main class="main">

        <!-- TOPBAR -->
        @include('partials.kn-topbar',['pageTitle'=>'Pengaturan Sistem'])

        <section class="content">

            <!-- PAGE HEADING -->
            <div class="page-heading">
                <div class="eyebrow">ADMIN / KONFIGURASI SISTEM</div>

                <h1 class="page-title">Pengaturan Sistem</h1>

                <p class="page-description">
                    Atur identitas usaha dan konfigurasi dasar sistem billing.
                </p>
            </div>

            <!-- NOTIFIKASI -->
            @if(session('success'))
                <div data-kn-flash="success" class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div data-kn-flash="error" class="alert alert-error">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div data-kn-validation class="alert alert-error">
                    Periksa kembali data yang dimasukkan:

                    @foreach($errors->all() as $error)
                        <div>• {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="settings-list">

                <!-- PROFIL USAHA -->
                <section class="setting-card">

                    <div class="card-heading">
                        <div class="card-icon">@include('partials.kn-icon',['name'=>'store'])</div>

                        <div>
                            <h2 class="card-title">Profil Usaha</h2>

                            <div class="card-description">
                                Atur identitas perusahaan yang ditampilkan pada sistem.
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('settings.updateName') }}" method="POST">
                        @csrf

                        <div class="form-grid">

                            <div class="form-group">
                                <label for="companyName" class="form-label">
                                    Nama Usaha
                                </label>

                                <input
                                    type="text"
                                    name="company_name"
                                    id="companyName"
                                    class="form-control"
                                    value="{{ old('company_name', $companyDisplayName) }}"
                                    maxlength="255"
                                    placeholder="Nama perusahaan"
                                    required
                                >

                                <div class="form-hint">
                                    Nama ini digunakan sebagai identitas perusahaan pada website.
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Email Akun Saat Ini</label>

                                <input
                                    type="email"
                                    class="form-control"
                                    value="{{ auth()->user()->email }}"
                                    readonly
                                >

                                <div class="form-hint">
                                    Email akun Admin yang sedang digunakan.
                                </div>
                            </div>

                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn-primary">
                                Simpan Perubahan
                            </button>
                        </div>

                    </form>

                </section>

                <!-- JATUH TEMPO -->
                <section class="setting-card">

                    <div class="card-heading">
                        <div class="card-icon green">@include('partials.kn-icon',['name'=>'clock'])</div>

                        <div>
                            <h2 class="card-title">Jatuh Tempo Global</h2>

                            <div class="card-description">
                                Atur tanggal jatuh tempo tagihan yang berlaku untuk seluruh pelanggan.
                            </div>
                        </div>
                    </div>

                    <form
                        action="{{ route('settings.updateDueDate') }}"
                        method="POST"
                        id="dueDateForm"
                    >
                        @csrf

                        <div class="form-grid">

                            <div class="form-group">
                                <label for="dueDate" class="form-label">
                                    Tanggal Jatuh Tempo
                                </label>

                                <select
                                    name="due_date"
                                    id="dueDate"
                                    class="form-control"
                                    required
                                >
                                    @for($i = 1; $i <= 31; $i++)
                                        <option
                                            value="{{ $i }}"
                                            @selected($currentDueDate === $i)
                                        >
                                            Tanggal {{ $i }} setiap bulan
                                        </option>
                                    @endfor
                                </select>

                                <div class="current-setting">
                                    Jatuh tempo saat ini: tanggal {{ $currentDueDate }}
                                </div>
                            </div>

                        </div>

                        <div class="setting-info">
                            <span class="setting-info-icon">i</span>

                            <span>
                                Perubahan ini akan memperbarui tanggal jatuh tempo pada seluruh data pelanggan. Pastikan tanggal yang dipilih sudah benar sebelum menyimpan.
                            </span>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn-primary">
                                Simpan Jatuh Tempo
                            </button>
                        </div>

                    </form>

                </section>

                <!-- PESAN LOADING -->
                <section class="setting-card">

                    <div class="card-heading">
                        <div class="card-icon purple">@include('partials.kn-icon',['name'=>'clock'])</div>

                        <div>
                            <h2 class="card-title">Pesan Loading Website</h2>

                            <div class="card-description">
                                Atur tulisan yang muncul ketika pengguna berpindah halaman.
                            </div>
                        </div>
                    </div>

                    <form
                        action="{{ route('settings.updateLoadingMessage') }}"
                        method="POST"
                    >
                        @csrf

                        <div class="form-grid">

                            <div class="form-group">
                                <label for="loadingMessage" class="form-label">
                                    Pesan Loading
                                </label>

                                <input
                                    type="text"
                                    name="loading_message"
                                    id="loadingMessage"
                                    class="form-control"
                                    maxlength="100"
                                    value="{{ old('loading_message', $loadingMessage ?? 'Loading, sabar ya...') }}"
                                    placeholder="Contoh: Loading, sabar ya..."
                                    required
                                >

                                <div class="form-hint">
                                    Maksimal 100 karakter. Pesan ini ditampilkan pada overlay loading website.
                                </div>
                            </div>

                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn-primary">
                                Simpan Pesan Loading
                            </button>
                        </div>

                    </form>

                </section>

                <section class="setting-card" id="database-backup">
                    <div class="card-header"><div class="card-icon">@include('partials.kn-icon',['name'=>'store'])</div><div><h3 style="margin:0">Backup dan Restore Database</h3><p class="form-hint">Cadangkan data pelanggan, transaksi, pengguna, kolektor dan pengaturan.</p></div></div>
                    <div style="padding:18px;line-height:1.6">
                        <p style="font-size:12px;margin-top:0">File backup terenkripsi (.knbackup), hanya dapat dipulihkan dengan APP_KEY dan struktur database yang sama. Simpan file secara privat. Backup ini tidak mencakup file PDF, sesi WhatsApp, konfigurasi server, atau aset.</p>
                        <form method="POST" action="{{ route('settings.database.backup') }}" data-no-loading data-kn-ux-skip>
                            @csrf
                            <label for="backup-password" class="form-label">Password Admin</label>
                            <input class="form-control" id="backup-password" name="password" type="password" autocomplete="current-password" required>
                            <button type="submit" class="btn-primary" style="margin-top:10px">Unduh Backup</button>
                        </form>
                        <hr style="border:0;border-top:1px solid #e2e8f0;margin:22px 0">
                        <h3 style="font-size:15px;margin:0 0 8px">Restore Database</h3>
                        <p style="font-size:12px;color:#9a3412">Restore mengganti data saat ini, bukan menggabungkannya. Sistem akan mengunci akses sementara, membuat backup pemulihan privat, dan menonaktifkan pengiriman WA serta izin penerima setelah restore. Semua pengguna harus login ulang.</p>
                        @if(config('khalifa_backup.allow_restore') && config('session.driver') === 'database' && (!config('session.connection') || config('session.connection') === config('database.default')))
                            <form id="knRestoreForm" method="POST" action="{{ route('settings.database.restore') }}" enctype="multipart/form-data" data-kn-ux-skip>
                                @csrf
                                <label for="restore-file" class="form-label">File backup (.knbackup)</label>
                                <input class="form-control" id="restore-file" type="file" name="backup_file" accept=".knbackup" required>
                                <label for="restore-password" class="form-label" style="margin-top:12px">Password Admin</label>
                                <input class="form-control" id="restore-password" type="password" name="password" autocomplete="current-password" required>
                                <button type="button" id="knRestorePreview" class="btn-primary" style="margin-top:12px">Periksa Isi Backup</button>
                                <div id="knRestoreSummary" hidden role="status" aria-live="polite" style="margin-top:14px;padding:14px;border:1px solid #e2e8f0;border-radius:12px;background:#f8fafc;white-space:pre-line;font-size:13px"></div>
                                <div id="knRestoreConfirm" hidden>
                                    <input type="hidden" id="knRestoreTicket" name="restore_ticket" value="">
                                    <label for="restore-confirm" class="form-label" style="margin-top:12px">Ketik RESTORE untuk konfirmasi</label>
                                    <input class="form-control" id="restore-confirm" name="confirmation" autocomplete="off" required disabled>
                                    <label style="display:block;font-size:12px;margin:12px 0"><input type="checkbox" id="knRestoreAgree" name="agree" value="1" required disabled> Saya memahami data sekarang akan diganti dan pengaturan kirim WA akan dinonaktifkan.</label>
                                    <button type="submit" id="knRestoreSubmit" class="btn-primary" style="background:#b91c1c" disabled>Pulihkan Database</button>
                                </div>
                            </form>
                            <script>
                            (() => {
                                const form=document.getElementById('knRestoreForm');
                                const preview=document.getElementById('knRestorePreview');
                                const file=document.getElementById('restore-file');
                                const password=document.getElementById('restore-password');
                                const summary=document.getElementById('knRestoreSummary');
                                const confirmation=document.getElementById('knRestoreConfirm');
                                const ticket=document.getElementById('knRestoreTicket');
                                const fields=[document.getElementById('restore-confirm'),document.getElementById('knRestoreAgree'),document.getElementById('knRestoreSubmit')];
                                let revision=0, checking=false, submitted=false;
                                const reset=()=> {
                                    revision++;
                                    ticket.value='';
                                    confirmation.hidden=true;
                                    fields.forEach(field=>field.disabled=true);
                                    fields[0].value='';
                                    fields[1].checked=false;
                                    summary.hidden=true;
                                };
                                file.addEventListener('change',reset);
                                password.addEventListener('input',reset);
                                preview.addEventListener('click',async()=>{
                                    if(checking || !file.reportValidity() || !password.reportValidity())return;
                                    reset();
                                    const version=revision;
                                    checking=true;
                                    preview.disabled=true;
                                    summary.hidden=false;
                                    summary.textContent='Memeriksa format dan data backup...';
                                    try{
                                        const data=new FormData();
                                        data.append('_token',form.elements._token.value);
                                        data.append('backup_file',file.files[0]);
                                        data.append('password',password.value);
                                        const response=await fetch(@json(route('settings.database.preview', [], false)),{
                                            method:'POST',body:data,credentials:'same-origin',headers:{Accept:'application/json'},
                                        });
                                        const result=await response.json();
                                        if(version!==revision)return;
                                        if(!response.ok || !result.ticket || !result.summary)throw new Error(result.message || 'File tidak dapat diperiksa.');
                                        const detail=result.summary;
                                        summary.textContent=['Backup terverifikasi · '+detail.created_at,
                                            'Pelanggan: '+detail.customers,'Transaksi: '+detail.payments,
                                            'Pengguna: '+detail.users,'Kolektor: '+detail.collectors,
                                            'Total record: '+detail.total_rows,'Konfirmasi berlaku 5 menit.'].join('\n');
                                        ticket.value=result.ticket;
                                        confirmation.hidden=false;
                                        fields.forEach(field=>field.disabled=false);
                                    }catch(error){
                                        if(version===revision)summary.textContent=error.message || 'Pemeriksaan gagal. Coba kembali.';
                                    }finally{
                                        checking=false;
                                        preview.disabled=false;
                                    }
                                });
                                form.addEventListener('submit',event=>{
                                    if(submitted || !ticket.value || checking || fields[0].value!=='RESTORE' || !fields[1].checked){
                                        event.preventDefault();return;
                                    }
                                    submitted=true;
                                    if(!confirm('Pulihkan database dari file ini? Data saat ini akan diganti.')){
                                        submitted=false;event.preventDefault();return;
                                    }
                                });
                            })();
                            </script>
                        @else
                            <p class="form-hint">Restore belum diaktifkan pada server. Operator menyiapkan izin dan sesi database satu kali saat deployment. Setelah itu Admin dapat melakukan restore dari halaman ini.</p>
                            <button type="button" class="btn-primary" disabled style="opacity:.5">Pulihkan Database</button>
                        @endif
                    </div>
                </section>
            </div>

        </section>

    </main>

    <script>
        // PROFILE DROPDOWN


        // KONFIRMASI JATUH TEMPO GLOBAL
        document.getElementById('dueDateForm').addEventListener('submit', function(event) {
            const selectedDate = document.getElementById('dueDate').value;

            const confirmed = confirm(
                'Yakin ingin mengubah jatuh tempo seluruh pelanggan menjadi tanggal ' +
                selectedDate +
                ' setiap bulan?'
            );

            if (!confirmed) {
                event.preventDefault();
            }
        });
    </script>
            
    @include('partials.loading-overlay')

</body>
</html>