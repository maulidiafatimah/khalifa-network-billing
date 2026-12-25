# Panduan pengguna Khalifa Network

## 1. Login

Staf menggunakan username dan password pada `/login`. Pelanggan menggunakan nomor WhatsApp terdaftar pada `/portal/login` dan kode OTP. Pelanggan tidak menggunakan akun staf untuk login.

Akses menu mengikuti role dan diperiksa pada server. Jangan berbagi akun antar pengguna. Jika mendapat 403, periksa kewenangan akun dengan Admin; 404 dapat berarti halaman tidak tersedia atau dokumen tidak boleh diungkap.

## 2. Admin

### Persiapan data

1. Buka Pengaturan Sistem: isi nama usaha, tanggal jatuh tempo global, dan pesan loading.
2. Buat paket internet dengan nama, kecepatan dan harga yang benar.
3. Buat titik layanan.
4. Tambahkan pelanggan, paket, alamat, nomor WhatsApp, status dan titik layanan. Gunakan nomor asli hanya sesuai izin. Nomor yang sama setelah normalisasi dapat membuat login OTP ambigu; perbaiki data sebelum digunakan.
5. Buat akun Manager atau Kolektor sesuai peran. Akun Kolektor dibuat melalui Kolektor & Mitra agar warung dan titik layanan ikut tercatat.
6. Pada Kolektor & Mitra, pilih Atur Pelanggan; cari dan centang pelanggan dari titik layanan yang sama, kemudian simpan penugasan.

### Pembayaran langsung

1. Buka menu Pembayaran.
2. Pilih pelanggan yang belum lunas pada periode berjalan.
3. Periksa nominal dan metode pembayaran.
4. Simpan. Pembayaran yang berhasil tercatat menjadi transaksi resmi Lunas.
5. Lihat Riwayat atau Invoice untuk memeriksa transaksi dan PDF. Jika izin notifikasi dan pengaturan otomatis aktif, invoice WA masuk antrean. Jangan mengirim ulang tanpa memeriksa status antrean.

### Validasi pembayaran kolektor

1. Buka Pembayaran > Validasi Kolektor; periksa jumlah pengajuan yang menunggu.
2. Cocokkan pelanggan, periode, nominal, tanggal/jam, nama Kolektor dan warung.
3. Setujui jika sesuai; transaksi resmi masuk riwayat dan invoice dapat dibuat. Jika tidak sesuai, minta koreksi atau batalkan sesuai pilihan aplikasi.
4. Pengajuan yang masih menunggu atau perlu koreksi belum merupakan transaksi lunas.
5. Daftar pelanggan yang bisa dibayar memperhitungkan transaksi resmi dan pengajuan yang masih berjalan; jika status berubah, muat ulang dan periksa hasil server.

### Setoran kolektor

1. Buka Pembayaran > Setoran.
2. Periksa daftar pembayaran yang disertakan, nominal total, waktu setoran, dan identitas mitra.
3. Cocokkan dengan dana yang benar-benar diterima.
4. Setujui atau tolak setoran.
5. Validasi setoran berbeda dari validasi pembayaran pelanggan. Jangan memasukkan setoran sebagai pembayaran pelanggan kedua kalinya.

### Invoice, riwayat dan pelaporan

- Invoice dikelompokkan berdasarkan periode. Buka tahun/bulan yang diinginkan, cari pelanggan dan lihat PDF transaksi.
- Riwayat pembayaran memperlihatkan transaksi resmi serta informasi metode/waktu yang tercatat.
- Pelaporan digunakan untuk monitoring pemasukan periode tertentu. Periksa filter sebelum membaca total.
- Data transaksi lama yang tidak memiliki informasi waktu/metode atau snapshot historis lengkap tidak boleh dianggap mempunyai informasi yang tidak tercatat.
- PDF historis WA yang tersimpan digunakan bila tersedia; PDF yang diregenerasi dapat memakai informasi profil/paket saat ini. Jangan anggap regenerasi identik dengan dokumen historis.

### WhatsApp Gateway dan perangkat

