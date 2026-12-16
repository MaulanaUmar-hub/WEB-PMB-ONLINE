#!/usr/bin/env bash
# =====================================================================
# PMB Online UNH · 08_restore_test.sh  (MySQL 8 · v1.1, konversi dari pg_restore)
# Simulasi pemulihan P15: restore backup ke DATABASE BARU (bukan data asli),
# lalu bandingkan jumlah baris SEMUA tabel dengan .manifest yang dibuat
# 07_backup.sh pada saat backup. Tidak menyentuh database yang sedang dipakai,
# jadi data baru sejak backup tidak membuat hasil "gagal palsu".
# Boleh dijalankan dari folder mana pun.
# Pakai: ./08_restore_test.sh /path/ke/pmb_unh_YYYYMMDD_HHMMSS.sql.gz
# Login: DB_USER (default root); kata sandi lewat env MYSQL_PWD atau ~/.my.cnf.
#        Akun harus boleh CREATE/DROP DATABASE dan membuat view/prosedur.
# Disusun oleh: Bunga Olivia (Database Officer) · Direview oleh: [isi nama]
# =====================================================================
set -euo pipefail

[ $# -ge 1 ] || { echo "Pakai: $0 <file.sql.gz>"; exit 2; }
DB_USER="${DB_USER:-root}"
DB_HOST="${DB_HOST:-}"
DB_PORT="${DB_PORT:-}"
DB_UJI="${DB_UJI:-pmb_restore_test}"

KONEKSI=(-u "$DB_USER")
[ -z "$DB_HOST" ] || KONEKSI+=(-h "$DB_HOST")
[ -z "$DB_PORT" ] || KONEKSI+=(-P "$DB_PORT")

[ -f "$1" ] || { echo "File tidak ditemukan: $1"; exit 2; }
DIR="$(cd "$(dirname "$1")" && pwd)"; BASE="$(basename "$1")"; FILE="$DIR/$BASE"
MANIFEST="${FILE%.sql.gz}.manifest"
[ -s "$MANIFEST" ] || { echo "Manifest tidak ada: $MANIFEST"; exit 2; }

MULAI=$(date +%s)
( cd "$DIR" && sha256sum -c "$BASE.sha256" )           # checksum dicek dari folder file itu

mysql "${KONEKSI[@]}" -e "DROP DATABASE IF EXISTS \`$DB_UJI\`; CREATE DATABASE \`$DB_UJI\` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"
# tanpa --force: berhenti pada error pertama (setara --exit-on-error)
gzip -dc "$FILE" | mysql "${KONEKSI[@]}" "$DB_UJI"

# Hitung baris SEMUA tabel hasil restore
HASIL="$(mktemp)"
for t in $(mysql "${KONEKSI[@]}" -N -B -e "SELECT table_name FROM information_schema.tables WHERE table_schema='$DB_UJI' AND table_type='BASE TABLE' ORDER BY table_name"); do
  echo "$t|$(mysql "${KONEKSI[@]}" -N -B "$DB_UJI" -e "SELECT COUNT(*) FROM \`$t\`")" >> "$HASIL"
done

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
mysql "${KONEKSI[@]}" -N -B -e "SELECT CONCAT('view: ', COUNT(*)) FROM information_schema.views WHERE table_schema='$DB_UJI'"
mysql "${KONEKSI[@]}" -N -B -e "SELECT CONCAT('prosedur: ', COUNT(*)) FROM information_schema.routines WHERE routine_schema='$DB_UJI' AND routine_type='PROCEDURE' AND routine_name LIKE 'sp\\_%'"

DURASI=$(( $(date +%s) - MULAI ))
if [ "$GAGAL" = 0 ]; then
  echo "RESTORE LULUS dalam ${DURASI} detik (target < 900 detik), $(wc -l < "$MANIFEST") tabel cocok"
else
  echo "RESTORE GAGAL: ada tabel yang berbeda dari manifest"; exit 1
fi
# Setelah bukti (screenshot/log) disimpan, hapus DB uji: mysql -e "DROP DATABASE $DB_UJI"
