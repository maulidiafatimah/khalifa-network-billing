# Backup, restore, dan pemeliharaan

## 1. Yang dicadangkan

| Aset | Keterangan |
|---|---|
| Source code dan lockfile | Git private, catat hash commit/tag |
| MySQL | Dump skema dan data termasuk ledger migrations |
| Environment | .env, APP_KEY melalui backup terenkripsi/secret management |
| Storage privat | PDF invoice, file internal, metadata audit sesuai kebijakan |
| WA session dan ledger | wa-node/.wa-local; sangat sensitif, hanya sesuai izin |
| GenieACS | Backup MongoDB, konfigurasi dan provisioning terpisah jika digunakan |

Simpan backup di luar repository dan web root. Jangan memasukkan dump SQL, PDF, log, QR, token, session maupun .env ke GitHub. Backup di drive yang sama tidak melindungi dari kegagalan drive; buat salinan terenkripsi terpisah. Tentukan retensi dan akses operator.

## 2. Backup database

Contoh Linux/Bash. Ganti nama/path sesuai target yang telah disetujui. Gunakan akun backup dengan hak terbatas yang sesuai, bukan akun root untuk aplikasi. Hentikan penulisan transaksi serta gateway/worker selama snapshot lintas database, PDF dan ledger.

~~~bash
umask 077
mkdir -p "$HOME/khalifa-private-backup"
BACKUP_DIR="$HOME/khalifa-private-backup/$(date +%Y%m%d_%H%M%S)"
mkdir "$BACKUP_DIR" || exit 1
DB_NAME=billing_system

if mysqldump --host=127.0.0.1 --port=3306 --user=billing_backup -p \
  --single-transaction --quick --routines --triggers --events \
  --no-tablespaces --set-gtid-purged=OFF \
  --result-file="$BACKUP_DIR/database.sql" "$DB_NAME"; then
  test -s "$BACKUP_DIR/database.sql" && tail -n 5 "$BACKUP_DIR/database.sql" | grep 'Dump completed' &&
  (cd "$BACKUP_DIR" && sha256sum database.sql > SHA256SUMS)
else
  printf 'Backup gagal; jangan lanjutkan migrasi.\n' >&2
  exit 1
fi
~~~

Password diminta oleh CLI secara interaktif. Opsi routines/events memerlukan hak yang sesuai. Jika ada error, hentikan proses; sekadar file tersedia bukan jaminan backup valid. Catat waktu, versi, sumber, commit dan checksum. Pada Windows gunakan mysqldump.exe dan Get-FileHash -Algorithm SHA256. Jangan meniru konfigurasi root tanpa password dari laptop ke production.

## 3. Restore aman

1. Verifikasi checksum backup dari direktori arsip.

~~~bash
sha256sum -c SHA256SUMS
~~~

2. Buat database target baru yang kosong, dan akun restore yang haknya terbatas pada database tersebut. Periksa dump tidak memiliki directive CREATE DATABASE atau USE yang mengarah ke database asli; tinjau trigger/routine/event dan DEFINER jika ada. Jangan mengimpor dump asing.
3. Import ke staging yang telah diverifikasi, bukan database asli.

~~~bash
mysql --host=127.0.0.1 --port=3306 --user=billing_restore -p \
  billing_system_restore_test < database.sql
~~~

4. Pastikan exit code sukses. Gunakan source code pada commit yang sesuai dan storage privat melalui jalur aman. Pada pemindahan instalasi yang sudah berisi data, pertahankan APP_KEY. Buat environment staging yang tidak mengakses DB asli.
5. Jangan menyalakan worker/gateway dari backup hingga pengaturan auto_send/auto_queue dimatikan dan antrean diperiksa. Data izin dan antrean nyata dapat ikut dipulihkan.
6. Bersihkan config cache staging, konfirmasi SELECT DATABASE(), periksa skema, migration, constraint, index, jumlah pelanggan, akun, penugasan dan transaksi. Bandingkan total nominal pembayaran dan setoran, serta dokumen. Jumlah dan nominal yang sama tidak membuktikan setiap sel data identik.
7. Uji role, login, invoice, riwayat, dan simulasi WA terpisah. Catat keberhasilan dan persetujuan operator sebelum cutover.

## 4. Update dari GitHub

- Gunakan commit/tag yang telah disetujui. Jangan menimpa folder live dengan folder testing atau file backup.
- Lakukan backup dan cek checksum; jadwalkan maintenance bila ada DDL, hentikan penulisan dan worker.
- Uji perubahan code, lockfile, migration, hak akses, PDF, WA, performance di staging. Update dependency terkontrol; gunakan install berdasarkan lockfile.
- Jalankan hanya migration forward yang sudah diuji. Kandidat ini berisi 25 migration. Jangan memakai migrate:fresh, migrate:refresh, migrate:reset, db:wipe atau rollback rekonsiliasi pada data riil.
- Build ulang config/route/view cache, restart layanan, cek status dan antrean sebelum membukanya kembali.
- Jika migration gagal, berhenti. MySQL DDL mungkin sudah ter-commit sebagian. Rollback hanya file tidak otomatis memulihkan database. Perlu rencana pemulihan sumber, skema, data dan transaksi baru sejak backup, dengan persetujuan operator.
- Jika WA berstatus ambigu, cek chat dan ledger; jangan menghapus ledger atau mengulang seluruh pengiriman.

## 5. Monitoring

Pantau storage, database, audit log, error, backup terakhir, WA, dan uji restore berkala. Audit log mencatat metadata HTTP tertentu, bukan bukti bahwa transaksi bisnis berhasil. Lindungi log dan pelanggan; tangani kebocoran rahasia melalui prosedur insiden dan rotasi yang disetujui.
