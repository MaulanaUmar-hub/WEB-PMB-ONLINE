#!/usr/bin/env bash
# =====================================================================
# PMB Online UNH · 08_restore_test.sh
# Simulasi pemulihan P15: restore backup ke DATABASE BARU (bukan data asli),
# lalu bandingkan jumlah baris SEMUA tabel dengan .manifest yang dibuat
# 07_backup.sh pada saat backup. Tidak menyentuh database yang sedang dipakai,
# jadi data baru sejak backup tidak membuat hasil "gagal palsu".
# Boleh dijalankan dari folder mana pun.
# Pakai: ./08_restore_test.sh /path/ke/web-pmb-online_YYYYMMDD_HHMMSS.dump
# Disusun oleh: Bunga Olivia (Database Officer) · Direview oleh: [isi nama]
# =====================================================================
set -euo pipefail

[ $# -ge 1 ] || { echo "Pakai: $0 <file.dump>"; exit 2; }
DB_USER="${DB_USER:-postgres}"
DB_UJI="${DB_UJI:-pmb_restore_test}"

[ -f "$1" ] || { echo "File tidak ditemukan: $1"; exit 2; }
DIR="$(cd "$(dirname "$1")" && pwd)"; BASE="$(basename "$1")"; FILE="$DIR/$BASE"
MANIFEST="${FILE%.dump}.manifest"
[ -s "$MANIFEST" ] || { echo "Manifest tidak ada: $MANIFEST"; exit 2; }

MULAI=$(date +%s)
( cd "$DIR" && sha256sum -c "$BASE.sha256" )           # checksum dicek dari folder file itu

dropdb   -U "$DB_USER" --if-exists "$DB_UJI"
createdb -U "$DB_USER" "$DB_UJI"
pg_restore -U "$DB_USER" -d "$DB_UJI" --no-owner --exit-on-error "$FILE"

# Hitung baris SEMUA tabel hasil restore, dengan query yang sama seperti saat backup
HASIL="$(mktemp)"
psql -X -U "$DB_USER" -d "$DB_UJI" -tA -c "
SELECT table_name || '|' ||
       (xpath('/row/c/text()', query_to_xml(format('SELECT count(*) AS c FROM %I.%I', table_schema, table_name), false, true, '')))[1]::text
FROM information_schema.tables
WHERE table_schema = 'public' AND table_type = 'BASE TABLE'
ORDER BY table_name" > "$HASIL"

GAGAL=0
printf "%-22s %10s %10s\n" tabel backup restore
while IFS='|' read -r t n; do
  r=$(grep "^$t|" "$HASIL" | cut -d'|' -f2 || true)
  [ "${r:-X}" = "$n" ] && s="OK" || { s="BEDA"; GAGAL=1; }
  printf "%-22s %10s %10s  %s\n" "$t" "$n" "${r:--}" "$s"
done < "$MANIFEST"
# tabel berlebih di hasil restore (tidak ada di manifest) juga dianggap beda
EKSTRA=$(cut -d'|' -f1 "$HASIL" | grep -vxFf <(cut -d'|' -f1 "$MANIFEST") || true)
[ -z "$EKSTRA" ] || { echo "Tabel tidak ada di manifest: $EKSTRA"; GAGAL=1; }
rm -f "$HASIL"

# objek penting ikut terpulihkan
psql -X -U "$DB_USER" -d "$DB_UJI" -tAc "SELECT 'view: '||count(*) FROM information_schema.views WHERE table_schema='public'"
psql -X -U "$DB_USER" -d "$DB_UJI" -tAc "SELECT 'prosedur: '||count(*) FROM pg_proc WHERE proname LIKE 'sp\_%'"

DURASI=$(( $(date +%s) - MULAI ))
if [ "$GAGAL" = 0 ]; then
  echo "RESTORE LULUS dalam ${DURASI} detik (target < 900 detik), $(wc -l < "$MANIFEST") tabel cocok"
else
  echo "RESTORE GAGAL: ada tabel yang berbeda dari manifest"; exit 1
fi
# Setelah bukti (screenshot/log) disimpan, hapus DB uji: dropdb "$DB_UJI"
