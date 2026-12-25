# Catatan kandidat rilis

**Versi yang diusulkan:** v1.0.0-rc.1  
**Tanggal:** 25 Desember 2026  
**Distribusi:** Peninjauan tim Khalifa Network melalui repository private. Tag versi belum dibuat otomatis.

## 1. Ringkasan perubahan

- Redesain UI seluruh role, portal mobile, sidebar/profil konsisten, error 403/404 dan loading dengan pesan konfigurabel.
- Paket, pelanggan, titik layanan, kolektor, dan penugasan pelanggan.
- Validasi pengajuan pembayaran oleh Admin sebelum transaksi resmi. Validasi setoran kolektor terpisah.
- Arsip invoice per bulan, PDF, riwayat, dan pelaporan. Invoice WA memuat konteks kanal Admin/Kolektor.
- Reminder sesuai tanggal jatuh tempo, WhatsApp Gateway manual/otomatis, izin testing multi-penerima, deduplikasi, dan OTP.
- Portal pelanggan dengan histori lunas dan PDF milik sendiri.
- GenieACS baca-saja untuk monitoring dan pemetaan. Ubah password WiFi belum diimplementasikan.
- Pagination, query periode, pemuatan sesuai kebutuhan, index DB, autoload dan cache Laravel.
- Pengamanan role, login throttling, limit OTP, header, audit metadata, dan upgrade dependency.
- Rekonsiliasi migration: 25 migration dan 19 tabel, kapasitas kolom diperluas, tanpa data dummy. Upload bukti transfer yang sebelumnya ditunda tidak diaktifkan lagi. Constraint nomor WA tunggal mentah tidak dipaksakan karena pelanggan bisa berbagi nomor; portal menolak pencocokan ambigu.

## 2. Hasil uji lokal yang dilaporkan pengembang

| Pemeriksaan | Hasil |
|---|---|
| Login dan akses Admin/Manager/Kolektor | Lulus pemeriksaan manual lokal |
| Portal OTP dan PDF | Diuji pada nomor testing berizin |
| Pembayaran, validasi dan setoran | Lulus pemeriksaan manual lokal |
| Reminder dan invoice PDF WhatsApp | Berhasil pada nomor uji, termasuk alur kolektor |
| Gateway Node, unit test dan sesi login | Audit saat pengujian 0 temuan; tes gateway/ledger dan login ulang berhasil |
| Composer dependency | Audit saat pengujian 0 advisory; upgrade Laravel 13 berjalan pada laptop |
| Instalasi MySQL dari kosong | 19 tabel / 25 migration tanpa data dummy |
| Rekonsiliasi DB testing dan billing lokal | Jumlah record dan total nominal yang diperiksa tidak berubah |
| Backup/restore | Restore sebelumnya dan pemeriksaan jumlah tabel/record berhasil |
| Optimasi lokal | Lebih responsif menurut pengembang setelah config/route/view cache; belum ada benchmark angka |
| Repository private | Push dan sinkronisasi source dilaporkan berhasil |

Hasil di atas berasal dari laporan pengujian lingkungan pengembang, bukan penilaian keamanan independen, load test komprehensif, atau persetujuan production. Audit dependency merupakan snapshot pada waktu tes, bukan jaminan bebas kerentanan seterusnya.

## 3. Batasan dan pekerjaan lanjutan

1. Server, domain, TLS, akses repository, backup, dan metode deployment ditentukan operator.
2. WA menggunakan library tidak resmi; stabilitas dan akun bebas pembatasan tidak dijamin. Review owner dan penerima, serta pertimbangkan kanal resmi.
3. GenieACS belum tervalidasi pada semua model/perangkat operator. NBI tidak aktif dapat memperlambat request monitoring. Ubah password WiFi tidak tersedia.
4. Portal memerlukan nomor unik setelah normalisasi. Nomor bersama dapat ditolak; selaraskan aturan bisnis sebelum menambah constraint atau mengubah data real.
5. Uji reminder lintas bulan dan jatuh tempo tanggal 1, 29–31 sebelum penggunaan nyata.
6. Upload bukti transfer tidak disertakan. Jangan mengaktifkan proof_path lama hanya untuk menyingkirkan status migration.
7. PDF regenerasi tanpa arsip snapshot dapat menggunakan profil/paket terkini. Informasi historis yang tidak tercatat tidak boleh dianggap tersedia.
8. Performance lokal belum diukur dalam angka latency/throughput. Benchmark pada server tujuan.
9. Failover, multi-host, retensi, sekuriti perimeter, recovery time dan kebijakan akses perlu keputusan operator.
10. Contoh instalasi Linux/Bash belum dijalankan pada server owner; uji terlebih dahulu di staging.

## 4. Serah terima

Pengembang menyerahkan source dan dokumentasi. Operator meninjau source, menyiapkan infrastruktur, memegang kendali kredensial, data resmi, deployment, monitoring dan keputusan go-live. Gunakan akses collaborator yang disetujui atau repository organisasi; jangan memberikan password akun pribadi.

Sebelum rilis stabil v1.0.0, jalankan [checklist INSTALLATION.md](INSTALLATION.md), selesaikan temuan kritis, catat hasil staging dan dapatkan persetujuan operator. Push GitHub tidak sama dengan deployment server. Update berikutnya mengikuti branch/commit, review dan backup yang terkontrol.
