# Instalasi dan deployment

Panduan untuk tim IT Khalifa Network. Contoh terminal deployment mengikuti Linux/Bash; sesuaikan layanan, pengguna sistem dan jalur dengan infrastruktur operator. Instalasi Laragon Windows yang sudah dipakai pengembang tidak wajib disalin ke server.

## 1. Persiapan

- Siapkan server staging terlebih dahulu; PHP 8.3.30 dan MySQL 8.4.3 adalah versi yang dilaporkan lulus tes lokal. Gunakan patch keamanan yang didukung, dan uji setiap perubahan versi.
- Composer 2, Node.js 22.24 (untuk override Puppeteer yang diuji), npm 10.9; verifikasi lockfile dan requirement aktual. Jangan menurunkan versi demi lolos audit tanpa pengujian.
- Pastikan ekstensi PHP yang dibutuhkan tersedia: pdo_mysql, mbstring, openssl, ctype, curl, dom/xml, fileinfo, gd, zip, tokenizer, dan ekstensi lain yang dilaporkan Composer. Gunakan PHP-FPM atau server aplikasi yang dirancang untuk production.
- Tentukan domain HTTPS, akun deploy non-root, akun DB terpisah, storage persisten privat, lokasi backup terenkripsi, dan pemilik operasional.
- Buat database MySQL terisolasi dengan charset `utf8mb4` dan collation `utf8mb4_unicode_ci`. Gunakan akun aplikasi non-root dengan hak hanya pada database aplikasi. Hak DDL untuk migration diberikan ke operator migrasi sesuai kebijakan; jangan menggunakan akun global root untuk web.
- Akses repository private melalui autentikasi GitHub yang sah. Jangan menyertakan token dalam URL clone.

## 2. Clone dan dependency PHP

Dari server staging, clone melalui URL private yang diberikan pemilik repository. Pindah ke root project (direktori yang berisi `artisan`).

```bash
# Ganti folder dengan hasil clone yang sebenarnya
cd khalifa-network-billing
git status
git log -1 --oneline

# Instalasi baru saja; jangan menimpa .env yang sudah ada
test -f .env || (umask 077; cp .env.example .env)
composer validate --no-check-publish
composer audit --locked
composer install --no-dev --prefer-dist --optimize-autoloader
composer check-platform-reqs --no-dev
```

Periksa hasil audit dan syarat platform. Berhenti jika ada konflik, extension hilang, atau advisory yang belum ditangani. Jangan menjalankan `composer update` tanpa rencana upgrade. Jalankan tes yang memerlukan dependency dev pada salinan staging terpisah; vendor production dapat tetap tanpa dev package.

Aset antarmuka utama tersedia di `public/khalifa`. Periksa route yang benar-benar menggunakan Vite sebelum memutuskan build frontend tambahan. Proyek root tidak dilaporkan memiliki npm lockfile untuk build frontend; jangan menganggap sumber dependency root sudah terkunci. Dependency gateway WA berada di subfolder terpisah dan menggunakan lockfile-nya sendiri.

## 3. Environment

Edit `.env` secara privat, bukan `.env.example`. Contoh berikut adalah arahan konfigurasi, bukan konfigurasi yang siap dipakai tanpa mengganti nilai bertanda contoh.

```dotenv
APP_NAME="Khalifa Network"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://billing.example.invalid
APP_LOCALE=id
APP_FALLBACK_LOCALE=en

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=billing_system_staging
DB_USERNAME=billing_app
DB_PASSWORD=

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
LOG_CHANNEL=stack
LOG_LEVEL=warning

WA_GATEWAY_TOKEN=
WA_GATEWAY_PORT=3210
WA_TEST_MODE=true
WA_TEST_PHONE=
GENIEACS_URL=http://127.0.0.1:7557
```

