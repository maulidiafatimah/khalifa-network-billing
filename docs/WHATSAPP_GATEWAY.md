# WhatsApp Gateway

## Status dan ruang lingkup

Gateway menggunakan whatsapp-web.js dan browser headless Puppeteer. Ini bukan API resmi WhatsApp; akun dapat dibatasi dan keandalan tidak dijamin. Pengujian dilakukan dengan nomor khusus dan penerima yang menyetujui pengiriman. Tim Khalifa perlu menilai penggunaan WhatsApp Business Platform resmi sebelum mengandalkan sistem untuk layanan real.

Fungsi yang tersedia: reminder belum lunas, pesan hari H yang berbeda, PDF invoice Admin/Kolektor setelah pembayaran resmi, OTP portal, pengiriman manual, antrean, status, deduplikasi dan izin penerima.

## 1. Persiapan Node.js

Versi uji yang dilaporkan: Node.js 22.24.0, npm 10.9.9, whatsapp-web.js 1.34.8 dan override Puppeteer 26.3.0. Cocokkan dengan wa-node/package.json dan package-lock.json. Override major Puppeteer adalah penyesuaian khusus yang perlu pengujian ulang setelah upgrade. Audit nol temuan tidak menjamin kompatibilitas atau keamanan absolut.

Dari root Laravel:

~~~bash
cd wa-node
node -v
npm -v
npm audit --package-lock-only
npm ci
npm test
npm audit
~~~

Instal kebutuhan OS Chromium sesuai Puppeteer. Jalankan browser sebagai akun non-root; pertahankan sandbox browser. Jangan menggunakan npm audit fix --force tanpa review.

## 2. Konfigurasi privat

Edit file .env root Laravel:

~~~dotenv
WA_GATEWAY_TOKEN=
WA_GATEWAY_PORT=3210
WA_TEST_MODE=true
WA_TEST_PHONE=
~~~

- Token harus berupa 64 karakter heksadesimal acak. Operator dapat membuatnya dengan generator kriptografis, misalnya openssl rand -hex 32 di terminal privat, lalu memasukkannya ke .env. Jangan membagikan atau commit token.
- Node membaca .env parent; gunakan token yang sama dengan Laravel. Port default 3210, bind 127.0.0.1. Jangan expose port ini, QR, atau session/ledger wa-node/.wa-local.
- WA_TEST_PHONE merupakan pengaturan lama. Untuk mode multi-penerima, izin testing dipilih melalui dashboard Admin.
- Jangan menonaktifkan mode testing untuk memperbaiki masalah pengujian. Setelah perubahan environment, buat ulang cache konfigurasi dan restart proses yang relevan secara terkendali.

## 3. Memulai proses

Pastikan database aktif. **Sebelum menyalakan worker**, masuk ke pengaturan WA sebagai Admin, matikan pengiriman otomatis dan pembuatan antrean terjadwal. Apabila memulihkan DB lama, periksa seluruh antrean dan izin terlebih dahulu karena pengaturan aktif dapat ikut dipulihkan.

Terminal A (hanya pengembangan lokal):

~~~bash
php artisan serve --host=127.0.0.1 --port=8000
~~~

Terminal B (root Laravel):

~~~bash
cd wa-node
npm start
~~~

Gunakan npm.cmd start di Windows jika skrip npm diblokir PowerShell. Admin membuka Perangkat > WhatsApp Gateway (route /whatsapp-gateway). Scan QR dari perangkat tertaut akun WA yang disetujui operator. QR rahasia; jangan mengirimnya ke pihak lain. Tunggu status Ready.

Terminal C (root Laravel, setelah antrean diperiksa):

~~~bash
php artisan wa:dispatch --watch
~~~

Worker khusus WA membaca antrean database sendiri; tidak membutuhkan queue:work standar untuk fungsi yang sama. Worker dapat menyiapkan reminder paling sering sekitar lima menit setelah pukul 08.00 WIB jika auto_queue aktif. Perintah php artisan wa:prepare-reminders hanya menyiapkan antrean jika pengaturan mengizinkan.

