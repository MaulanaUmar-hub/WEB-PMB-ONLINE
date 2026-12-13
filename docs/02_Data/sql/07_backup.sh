#!/usr/bin/env bash
# =====================================================================
# PMB Online UNH · 07_backup.sh
# Backup database ke file .dump (format custom, terkompresi) + 2 file pendamping:
#   .sha256    checksum (utuh/tidak rusak)
#   .manifest  jumlah baris SEMUA tabel pada saat backup (pembanding uji restore)
# Dump dan manifest diambil dari SNAPSHOT YANG SAMA, jadi angkanya pasti cocok
# walau aplikasi sedang menulis data saat backup berjalan.
# Disusun oleh: Bunga Olivia (Database Officer) · Direview oleh: [isi nama]
# Pakai   : DB_NAME=web-pmb-online ./07_backup.sh
# Terjadwal (cron, tiap hari 02:00):
#   0 2 * * * DB_NAME=pmb_unh BACKUP_DIR=/opt/pmb/backup /opt/pmb/07_backup.sh >> /var/log/pmb_backup.log 2>&1
# =====================================================================
set -euo pipefail

DB_NAME="${DB_NAME:-pmb_unh}"
DB_USER="${DB_USER:-postgres}"
BACKUP_DIR="${BACKUP_DIR:-./backup}"
RETENSI_HARI="${RETENSI_HARI:-14}"

mkdir -p "$BACKUP_DIR"
BACKUP_DIR="$(cd "$BACKUP_DIR" && pwd)"            # path absolut
NAMA="${DB_NAME}_$(date +%Y%m%d_%H%M%S)"
FILE="$BACKUP_DIR/$NAMA.dump"
MANIFEST="$BACKUP_DIR/$NAMA.manifest"

# Satu sesi psql membuka snapshot; pg_dump memakai snapshot itu; hitung baris di sesi yang sama.
coproc PSQL { psql -X -q -tA -U "$DB_USER" -d "$DB_NAME" -v ON_ERROR_STOP=1 2>&1; }
trap '[ -z "${PSQL_PID:-}" ] || kill "$PSQL_PID" 2>/dev/null || true' EXIT

echo "BEGIN ISOLATION LEVEL REPEATABLE READ;" >&"${PSQL[1]}"
echo "SELECT 'SNAP|' || pg_export_snapshot();" >&"${PSQL[1]}"
SNAP=""
while IFS= read -r baris <&"${PSQL[0]}"; do
  case "$baris" in SNAP\|*) SNAP="${baris#SNAP|}"; break;; esac
done
[ -n "$SNAP" ] || { echo "GAGAL membuka snapshot"; exit 1; }

pg_dump -U "$DB_USER" -d "$DB_NAME" -Fc --snapshot="$SNAP" -f "$FILE"

cat >&"${PSQL[1]}" <<'SQL'
SELECT 'ROW|' || table_name || '|' ||
       (xpath('/row/c/text()', query_to_xml(format('SELECT count(*) AS c FROM %I.%I', table_schema, table_name), false, true, '')))[1]::text
FROM information_schema.tables
WHERE table_schema = 'public' AND table_type = 'BASE TABLE'
ORDER BY table_name;
SELECT 'ROW|END';
COMMIT;
SQL
: > "$MANIFEST"
while IFS= read -r baris <&"${PSQL[0]}"; do
  case "$baris" in
    ROW\|END) break;;
    ROW\|*)   echo "${baris#ROW|}" >> "$MANIFEST";;
    ERROR*)   echo "GAGAL: $baris"; exit 1;;
  esac
done
echo '\q' >&"${PSQL[1]}" || true

[ -s "$MANIFEST" ] || { echo "GAGAL: manifest kosong"; exit 1; }
pg_restore -l "$FILE" > /dev/null                      # cek file backup terbaca
( cd "$BACKUP_DIR" && sha256sum "$NAMA.dump" > "$NAMA.dump.sha256" )   # nama relatif: aman dipindah

# hapus backup (dan pendampingnya) yang lebih tua dari RETENSI_HARI
find "$BACKUP_DIR" -type f -name "${DB_NAME}_*" -mtime +"$RETENSI_HARI" -delete

echo "[$(date '+%F %T')] BACKUP OK: $FILE ($(du -h "$FILE" | cut -f1), $(wc -l < "$MANIFEST") tabel di manifest)"