- Ganti domain, database, username dan password dengan konfigurasi resmi operator; jangan gunakan password kosong di production.
- Contoh session secure hanya untuk layanan HTTPS; untuk uji lokal HTTP sesuaikan cookie secure. Pilihan file cache/session ditujukan untuk instalasi satu host dengan storage persisten. Driver session database juga tersedia, tetapi uji sebelum mengganti. Jangan memilih cache/queue database secara otomatis: tabel cache/jobs standar tidak termasuk dalam baseline 19 tabel yang diuji. Worker WA membaca antreannya sendiri dari tabel WA.
- Zona waktu bisnis di source adalah Asia/Jakarta. Pastikan jam server dan NTP sinkron.
- Pada instalasi kosong yang baru dan belum mempunyai APP_KEY, buat kunci dengan `php artisan key:generate --force` **setelah memeriksa APP_KEY memang kosong**. Pada deployment dari database/instalasi yang telah digunakan, pertahankan kunci asli melalui jalur rahasia, jangan generate ulang.
- Token gateway dibahas pada [panduan WhatsApp](WHATSAPP_GATEWAY.md). Biarkan mode testing sampai persetujuan produksi.
- Jangan mengirim atau mencetak isi `.env`, APP_KEY, password, token, maupun konfigurasi cache. Lindungi file dengan permission minimum.

## 4. Migrasi (pilih satu jalur)

Periksa koneksi database aktual tanpa mencetak password:

```bash
php artisan config:clear
php artisan tinker --execute='dump(DB::connection()->getPdo()->query("SELECT DATABASE()")->fetchColumn());'
```

Pastikan nama output tepat sama dengan database target yang sudah disetujui operator.

**A. Instalasi baru, database kosong:** setelah memastikan tidak ada data bisnis, jalankan:

```bash
php artisan migrate --force
php artisan migrate:status
```

Kandidat ini memiliki 25 migration dan baseline 19 tabel. Uji lokal dari database kosong dilaporkan berhasil; tidak ada pelanggan dummy, paket dummy, service point dummy, akun default, dan transaksi dummy. Jangan menggunakan `--seed` untuk mencari akun bawaan.

**B. Memindahkan instalasi yang sudah berisi data:** gunakan backup versi yang sama/dapat ditelusuri bersama penyimpanan privat, dan pertahankan APP_KEY. Ikuti [backup & restore](BACKUP_RESTORE.md). Pulihkan ke database staging terpisah, bandingkan `migrate:status`, jumlah data, relasi dan nominal transaksi. Jangan langsung menjalankan semua migration pada skema/ledger yang belum ditinjau. Penggunaan database asli yang sudah diperbaiki di 25 migration tidak memerlukan migration ulang terhadap tabel yang telah terbentuk.

Dilarang menggunakan `migrate:fresh`, `migrate:reset`, `migrate:refresh`, `db:wipe`, atau rollback migration rekonsiliasi pada database berisi data. MySQL DDL dapat meninggalkan perubahan parsial jika terjadi kegagalan.

## 5. Akun admin pertama (database baru saja)

Tidak ada username/password default. Buat admin pertama secara terkontrol oleh operator pada database kosong. Contoh Bash di terminal privat (jalankan sebagai pengguna aplikasi, bukan root; tidak untuk Windows PowerShell):

```bash
set +x
read -r -p 'Username admin baru: ' KHALIFA_BOOTSTRAP_USERNAME
read -r -p 'Email admin resmi: ' KHALIFA_BOOTSTRAP_EMAIL
read -r -s -p 'Password admin baru (minimal 12 karakter, maksimal 72 byte): ' KHALIFA_BOOTSTRAP_PASSWORD
printf '\n'
export KHALIFA_BOOTSTRAP_USERNAME KHALIFA_BOOTSTRAP_EMAIL KHALIFA_BOOTSTRAP_PASSWORD
php artisan tinker --execute='
    $data = Validator::make([
        "username" => getenv("KHALIFA_BOOTSTRAP_USERNAME"),
        "email" => getenv("KHALIFA_BOOTSTRAP_EMAIL"),
        "password" => getenv("KHALIFA_BOOTSTRAP_PASSWORD"),
    ], [
        "username" => ["required","string","max:100","regex:/^[A-Za-z0-9._-]+$/"],
        "email" => ["required","email","max:255"],
        "password" => App\Support\SecurityAudit::newPasswordRules(),
    ])->validate();
    DB::transaction(function () use ($data) {
        if (App\Models\User::exists()) {
            throw new RuntimeException("Akun sudah ada. Bootstrap ditolak.");
        }
        App\Models\User::create([
            "name" => "Administrator",
            "username" => $data["username"],
            "email" => $data["email"],
            "password" => Hash::make($data["password"]),
            "role" => "admin",
        ]);
    });
    echo "Admin awal dibuat.\n";
'
unset KHALIFA_BOOTSTRAP_USERNAME KHALIFA_BOOTSTRAP_EMAIL KHALIFA_BOOTSTRAP_PASSWORD
```

