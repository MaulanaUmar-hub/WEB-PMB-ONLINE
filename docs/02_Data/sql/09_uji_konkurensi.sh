#!/usr/bin/env bash
# =====================================================================
# PMB Online UNH · 09_uji_konkurensi.sh  (MySQL 8 · v1.1)
# Uji dua staf memproses bukti bayar yang SAMA bersamaan.
# Hasil benar: salah satu berhasil, yang lain ditolak ("sudah berstatus ..."),
# dan data akhir konsisten (bukti diterima = tagihan lunas = pendaftaran menunggu_berkas).
# Jalankan di database UJI/staging yang baru di-seed (mengubah satu baris data).
# Pakai: DB_NAME=pmb_unh ./09_uji_konkurensi.sh
# Login: DB_USER (default root); kata sandi lewat env MYSQL_PWD atau ~/.my.cnf.
# Catatan: prosedur memakai transaksi pemanggil, jadi tiap staf di sini memanggilnya
#          di dalam START TRANSACTION ... COMMIT (seperti DB::transaction di aplikasi).
# =====================================================================
set -uo pipefail
DB_NAME="${DB_NAME:-pmb_unh}"; DB_USER="${DB_USER:-root}"
DB_HOST="${DB_HOST:-}"; DB_PORT="${DB_PORT:-}"
KONEKSI=(-u "$DB_USER")
[ -z "$DB_HOST" ] || KONEKSI+=(-h "$DB_HOST")
[ -z "$DB_PORT" ] || KONEKSI+=(-P "$DB_PORT")
Q() { mysql "${KONEKSI[@]}" "$DB_NAME" -N -s -B -e "$1"; }

PAY=$(Q "SELECT b.pembayaran_id FROM pembayaran b JOIN tagihan t ON t.tagihan_id=b.tagihan_id
          JOIN pendaftaran p ON p.pendaftaran_id=t.pendaftaran_id
          WHERE b.status_verifikasi='menunggu' AND t.jenis_tagihan='formulir'
            AND p.status_pendaftaran='menunggu_pembayaran' ORDER BY b.pembayaran_id LIMIT 1")
[ -n "$PAY" ] || { echo "Tidak ada bukti 'menunggu' untuk diuji (jalankan 02_seed.sql ulang)"; exit 2; }

# Staf A memegang transaksi 3 detik; staf B masuk 1 detik kemudian dengan keputusan berlawanan
mysql "${KONEKSI[@]}" "$DB_NAME" -N -s -B -e "START TRANSACTION; CALL sp_verifikasi_pembayaran($PAY,5,'diterima',NULL); SELECT SLEEP(3); COMMIT;" >/dev/null 2>&1 &
sleep 1
HASIL_B=$(mysql "${KONEKSI[@]}" "$DB_NAME" -N -s -B -e "START TRANSACTION; CALL sp_verifikasi_pembayaran($PAY,5,'ditolak','uji konkurensi'); COMMIT;" 2>&1)
wait

AKHIR=$(Q "SELECT CONCAT(b.status_verifikasi,'|',t.status_tagihan,'|',p.status_pendaftaran)
           FROM pembayaran b JOIN tagihan t ON t.tagihan_id=b.tagihan_id JOIN pendaftaran p ON p.pendaftaran_id=t.pendaftaran_id
           WHERE b.pembayaran_id=$PAY")
echo "Staf B : ${HASIL_B:-berhasil tanpa error}"
echo "Akhir  : bukti|tagihan|pendaftaran = $AKHIR"
if [ "$AKHIR" = "diterima|lunas|menunggu_berkas" ] && echo "$HASIL_B" | grep -q "sudah berstatus"; then
  echo "LULUS  uji konkurensi: tidak ada timpa-menimpa"
else
  echo "GAGAL  data tidak konsisten atau staf B tidak ditolak"; exit 1
fi
