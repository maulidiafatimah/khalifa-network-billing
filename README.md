# Khalifa Network — Sistem Billing dan Portal Pelanggan

**Status:** Release Candidate (usulan versi `v1.0.0-rc.1`) · 25 Desember 2026  
**Distribusi:** Repository private untuk peninjauan dan deployment oleh pihak Khalifa Network.

Sistem berbasis web untuk membantu administrasi tagihan internet, pembayaran, koordinasi kolektor/mitra, pelaporan pemasukan, notifikasi WhatsApp, dan layanan mandiri pelanggan. Portal pelanggan didesain untuk penggunaan melalui perangkat mobile maupun desktop.

> Ini merupakan kandidat serah terima source code, bukan pernyataan bahwa sistem telah online atau telah disetujui untuk penggunaan pelanggan sungguhan. Deployment, pengujian server tujuan, dan keputusan go-live dilakukan oleh pihak Khalifa Network.

## Fitur dan status

| Modul | Status kandidat |
|---|---|
| Dashboard, billing, paket internet, pelanggan, titik layanan | Diimplementasikan, diuji secara lokal |
| Pembayaran admin, validasi pembayaran kolektor, setoran mitra | Diimplementasikan, diuji secara lokal |
| Arsip invoice per bulan, PDF, riwayat dan pelaporan | Diimplementasikan, diuji secara lokal |
| Hak akses Admin, Manager, Kolektor dan Pelanggan | Diimplementasikan, diuji secara lokal |
| Portal pelanggan: OTP WhatsApp, tagihan, riwayat, akun, PDF | Diimplementasikan, login diuji dengan nomor berizin |
| Reminder WhatsApp dan PDF invoice setelah pembayaran | Berfungsi pada pengujian lokal; gateway tidak resmi, persetujuan go-live masih diperlukan |
| GenieACS: monitoring, pemetaan, informasi perangkat | Integrasi baca-saja; perlu koneksi dan validasi dengan perangkat operator |
| Penggantian password WiFi dari portal | Belum diimplementasikan |
| UI error 403/404, loading, optimasi query dan index | Diimplementasikan, diuji secara lokal |

## Teknologi

| Komponen | Versi lingkungan yang dilaporkan berhasil diuji |
|---|---|
| Laravel / PHP | 13.49.0 / 8.3.30 |
| Composer | 2.9.5 |
| Database | MySQL 8.4.3, utf8mb4_unicode_ci |
| Node.js / npm | 22.24.0 / 10.9.9 |
| Gateway WA | whatsapp-web.js 1.34.8 dengan override Puppeteer 26.3.0 |
| Tampilan | Blade, CSS, JavaScript, aset di public/khalifa |
| Dokumen | Dompdf, Laravel Excel |
| Lingkungan pengembangan | Laragon Windows; GenieACS opsional melalui WSL |

Versi di atas merupakan hasil lingkungan uji, bukan jaminan kompatibilitas setiap server. Gunakan `composer.lock` dan `wa-node/package-lock.json`, serta verifikasi persyaratan platform yang sebenarnya sebelum menginstal.

## Arsitektur ringkas

```text
Browser pengguna (HTTPS)
        |
    Laravel (public/)
        |
        +-- MySQL: pelanggan, tagihan, transaksi, akun, izin dan antrean
        +-- Penyimpanan privat: PDF invoice, log, file internal
        +-- Worker Laravel: wa:dispatch --watch
                    |
                    +-- Node.js WA Gateway (127.0.0.1:3210)
        +-- GenieACS NBI baca-saja (127.0.0.1:7557; opsional)
```

## Role pengguna

- **Admin:** pengelolaan data master, pembayaran, validasi kolektor dan setoran, pengguna, pengaturan, serta notifikasi.
- **Manager:** monitoring dan laporan; akses mutasi data admin tidak diberikan.
- **Kolektor:** mengajukan pembayaran pelanggan yang ditugaskan, melihat riwayat, dan mengajukan setoran.
- **Pelanggan:** login melalui nomor WhatsApp terdaftar dan OTP, melihat tagihan, riwayat pembayaran, PDF miliknya, profil, dan informasi perangkat bila sudah dipetakan.

## Dokumentasi

| Dokumen | Tujuan |
|---|---|
| [Instalasi & deployment](docs/INSTALLATION.md) | Menyiapkan server, dependency, database, akun pertama, dan checklist go-live |
| [Panduan pengguna](docs/USER_GUIDE.md) | Alur kerja setiap role |
| [WhatsApp Gateway](docs/WHATSAPP_GATEWAY.md) | Setup, mode testing, worker, izin, dan pemecahan masalah |
| [Backup & restore](docs/BACKUP_RESTORE.md) | Pencadangan, verifikasi, pemulihan, dan update |
| [Release notes](docs/RELEASE_NOTES.md) | Hasil pengujian, batasan, dan tahapan serah terima |

## Struktur repository

```text
app/                    Controller, model, middleware, service, worker
bootstrap/              Bootstrap Laravel
config/                 Konfigurasi aplikasi dan integrasi
database/migrations/    Riwayat perubahan skema
database/seeders/       Tanpa akun atau data dummy bawaan production
public/                 Satu-satunya web root; aset UI
resources/views/        Blade template dan layout
routes/                 Route staf dan portal
storage/                Direktori runtime; isi privat tidak dikirim lewat Git
tests/                  Pengujian kode
wa-node/                Gateway Node.js, lockfile, dan tes
docs/                   Dokumentasi ini
.env.example            Template environment tanpa rahasia
```

## Keamanan dan distribusi source

Repository harus tetap private dan akses diberikan hanya kepada personel berwenang. Jangan commit `.env`, token WA, APP_KEY, nomor pelanggan, dump SQL, session browser WA, PDF invoice privat, log, vendor, node_modules, ataupun file cache konfigurasi. Data operasional dipindahkan melalui prosedur backup yang terpisah dan disetujui operator.

Role, keamanan aplikasi dan dependency telah melalui pengujian lokal; ini bukan sertifikasi keamanan atau hasil penetration test independen. Pihak Khalifa Network menentukan konfigurasi server, domain, kredensial, kebijakan retensi, akses repository, dan izin peluncuran.

