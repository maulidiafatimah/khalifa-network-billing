# WhatsApp Gateway: optimasi permintaan dashboard

## Perubahan
- Status koneksi dan jatuh tempo global dikembalikan via satu endpoint Admin
  yang tetap terautentikasi, tanpa cache QR / informasi pelanggan.
- Saat `Ready`, satu polling setiap 20 detik; saat membuka sesi/QR/logout,
  setiap 4 detik; ketika terjadi gangguan, setiap 15 detik. Tidak ada polling
  interval ketika tab tidak terlihat. Periksa Koneksi dan fokus tab memperbarui
  langsung. Polling tidak menumpuk, dan dijeda selama POST logout.
- Batas koneksi untuk status panel: connect 1 detik, total 2 detik. Batas waktu
  worker, pengiriman PDF, OTP, restore, dan logout tidak berubah.
- Daftar pelanggan/antrean tetap dipaginasi, mengambil kolom yang digunakan
  dan satu query izin untuk kedua halaman. Indeks urutan ditambahkan.
- Worker tetap memeriksa pengiriman setiap 5 detik. Heartbeat ditulis setiap
  15 detik; status online tetap menggunakan ambang 125 detik.
- Jeda pengiriman 20 detik, izin testing, antrean otomatis, validasi,
  ledger receipt, semua template pesan, dan restore gate tetap dipertahankan.
- Mode headless normal tidak berubah dan sesi/receipts tidak dihapus.

## Deployment dan pengukuran
Upgrade semua komponen dengan commit yang sama. Setelah backup dan maintenance,
jalankan migration `2026_12_28_000101_create_khalifa_restore_gate.php` jika
belum terpasang, lalu `2026_12_29_000102_add_whatsapp_list_indexes.php`.
Indeks tidak menghapus atau mengubah record, tetapi dapat memerlukan waktu
dan resource pada database besar. Lihat dokumentasi deployment utama.

Pengurangan teoritis polling saat Ready: 15+12=27 menjadi 3 request/menit
(sekitar 89%), di luar request awal dan interaksi. Ini bukan ukuran TTFB
atau jaminan waktu loading. Bandingkan Network browser pada kondisi yang
sama, ukur halaman awal, penyimpanan izin, filter, dan status Node.
Untuk server release gunakan web server produksi sesuai lingkungan owner;
`artisan serve` hanya untuk pengujian lokal.
