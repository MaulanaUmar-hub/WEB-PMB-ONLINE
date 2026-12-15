#!/usr/bin/env bash
# =====================================================================
# PMB Online UNH · 07_backup.sh  (MySQL 8 · v1.1, konversi dari pg_dump)
# Backup database ke file .sql.gz (mysqldump, terkompresi) + 2 file pendamping:
#   .sha256    checksum (utuh/tidak rusak)
#   .manifest  jumlah baris SEMUA tabel pada saat backup (pembanding uji restore)
# Dump memakai --single-transaction (snapshot konsisten InnoDB, tanpa mengunci tabel)
# dan --skip-extended-insert (satu baris data = satu perintah INSERT). Manifest dihitung
# dari ISI FILE DUMP ITU SENDIRI, jadi angkanya pasti cocok dengan dump walau aplikasi
# sedang menulis data saat backup berjalan.
# Dump memuat tabel, view, prosedur (--routines), trigger, dan event.
# Disusun oleh: Bunga Olivia (Database Officer) · Direview oleh: [isi nama]
#
# Pakai   : DB_NAME=pmb_unh ./07_backup.sh
# Login   : DB_USER (default root); kata sandi LEWAT env MYSQL_PWD atau file ~/.my.cnf
#           ([client] user=..., password=...), jangan ditulis di baris perintah.
#           DB_HOST/DB_PORT diisi bila server tidak di soket lokal.
# Terjadwal (cron, tiap hari 02:00):
#   0 2 * * * DB_NAME=pmb_unh BACKUP_DIR=/opt/pmb/backup /opt/pmb/07_backup.sh >> /var/log/pmb_backup.log 2>&1
# =====================================================================
set -euo pipefail

DB_NAME="${DB_NAME:-pmb_unh}"
DB_USER="${DB_USER:-root}"
DB_HOST="${DB_HOST:-}"
DB_PORT="${DB_PORT:-}"
BACKUP_DIR="${BACKUP_DIR:-./backup}"
RETENSI_HARI="${RETENSI_HARI:-14}"

KONEKSI=(-u "$DB_USER")
[ -z "$DB_HOST" ] || KONEKSI+=(-h "$DB_HOST")
[ -z "$DB_PORT" ] || KONEKSI+=(-P "$DB_PORT")

mkdir -p "$BACKUP_DIR"
BACKUP_DIR="$(cd "$BACKUP_DIR" && pwd)"            # path absolut
NAMA="${DB_NAME}_$(date +%Y%m%d_%H%M%S)"
FILE="$BACKUP_DIR/$NAMA.sql.gz"
MANIFEST="$BACKUP_DIR/$NAMA.manifest"
trap 'rc=$?; [ $rc -eq 0 ] || rm -f "$FILE" "$MANIFEST" "$FILE.sha256"' EXIT

mysqldump "${KONEKSI[@]}" \
  --single-transaction --routines --triggers --events \
  --no-tablespaces --skip-extended-insert --set-gtid-purged=OFF \
  --default-character-set=utf8mb4 "$DB_NAME" | gzip -c > "$FILE"

gzip -t "$FILE"                                        # cek file backup terbaca

# Manifest: nama_tabel|jumlah_baris, dihitung dari file dump (tabel tanpa baris = 0; view tidak ikut)
gzip -dc "$FILE" | awk '
  /^CREATE TABLE `/ { match($0, /`[^`]+`/); t = substr($0, RSTART+1, RLENGTH-2); ada[t] = 1; n[t] += 0 }
  /^INSERT INTO `/  { match($0, /`[^`]+`/); t = substr($0, RSTART+1, RLENGTH-2); n[t]++ }
  END { for (t in ada) print t "|" n[t] }' | sort > "$MANIFEST"

[ -s "$MANIFEST" ] || { echo "GAGAL: manifest kosong"; exit 1; }
( cd "$BACKUP_DIR" && sha256sum "$NAMA.sql.gz" > "$NAMA.sql.gz.sha256" )   # nama relatif: aman dipindah

# hapus backup (dan pendampingnya) yang lebih tua dari RETENSI_HARI
find "$BACKUP_DIR" -type f -name "${DB_NAME}_*" -mtime +"$RETENSI_HARI" -delete

echo "[$(date '+%F %T')] BACKUP OK: $FILE ($(du -h "$FILE" | cut -f1), $(wc -l < "$MANIFEST") tabel di manifest)"
