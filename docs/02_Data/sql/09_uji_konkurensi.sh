#!/usr/bin/env bash
# =====================================================================
# PMB Online UNH · 09_uji_konkurensi.sh
# Uji dua staf memproses bukti bayar yang SAMA bersamaan.
# Hasil benar: salah satu berhasil, yang lain ditolak ("sudah berstatus ..."),
# dan data akhir konsisten (bukti diterima = tagihan lunas = pendaftaran menunggu_berkas).
# Jalankan di database UJI/staging yang baru di-seed (mengubah satu baris data).
# Pakai: DB_NAME=pmb_unh ./09_uji_konkurensi.sh
# =====================================================================
set -uo pipefail
DB_NAME="${DB_NAME:-pmb_unh}"; DB_USER="${DB_USER:-postgres}"
Q() { psql -U "$DB_USER" -d "$DB_NAME" -tAq -c "$1"; }

PAY=$(Q "SELECT b.pembayaran_id FROM pembayaran b JOIN tagihan t USING (tagihan_id)
          JOIN pendaftaran p USING (pendaftaran_id)
          WHERE b.status_verifikasi='menunggu' AND t.jenis_tagihan='formulir'
            AND p.status_pendaftaran='menunggu_pembayaran' LIMIT 1")
[ -n "$PAY" ] || { echo "Tidak ada bukti 'menunggu' untuk diuji (jalankan 02_seed.sql ulang)"; exit 2; }

# Staf A memegang transaksi 3 detik; staf B masuk 1 detik kemudian dengan keputusan berlawanan
psql -U "$DB_USER" -d "$DB_NAME" -q -c "BEGIN; CALL sp_verifikasi_pembayaran($PAY,5,'diterima'); SELECT pg_sleep(3); COMMIT;" >/dev/null 2>&1 &
sleep 1
HASIL_B=$(psql -U "$DB_USER" -d "$DB_NAME" -q -c "CALL sp_verifikasi_pembayaran($PAY,5,'ditolak','uji konkurensi')" 2>&1)
wait

AKHIR=$(Q "SELECT b.status_verifikasi||'|'||t.status_tagihan||'|'||p.status_pendaftaran
           FROM pembayaran b JOIN tagihan t USING (tagihan_id) JOIN pendaftaran p USING (pendaftaran_id)
           WHERE b.pembayaran_id=$PAY")
echo "Staf B : ${HASIL_B:-berhasil tanpa error}"
echo "Akhir  : bukti|tagihan|pendaftaran = $AKHIR"
if [ "$AKHIR" = "diterima|lunas|menunggu_berkas" ] && echo "$HASIL_B" | grep -q "sudah berstatus"; then
  echo "LULUS  uji konkurensi: tidak ada timpa-menimpa"
else
  echo "GAGAL  data tidak konsisten atau staf B tidak ditolak"; exit 1
fi
