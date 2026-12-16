-- =====================================================================
-- PMB Online UNH · 04_uji_constraint.sql
-- Uji negatif: setiap percobaan di bawah SENGAJA melanggar aturan bisnis.
-- Hasil yang benar: semua baris berlabel "LULUS" (database menolak data salah).
-- Tidak ada data yang tersimpan; seluruh uji dibatalkan (ROLLBACK) di akhir.
-- DBMS: MySQL 8.0+ · v1.1 (konversi dari PostgreSQL + CR-06: pilihan prodi maks. 3)
--
-- Cara pakai : mysql -u root -p pmb_unh -t < 04_uji_constraint.sql
-- Catatan    : - perintah uji ditulis di dalam tanda kutip GANDA ("...") supaya tanda
--                kutip tunggal di dalamnya tidak perlu digandakan (jangan aktifkan ANSI_QUOTES).
--              - MySQL melarang UPDATE yang subquery-nya membaca tabel yang sama (error 1093),
--                sehingga subquery dibungkus tabel turunan: (SELECT m FROM (SELECT MIN(..) m ...) t).
-- =====================================================================

-- Pengganti pg_temp.uji(): menjalankan satu perintah; bila DITOLAK database = LULUS.
-- (Prosedur uji ini dibuat sebelum transaksi, karena CREATE PROCEDURE meng-commit otomatis.)
DROP PROCEDURE IF EXISTS sp_uji;
DELIMITER //
CREATE PROCEDURE sp_uji(IN p_nama VARCHAR(120), IN p_perintah TEXT)
BEGIN
  DECLARE v_msg TEXT;
  -- PREPARE di luar handler: salah ketik SQL tampil sebagai error sungguhan, bukan "LULUS" palsu
  SET @uji_sql = p_perintah;
  PREPARE st FROM @uji_sql;
  BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
      GET DIAGNOSTICS CONDITION 1 v_msg = MESSAGE_TEXT;
      INSERT INTO hasil_uji (status, nama, keterangan) VALUES ('LULUS', p_nama, LEFT(v_msg, 250));
    END;
    EXECUTE st;
    INSERT INTO hasil_uji (status, nama, keterangan) VALUES ('GAGAL', p_nama, 'data salah malah diterima');
  END;
  DEALLOCATE PREPARE st;
END//
DELIMITER ;

-- Tabel hasil: MEMORY (non-transaksional) agar catatan hasil tidak ikut hilang saat ROLLBACK.
DROP TEMPORARY TABLE IF EXISTS hasil_uji;
CREATE TEMPORARY TABLE hasil_uji (
  no INT AUTO_INCREMENT PRIMARY KEY, status VARCHAR(6), nama VARCHAR(120), keterangan VARCHAR(250)
) ENGINE=MEMORY;

START TRANSACTION;
CALL sp_uji('U01 email pengguna harus unik',
  "INSERT INTO pengguna (peran_id, nama_lengkap, email, password_hash) VALUES (1, 'Uji', 'admin@pmb.unh.test', 'x')");
CALL sp_uji('U02 NIK wajib 16 digit angka',
  "UPDATE calon_mahasiswa SET nik = '157101123456' WHERE calon_id = 5");
-- CR-06: batas naik dari 2 ke 3 pilihan, jadi yang ditolak sekarang urutan 4 (urutan 3 DIIZINKAN)
CALL sp_uji('U03 pilihan prodi maksimal 3 (urutan 1/2/3)',
  "INSERT INTO pilihan_prodi (pendaftaran_id, prodi_id, urutan) VALUES (2, 3, 4)");