- Pengaturan WA mencakup reminder, invoice, pengiriman manual dan otomatis beserta antrean. Lihat [panduan gateway](WHATSAPP_GATEWAY.md) sebelum mengaktifkan pengiriman.
- Monitoring perangkat melalui GenieACS dapat menampilkan informasi koneksi/perangkat bila NBI dapat dijangkau. Pemetaan perangkat dilakukan Admin dengan memverifikasi pelanggan dan identitas perangkat.
- Penggantian password WiFi dari portal belum tersedia dalam kandidat ini.

## 3. Manager

Login sebagai Manager untuk melihat dashboard, data pelanggan (monitoring), billing, invoice, riwayat pembayaran, pelaporan, dan monitoring perangkat yang diizinkan. Manager tidak menjalankan pengaturan data master, input pembayaran admin, validasi kolektor atau perubahan akun admin. Hak akses aktual dikendalikan middleware dan route; uji akses langsung saat penerimaan.

## 4. Kolektor/Mitra

1. Login menggunakan akun Kolektor yang telah dibuat Admin.
2. Pada Pembayaran, cari pelanggan dalam cakupan penugasan yang belum lunas dan belum memiliki pengajuan aktif yang menahan pembayaran.
3. Periksa nominal dan simpan pengajuan. Identitas akun Kolektor dan warung dicatat dari sistem.
4. Lihat status di Riwayat. Jika Admin meminta koreksi, ikuti aksi koreksi yang tersedia; jangan membuat transaksi ganda.
5. Setelah pembayaran disetujui, bukti/struk yang memenuhi syarat dapat dilihat. Invoice pelanggan dikirim hanya setelah transaksi resmi dan sesuai pengaturan/izin.
6. Pada Setoran, pilih pembayaran resmi yang memenuhi syarat dan belum disertakan pada setoran aktif; masukkan catatan bila perlu.
7. Setelah uang diserahkan ke admin, ajukan dan pantau validasi. Koreksi/penolakan tidak boleh diselesaikan dengan menghapus riwayat.

| Status pembayaran kolektor | Makna |
|---|---|
| Pending | Menunggu pemeriksaan Admin |
| Correction | Perlu tindakan/koreksi |
| Approved | Disetujui Admin; menghasilkan transaksi resmi |
| Cancelled | Pengajuan tidak disetujui atau dibatalkan sesuai alur yang tersedia |

Setoran mempunyai status Pending, Approved, dan Rejected; jangan disamakan dengan status pembayaran pelanggan.

## 5. Pelanggan

1. Buka halaman `/portal/login` dari browser HP.
2. Masukkan nomor WhatsApp yang telah didaftarkan oleh Admin.
3. Minta kode OTP, lalu masukkan kode yang benar. OTP memiliki masa berlaku dan batas percobaan. Jangan membagikan kode kepada siapa pun.
4. **Beranda:** lihat paket, tagihan bulan berjalan, jatuh tempo, dan status pembayaran.
5. **Riwayat:** pilih periode dan buka/unduh invoice PDF transaksi milik sendiri yang sudah lunas.
6. **Perangkat:** lihat informasi perangkat yang sudah dipetakan jika koneksi GenieACS tersedia. Tidak ada fungsi ubah password WiFi di kandidat ini.
7. **Akun:** periksa profil dan logout. Perubahan data pelanggan ditangani Admin.

Apabila OTP tidak diterima, hubungi Admin. Periksa nomor terdaftar, izin penerima pada mode testing, dan koneksi gateway. Jangan mencentang akun pelanggan lain atau mem-bypass verifikasi agar bisa login.

## 6. Hal yang perlu dicatat

- Invoice adalah bukti resmi pembayaran tercatat, bukan bukti fisik penyerahan uang setoran kepada admin.
- Reminder belum lunas dan invoice lunas merupakan pesan yang berbeda.
- Pengiriman PDF WA tidak wajib untuk membuka invoice sendiri dari portal.
- Koreksi/hapus transaksi hanya dilakukan oleh personel berwenang mengikuti prosedur dan audit; jangan menghapus transaksi nyata untuk keperluan testing.
- Data pelanggan, bukti pembayaran, serta informasi WA bersifat privat. Gunakan data sintetis/berizin dalam demonstrasi.