Password tidak ditulis sebagai argumen command/history; environment sementara hanya untuk proses lokal dan harus dihapus setelahnya. Jangan memakai terminal yang disiarkan atau direkam. Jika shell/command diinterupsi, lakukan `unset`. Prosedur ini merupakan contoh operasional yang harus diuji tim IT di staging sebelum digunakan; jangan menjalankannya jika sudah ada akun (contoh sengaja menolak kondisi tersebut). Untuk Windows, operator dapat menggunakan mekanisme secure input atau secret manager setempat; jangan membuat password default.

Login melalui `/login`, lalu tentukan nama usaha, tanggal jatuh tempo, paket, titik layanan, pelanggan dan akun staf dari dashboard.

## 6. Web server, storage dan optimasi

- Arahkan document root Nginx/Apache hanya ke `<project>/public`, dan gunakan front controller `index.php`. Jangan expose root Laravel, `storage/app/private`, port MySQL, port 3210 atau port 7557 ke internet.
- Siapkan storage/framework/cache, sessions, views, logs, bootstrap/cache, storage/app/private yang persisten dan writable oleh akun yang tepat. Jangan memberi permission 777. Lindungi log audit dan file invoice. Jangan menautkan storage privat ke public; `storage:link` bukan syarat fitur PDF privat.
- Konfigurasi TLS, redirect HTTP ke HTTPS, cookie secure, proxy yang dipercaya dengan benar, batas request, monitoring log dan rate limit perimeter. Uji dari jaringan luar hanya jika diizinkan.
- Gunakan layanan aplikasi production (mis. PHP-FPM dengan Nginx); jangan mengandalkan `php artisan serve` untuk trafik production.
- Setelah konfigurasi final dan migrasi berhasil:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan about
```

Jika konfigurasi/route berubah, buat ulang cache yang bersangkutan. Jangan commit file hasil caching. Restart worker yang memakai konfigurasi lama. Untuk WA, jalankan gateway dan worker melalui service manager dengan akun non-root dan restart policy. Hindari menjalankan dua worker WA untuk antrean yang sama. Panduan: [WhatsApp Gateway](WHATSAPP_GATEWAY.md).

Untuk pengujian lokal terbatas, gunakan `php artisan serve --host=127.0.0.1 --port=8000`.

## 7. Checklist sebelum go-live

- [ ] Server staging dan DB target benar, akun DB non-root dan APP_DEBUG=false.
- [ ] Dependency dikunci, audit terbaru ditinjau, permission dan TLS diuji.
- [ ] Instalasi kosong serta restore staging diuji; akun awal dikelola operator.
- [ ] Admin / Manager / Kolektor / Pelanggan: autentikasi, pembatasan akses, transaksi, setoran, invoice dan logout lolos.
- [ ] Customer A tidak dapat mengakses invoice/perangkat B; URL tanpa izin menghasilkan 403/404 atau login sesuai konteks.
- [ ] Nomor WA duplikat setelah normalisasi diperiksa; tidak ada data dummy bernomor nyata tanpa izin.
- [ ] Gateway dan OTP diuji hanya dengan nomor berizin. Antrean lama ditinjau dan mode otomatis tidak aktif sebelum disetujui.
- [ ] GenieACS tetap baca-saja; jika tidak siap, tampilkan sebagai tidak tersedia, jangan memberikan akses ubah password WiFi.
- [ ] Backup terenkripsi dan uji restore, alerting, log audit dan pemilik incident response tersedia.
- [ ] Benchmark waktu respons dashboard, pelanggan, pembayaran, invoice, dan perangkat pada server tujuan.
- [ ] Owner menerima keterbatasan WA tidak resmi; keputusan penggunaan real dan alternatif resmi disetujui.
- [ ] Tim IT menandatangani persetujuan cutover. Setelah itu baru nyatakan rilis production.

Referensi resmi: [Laravel deployment](https://laravel.com/php/docs/13.x/deployment), [Laravel configuration](https://laravel.com/php/docs/13.x/configuration).
