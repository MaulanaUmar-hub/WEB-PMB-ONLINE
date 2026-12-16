-- =====================================================================
-- PMB Online UNH · 06_uji_prosedur.sql
-- Menguji 05_prosedur.sql. Semua di dalam transaksi lalu ROLLBACK (data aman).
-- Hasil benar: setiap baris berlabel LULUS.
-- DBMS: MySQL 8.0+ · v1.1 (konversi dari PostgreSQL)
--
-- Cara pakai : mysql -u root -p pmb_unh -t < 06_uji_prosedur.sql
-- Catatan    : MySQL tidak punya blok anonim (DO $$ ... $$), jadi uji dibungkus prosedur
--              sementara sp_uji_prosedur yang dibuat DULU (CREATE PROCEDURE = commit otomatis),
--              lalu dipanggil di dalam START TRANSACTION ... ROLLBACK.
--              Hasil dicatat di tabel sementara MEMORY (tidak ikut di-rollback) lalu ditampilkan.
-- =====================================================================

DROP PROCEDURE IF EXISTS sp_uji_prosedur;
DELIMITER //
CREATE PROCEDURE sp_uji_prosedur()
BEGIN
  DECLARE v_b   BIGINT;
  DECLARE v_p   BIGINT;
  DECLARE v_pay BIGINT;
  DECLARE v_e   BIGINT;
  DECLARE v_s   VARCHAR(30);
  DECLARE v_n   INT;
  DECLARE v_m   INT;
  DECLARE v_i   INT;
  DECLARE v_msg TEXT;

  -- P01 bukti bayar diterima -> tagihan lunas + pendaftaran maju ke menunggu_berkas
  SELECT b.pembayaran_id, t.pendaftaran_id INTO v_pay, v_p
  FROM pembayaran b JOIN tagihan t ON t.tagihan_id = b.tagihan_id
  JOIN pendaftaran p ON p.pendaftaran_id = t.pendaftaran_id
  WHERE b.status_verifikasi='menunggu' AND t.jenis_tagihan='formulir' AND p.status_pendaftaran='menunggu_pembayaran'
  ORDER BY b.pembayaran_id LIMIT 1;
  CALL sp_verifikasi_pembayaran(v_pay, 5, 'diterima', NULL);
  SELECT status_pendaftaran INTO v_s FROM pendaftaran WHERE pendaftaran_id = v_p;
  INSERT INTO hasil_uji (status, nama, keterangan)
  VALUES (IF(v_s='menunggu_berkas','LULUS','GAGAL'), 'P01 bayar diterima -> pendaftaran maju', CONCAT('pendaftaran = ', v_s));

  -- P02 verifikasi bayar dua kali ditolak
  BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
      GET DIAGNOSTICS CONDITION 1 v_msg = MESSAGE_TEXT;
      INSERT INTO hasil_uji (status, nama, keterangan) VALUES ('LULUS', 'P02 verifikasi ganda ditolak', v_msg);
    END;
    CALL sp_verifikasi_pembayaran(v_pay, 5, 'diterima', NULL);
    INSERT INTO hasil_uji (status, nama, keterangan) VALUES ('GAGAL', 'P02 verifikasi ganda lolos', '');
  END;

  -- P03 verifikator non-keuangan ditolak
  BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
      GET DIAGNOSTICS CONDITION 1 v_msg = MESSAGE_TEXT;
      INSERT INTO hasil_uji (status, nama, keterangan) VALUES ('LULUS', 'P03 peran salah ditolak', v_msg);
    END;
    CALL sp_verifikasi_pembayaran(v_pay, 3, 'diterima', NULL);
    INSERT INTO hasil_uji (status, nama, keterangan) VALUES ('GAGAL', 'P03 peran salah lolos', '');
  END;

  -- P04 berkas perlu_revisi -> pendaftaran perlu_perbaikan
  SELECT b.berkas_id, b.pendaftaran_id INTO v_b, v_p
  FROM v_berkas_terbaru b JOIN pendaftaran p ON p.pendaftaran_id = b.pendaftaran_id
  WHERE b.status_verifikasi='menunggu' AND p.status_pendaftaran='menunggu_verifikasi'
  ORDER BY b.pendaftaran_id, b.berkas_id LIMIT 1;
  CALL sp_verifikasi_berkas(v_b, 3, 'perlu_revisi', 'Foto buram');
  SELECT status_pendaftaran INTO v_s FROM pendaftaran WHERE pendaftaran_id = v_p;
  INSERT INTO hasil_uji (status, nama, keterangan)
  VALUES (IF(v_s='perlu_perbaikan','LULUS','GAGAL'), 'P04 berkas perlu_revisi -> pendaftaran perlu_perbaikan', CONCAT('pendaftaran = ', v_s));

  -- P05 semua berkas wajib terverifikasi -> pendaftaran terverifikasi
  SELECT pendaftaran_id INTO v_p FROM pendaftaran WHERE status_pendaftaran='menunggu_verifikasi' ORDER BY pendaftaran_id LIMIT 1;
  verif: LOOP
    SET v_b = NULL;
    SELECT berkas_id INTO v_b FROM v_berkas_terbaru
     WHERE pendaftaran_id = v_p AND status_verifikasi = 'menunggu' ORDER BY berkas_id LIMIT 1;
    IF v_b IS NULL THEN LEAVE verif; END IF;
    CALL sp_verifikasi_berkas(v_b, 3, 'terverifikasi', NULL);
  END LOOP;
  SELECT status_pendaftaran INTO v_s FROM pendaftaran WHERE pendaftaran_id = v_p;
  INSERT INTO hasil_uji (status, nama, keterangan)
  VALUES (IF(v_s='terverifikasi','LULUS','GAGAL'), 'P05 semua berkas OK -> pendaftaran terverifikasi', CONCAT('pendaftaran = ', v_s));

  -- P06 ekspor: setelah direset, log baris harus sama dengan jumlah data yang ditandai
  UPDATE pendaftaran_ulang SET ekspor_id = NULL WHERE ekspor_id IS NOT NULL;
  DELETE FROM ekspor_siakad;
  CALL sp_ekspor_siakad(1, 6, 'uji_siakad.csv', 'csv', v_e);
  SELECT jumlah_baris INTO v_n FROM ekspor_siakad WHERE ekspor_id = v_e;
  SELECT COUNT(*) INTO v_m FROM pendaftaran_ulang WHERE ekspor_id = v_e;
  INSERT INTO hasil_uji (status, nama, keterangan)
  VALUES (IF(v_n = v_m AND v_n > 0,'LULUS','GAGAL'), 'P06 ekspor: log sama dengan data', CONCAT('log ', v_n, ' baris = data ', v_m, ' baris'));

  -- P07 ekspor ulang tanpa data baru ditolak (tidak ada ekspor ganda)
  BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
      GET DIAGNOSTICS CONDITION 1 v_msg = MESSAGE_TEXT;
      INSERT INTO hasil_uji (status, nama, keterangan) VALUES ('LULUS', 'P07 ekspor ganda ditolak', v_msg);
    END;
    CALL sp_ekspor_siakad(1, 6, 'uji2.csv', 'csv', v_e);
    INSERT INTO hasil_uji (status, nama, keterangan) VALUES ('GAGAL', 'P07 ekspor ganda lolos', '');
  END;

  -- P08 tolak bukti DOBEL: tagihan yang sudah lunas tidak boleh kembali belum_bayar
  SELECT t.tagihan_id INTO v_p FROM pembayaran b JOIN tagihan t ON t.tagihan_id = b.tagihan_id
   WHERE b.status_verifikasi='diterima' AND t.status_tagihan='lunas' ORDER BY t.tagihan_id LIMIT 1;
  INSERT INTO pembayaran (tagihan_id, path_bukti, nominal_dibayar, tanggal_transfer)
    SELECT tagihan_id, 'uploads/dobel.jpg', nominal, CURDATE() FROM tagihan WHERE tagihan_id = v_p;
  SET v_pay = LAST_INSERT_ID();
  CALL sp_verifikasi_pembayaran(v_pay, 5, 'ditolak', 'Bukti dobel');
  SELECT status_tagihan INTO v_s FROM tagihan WHERE tagihan_id = v_p;
  INSERT INTO hasil_uji (status, nama, keterangan)
  VALUES (IF(v_s='lunas','LULUS','GAGAL'), 'P08 tolak bukti dobel -> tagihan tetap lunas', CONCAT('tagihan = ', v_s));

  -- P09 terima bukti kedua untuk tagihan lunas -> ditolak dengan pesan jelas (bukan error constraint)
  INSERT INTO pembayaran (tagihan_id, path_bukti, nominal_dibayar, tanggal_transfer)
    SELECT tagihan_id, 'uploads/dobel2.jpg', nominal, CURDATE() FROM tagihan WHERE tagihan_id = v_p;
  SET v_pay = LAST_INSERT_ID();
  BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
      GET DIAGNOSTICS CONDITION 1 v_msg = MESSAGE_TEXT;
      INSERT INTO hasil_uji (status, nama, keterangan)
      VALUES (IF(v_msg LIKE '%sudah lunas%','LULUS','GAGAL (pesan bukan dari prosedur)'), 'P09 terima ganda ditolak', v_msg);
    END;
    CALL sp_verifikasi_pembayaran(v_pay, 5, 'diterima', NULL);
    INSERT INTO hasil_uji (status, nama, keterangan) VALUES ('GAGAL', 'P09 terima ganda lolos', '');
  END;

  -- P10 dua bukti menunggu untuk satu tagihan: tolak satu -> tagihan tetap menunggu_verifikasi
  SELECT t.tagihan_id INTO v_p FROM tagihan t WHERE t.status_tagihan='menunggu_verifikasi'
     AND EXISTS (SELECT 1 FROM pembayaran b WHERE b.tagihan_id = t.tagihan_id AND b.status_verifikasi='menunggu')
   ORDER BY t.tagihan_id LIMIT 1;
  INSERT INTO pembayaran (tagihan_id, path_bukti, nominal_dibayar, tanggal_transfer)
    SELECT tagihan_id, 'uploads/kedua.jpg', nominal, CURDATE() FROM tagihan WHERE tagihan_id = v_p;
  SELECT pembayaran_id INTO v_pay FROM pembayaran WHERE tagihan_id = v_p AND status_verifikasi='menunggu' ORDER BY pembayaran_id LIMIT 1;
  CALL sp_verifikasi_pembayaran(v_pay, 5, 'ditolak', 'Buram');
  SELECT status_tagihan INTO v_s FROM tagihan WHERE tagihan_id = v_p;
  INSERT INTO hasil_uji (status, nama, keterangan)
  VALUES (IF(v_s='menunggu_verifikasi','LULUS','GAGAL'), 'P10 masih ada bukti lain menunggu -> tagihan menunggu_verifikasi', CONCAT('tagihan = ', v_s));

  -- P11 staf menandai DUA berkas perlu_revisi pada satu pendaftar (skenario UAT: KTP & ijazah buram)
  SELECT pendaftaran_id INTO v_p FROM pendaftaran WHERE status_pendaftaran='menunggu_verifikasi' ORDER BY pendaftaran_id LIMIT 1;
  SET v_i = 0;
  WHILE v_i < 2 DO
    SET v_b = NULL;
    SELECT berkas_id INTO v_b FROM v_berkas_terbaru
     WHERE pendaftaran_id = v_p AND status_verifikasi = 'menunggu' ORDER BY berkas_id LIMIT 1;
    IF v_b IS NOT NULL THEN
      CALL sp_verifikasi_berkas(v_b, 3, 'perlu_revisi', 'Buram');
    END IF;
    SET v_i = v_i + 1;
  END WHILE;
  SELECT COUNT(*), MIN(p.status_pendaftaran) INTO v_n, v_s
    FROM v_berkas_terbaru b JOIN pendaftaran p ON p.pendaftaran_id = b.pendaftaran_id
   WHERE b.pendaftaran_id = v_p AND b.status_verifikasi='perlu_revisi';
  INSERT INTO hasil_uji (status, nama, keterangan)
  VALUES (IF(v_n=2 AND v_s='perlu_perbaikan','LULUS','GAGAL'), 'P11 dua berkas perlu_revisi', CONCAT(v_n, ' berkas, pendaftaran = ', v_s));
END//
DELIMITER ;

DROP TEMPORARY TABLE IF EXISTS hasil_uji;
CREATE TEMPORARY TABLE hasil_uji (
  no INT AUTO_INCREMENT PRIMARY KEY, status VARCHAR(40), nama VARCHAR(120), keterangan VARCHAR(250)
) ENGINE=MEMORY;

START TRANSACTION;
CALL sp_uji_prosedur();
ROLLBACK;

SELECT status, nama, keterangan FROM hasil_uji ORDER BY no;
SELECT SUM(status = 'LULUS') AS lulus, SUM(status <> 'LULUS') AS gagal FROM hasil_uji;

DROP TEMPORARY TABLE hasil_uji;
DROP PROCEDURE sp_uji_prosedur;
