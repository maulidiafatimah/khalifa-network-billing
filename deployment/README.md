# Integrasi layanan WA dan restore — calon RC3

Contoh Dockerfile dan Compose ini **belum disesuaikan dengan deployment owner**.
Jangan jalankan begitu saja atau mengganti Compose produksi. Minta Dockerfile/Compose,
nama service, lokasi volume, jenis DB dan reverse proxy dari operator (tanpa token,
password, APP_KEY atau dump data).

## Satu kali konfigurasi server

1. Backup database, APP_KEY/secrets dan storage secara terpisah. Uji di staging.
2. Build image Laravel dari kode RC3; jalankan migration baru
   `2026_12_28_000101_create_khalifa_restore_gate.php` setelah backup.
   Fresh install tetap mengikuti migration normal.
3. Semua replika Laravel, worker WA, dan penulis data lain harus memakai versi
   patch yang sama. Hentikan replika versi lama sebelum mengaktifkan restore.
   Restore web hanya mendukung MySQL 8 dengan primary tunggal, InnoDB,
   sesi database dan storage privat persisten. Tidak boleh ada penulis eksternal
   (termasuk cron/queue worker tidak terlindungi atau akses tulis DB langsung)
   saat restore. Tidak perlu worker scheduler WA kedua: `wa:dispatch --watch`
   sudah menyiapkan reminder, rekonsiliasi dan dispatch.
4. Sesuaikan template Compose dengan nama image, workdir, network, volume,
   env dan entrypoint owner. Pastikan hanya satu replika wa-node dan worker.
   App, DB dan WA dapat berkomunikasi melalui jaringan privat; WA memerlukan
   akses internet keluar. Jangan publish port 3210 atau mount Docker socket.
5. Laravel web dan worker memakai konfigurasi DB dan APP_KEY yang sama,
   `SESSION_DRIVER=database`, `KHALIFA_ALLOW_WEB_RESTORE=true`,
   `WA_GATEWAY_URL=http://wa-node:3210`, token 64 hex yang sama dengan gateway,
   serta mode testing yang sama. Token jangan dimasukkan Git. Cache config
   dibangun sesudah env final, jangan mengandalkan cache dari image dev.
   Gateway bisa tetap menggunakan bind localhost pada instalasi Windows.
6. Pertahankan volume penuh data gateway (session DAN receipts). Jangan
   menghapus volume ketika memperbarui image. Browser Chromium harus dapat
   memakai sandbox dengan kebijakan host/isolasi yang disetujui operator.
   Jangan menambahkan --no-sandbox, privileged atau akses Docker socket
   hanya untuk mengatasi kegagalan startup. Uji startup sebenarnya terlebih
   dahulu (lihat https://pptr.dev/guides/docker).
7. Pastikan web dan proxy mendukung upload .knbackup maksimum 16 MiB
   (post_max_size lebih besar, misalnya 24M; batas proxy juga cukup besar).
   Waktu respons restore harus memadai; jangan otomatis retry POST restore.
8. Setelah deployment, verifikasi QR pada sesi baru, Ready pada sesi lama,
   worker heartbeat, kirim reminder, invoice PDF dan OTP ke nomor berizin.
   Lakukan restore uji dengan dua sesi browser dan worker aktif. Verifikasi
   jumlah/nominal data dan WA dinonaktifkan. Pengiriman tidak bisa di-undo
   jika benar-benar sudah terkirim sebelum restore.

## Operasional harian

Owner login Admin > WhatsApp Gateway, pindai QR saat belum tertaut.
Tidak ada logout berkala; putus sambung dicoba otomatis. Jika ingin mengganti
akun, klik Putuskan Koneksi pada panel, konfirmasi password Admin, dan tunggu QR baru. Auto-send akan nonaktif; tinjau akun dan penerima sebelum mengaktifkannya. Jika logout belum terkonfirmasi, periksa Perangkat tertaut di ponsel. Jadwal hanya menyiapkan antrean bila diaktifkan, worker hanya memproses bila layanan tersedia.
Setelah Ready: atur jatuh tempo, H-2/H-1/H, izin pelanggan, antrean otomatis,
auto-send, invoice otomatis. Jangan mengaktifkan izin massal tanpa persetujuan.

Admin > Pengaturan > Backup dan Restore Database: unduh backup, simpan privat;
unggah backup, masukkan password, periksa isi, ketik RESTORE, konfirmasi.
Restore mengganti database bisnis, bukan menggabungkan data. Memerlukan file
dari database, APP_KEY dan struktur yang sama, serta akun admin yang sama
dengan password yang cocok. Jika gateway dikonfigurasi tetapi tidak dapat
dijangkau atau masih mengirim, restore ditolak; coba saat siap. Backup
pemulihan dibuat di storage/app/private/khalifa-backups sebelum transaksi.
Semua pengguna login ulang. Izin WA dan auto-send mati, antrean belum pasti
dibatalkan; Admin perlu review sebelum menghidupkan lagi. Session WhatsApp
di volume Node tidak dihapus. Data file/PDF, APP_KEY, konfigurasi, gateway
receipts, volume dan file server tidak ikut backup web. Backup server penuh
tetap diperlukan. Simpan cadangan terenkripsi di lokasi terpisah.

DB lock menambah satu koneksi/query pada setiap request web dan tick worker.
Uji dampaknya pada MySQL serta kapasitas pool sebelum produksi.
Jika terjadi gangguan, gunakan backup server dan operator. Tidak ada jaminan
restore web mengatasi kegagalan disk, proses eksternal, atau server down.

Referensi: https://dev.mysql.com/doc/refman/8.4/en/innodb-locking-reads.html