Untuk server production, gunakan web server production serta service manager (misalnya systemd) untuk Node dan worker Laravel. Gunakan akun non-root, working directory tepat, storage persisten privat, log terkontrol dan restart policy. Jangan menjalankan beberapa instance untuk session/antrean yang sama.

## 4. Uji penerima berizin

1. Tambahkan pelanggan testing dengan nomor yang benar. Hindari data dummy bernomor nyata tanpa izin.
2. Pada Pelanggan Penerima Notifikasi, cari nama pelanggan.
3. Aktifkan izin reminder setelah persetujuan penerima.
4. Aktifkan izin invoice jika penerima juga menyetujui PDF.
5. Aktifkan izin testing untuk setiap nomor persis yang dikonfirmasi. Jika nomor berubah, konfirmasi ulang.
6. Periksa koneksi, pengaturan, antrean lama, periode tagihan dan pengiriman sebelumnya.
7. Uji manual terlebih dahulu. Otomatis hanya diaktifkan untuk uji yang disetujui setelah semua kondisi terpenuhi.

OTP juga memerlukan identitas pelanggan yang valid dan aturan izin testing yang sesuai. Nomor yang sama setelah normalisasi tidak boleh dipilih secara ambigu. Jangan mem-bypass verifikasi untuk mengatasi OTP gagal.

## 5. Reminder dan invoice

| Jenis | Pemicu |
|---|---|
| Reminder | Pelanggan belum bayar dan sesuai offset hari yang dipilih Admin |
| Jatuh tempo | Hari H dan pelanggan masih memenuhi syarat |
| Invoice Admin | Pembayaran langsung resmi Lunas |
| Invoice Kolektor | Pengajuan disetujui Admin menjadi transaksi resmi |
| OTP | Permintaan login pelanggan valid |

Reminder memakai jadwal global dan periode berjalan. Periksa antrean ketika jatuh tempo berubah. Uji akhir/lintas bulan dan tanggal 1, 29, 30, 31 sebelum produksi. Jangan menghapus transaksi nyata atau membuka izin hanya untuk mengulang tes.

Invoice otomatis membutuhkan pengaturan siapkan invoice, pengiriman otomatis, izin invoice pelanggan, transaksi resmi dan koneksi gateway. Invoice Kolektor memuat identitas mitra, pembayaran asli dan persetujuan yang tercatat. PDF disimpan privat di storage/app/private/wa-invoices sesuai periode. Jangan mengekspos direktori ini.

Kunci deduplikasi dan ledger membantu mencegah pengiriman ganda. Status terkirim berarti gateway mendapat ID pesan dari library, bukan bahwa penerima pasti membaca pesan. Jarak minimum upaya pengiriman saat audit adalah 20 detik; bukan jaminan bebas pembatasan akun.

## 6. Troubleshooting

| Gejala | Tindakan |
|---|---|
| Gateway tidak terhubung | Periksa Node, versi, token, port, browser dan session |
| QR/session bermasalah | Cek log aman, restart terkontrol, tautkan ulang jika diminta |
| Worker offline | Periksa wa:dispatch --watch, lock dan restart policy |
| OTP tidak masuk | Periksa nomor, duplikasi normalisasi, izin testing, gateway dan batas percobaan |
| Invoice belum terkirim | Cek Lunas, izin invoice, auto_invoice, auto_send, gateway dan antrean |
| Reminder tidak muncul | Cek auto_queue, pilihan hari, waktu WIB, jatuh tempo dan worker |
| Pengiriman tidak pasti | Periksa chat/ledger sebelum upaya ulang. Jangan hapus ledger atau resubmit sembarangan |
| PDF gagal | Cek Dompdf, storage, ukuran dan izin; jangan menjadikan storage privat public |

Sebelum penggunaan real, review kebijakan WhatsApp resmi, persetujuan penerima/owner, audit, dan uji server. Pertimbangkan migrasi ke kanal resmi bila keandalan menjadi syarat bisnis.

Referensi: [whatsapp-web.js dan disclaimer](https://docs.wwebjs.dev/), [Puppeteer](https://pptr.dev/).