CALL sp_uji('U04 prodi yang sama tidak boleh dipilih dua kali',
  "INSERT INTO pilihan_prodi (pendaftaran_id, prodi_id, urutan)
     SELECT pendaftaran_id, MIN(prodi_id), 2 FROM pilihan_prodi GROUP BY pendaftaran_id HAVING COUNT(*) = 1 LIMIT 1");
CALL sp_uji('U05 satu calon hanya sekali per gelombang',
  "INSERT INTO pendaftaran (nomor_pendaftaran, calon_id, gelombang_id, jalur_id, kelas_id) VALUES ('PMB-UJI-1', 5, 1, 1, 1)");
CALL sp_uji('U06 berkas maksimal 2 MB',
  "INSERT INTO berkas_pendaftaran (pendaftaran_id, jenis_berkas_id, nama_file, path_file, tipe_file, ukuran_byte)
     VALUES (13, 4, 'kk.pdf', 'uploads/uji/kk.pdf', 'pdf', 3500000)");
CALL sp_uji('U07 format berkas hanya pdf/jpg',
  "INSERT INTO berkas_pendaftaran (pendaftaran_id, jenis_berkas_id, nama_file, path_file, tipe_file, ukuran_byte)
     VALUES (13, 4, 'kk.png', 'uploads/uji/kk.png', 'png', 500000)");
CALL sp_uji('U08 berkas "perlu_revisi" wajib ada catatan',
  "UPDATE berkas_pendaftaran SET status_verifikasi = 'perlu_revisi', catatan_verifikasi = NULL,
     diverifikasi_oleh = 3, diverifikasi_pada = NOW()
   WHERE berkas_id = (SELECT m FROM (SELECT MIN(berkas_id) AS m FROM berkas_pendaftaran WHERE status_verifikasi = 'menunggu') t)");
CALL sp_uji('U09 verifikasi wajib mencatat siapa verifikatornya',
  "UPDATE berkas_pendaftaran SET status_verifikasi = 'terverifikasi'
   WHERE berkas_id = (SELECT m FROM (SELECT MIN(berkas_id) AS m FROM berkas_pendaftaran WHERE status_verifikasi = 'menunggu') t)");
CALL sp_uji('U10 maksimal satu pembayaran "diterima" per tagihan',
  "INSERT INTO pembayaran (tagihan_id, path_bukti, nominal_dibayar, tanggal_transfer, status_verifikasi, diverifikasi_oleh, diverifikasi_pada)
     SELECT tagihan_id, 'uploads/uji.jpg', 250000, CURDATE(), 'diterima', 5, NOW() FROM pembayaran WHERE status_verifikasi = 'diterima' LIMIT 1");
CALL sp_uji('U11 bukti bayar ditolak wajib ada alasan',
  "UPDATE pembayaran SET status_verifikasi = 'ditolak', diverifikasi_oleh = 5, diverifikasi_pada = NOW(), catatan_verifikasi = NULL
   WHERE pembayaran_id = (SELECT m FROM (SELECT MIN(pembayaran_id) AS m FROM pembayaran WHERE status_verifikasi = 'menunggu') t)");
CALL sp_uji('U12 status di luar daftar nilai ditolak',
  "UPDATE pendaftaran SET status_pendaftaran = 'lulus' WHERE pendaftaran_id = 40");
CALL sp_uji('U13 satu pilihan hanya punya satu hasil seleksi',
  "INSERT INTO hasil_seleksi (pilihan_id, status_hasil, ditetapkan_oleh) SELECT pilihan_id, 'diterima', 2 FROM hasil_seleksi LIMIT 1");
CALL sp_uji('U14 tanggal tutup gelombang >= tanggal buka',
  "INSERT INTO gelombang (kampus_id, tahun_akademik, nama_gelombang, tanggal_buka, tanggal_tutup) VALUES (1, '2027/2028', 'Gelombang Uji', '2027-05-01', '2027-04-01')");
CALL sp_uji('U15 NIM harus unik',
  "UPDATE pendaftaran_ulang SET nim = (SELECT n FROM (SELECT MIN(nim) AS n FROM pendaftaran_ulang) a)
   WHERE daftar_ulang_id = (SELECT m FROM (SELECT MAX(daftar_ulang_id) AS m FROM pendaftaran_ulang WHERE nim IS NOT NULL) b)");
CALL sp_uji('U16 hanya data tervalidasi yang boleh masuk ekspor SIAKAD',
  "UPDATE pendaftaran_ulang SET ekspor_id = 1 WHERE status_validasi = 'menunggu'");
CALL sp_uji('U17 FK: pendaftaran ke prodi yang tidak ada',
  "INSERT INTO pilihan_prodi (pendaftaran_id, prodi_id, urutan) VALUES (1, 99, 1)");

-- Uji positif CR-06: pendaftar yang sudah punya 2 pilihan BOLEH menambah pilihan ke-3.
INSERT INTO pilihan_prodi (pendaftaran_id, prodi_id, urutan)
SELECT x.pendaftaran_id,
       (SELECT MIN(ps.prodi_id) FROM program_studi ps
         WHERE ps.prodi_id NOT IN (SELECT pp.prodi_id FROM pilihan_prodi pp WHERE pp.pendaftaran_id = x.pendaftaran_id)),
       3
FROM (SELECT pendaftaran_id FROM pilihan_prodi GROUP BY pendaftaran_id HAVING COUNT(*) = 2 ORDER BY pendaftaran_id LIMIT 1) x;
INSERT INTO hasil_uji (status, nama, keterangan)
SELECT IF(ROW_COUNT() = 1, 'LULUS', 'GAGAL'), 'U03b pilihan prodi ke-3 diterima (CR-06)', CONCAT(ROW_COUNT(), ' baris ditambahkan');
ROLLBACK;

SELECT status, nama, keterangan FROM hasil_uji ORDER BY no;
SELECT SUM(status = 'LULUS') AS lulus, SUM(status = 'GAGAL') AS gagal FROM hasil_uji;

DROP TEMPORARY TABLE hasil_uji;
DROP PROCEDURE sp_uji;
