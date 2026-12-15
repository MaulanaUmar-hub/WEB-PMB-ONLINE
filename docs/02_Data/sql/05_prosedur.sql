-- =====================================================================
-- PMB Online UNH · 05_prosedur.sql (transaksi proses kritis)
-- DBMS        : MySQL 8.0+ · jalankan SETELAH 01_schema.sql dan 02_seed.sql
-- Fitur       : F-02 verifikasi berkas · F-03 verifikasi pembayaran · F-05 ekspor SIAKAD
-- Disusun oleh: Bunga Olivia (Database Officer)
-- Direview oleh: [isi nama reviewer]
-- Versi 1.1   : konversi PostgreSQL (plpgsql) -> MySQL 8
-- Prinsip     : tiap prosedur = satu unit kerja atomik. Gagal di tengah = batal semua.
--
-- PENTING (beda perilaku dengan PostgreSQL):
--   1. Prosedur memakai transaksi milik PEMANGGIL (tidak START TRANSACTION sendiri,
--      supaya uji bisa di-ROLLBACK dan tidak ada COMMIT diam-diam). Karena itu
--      PANGGIL SELALU DI DALAM TRANSAKSI, agar atomik dan kunci baris (FOR UPDATE) bertahan:
--         START TRANSACTION;
--         CALL sp_verifikasi_pembayaran(12, 5, 'diterima', NULL);
--         COMMIT;
--      Laravel: DB::transaction(fn () => DB::statement('CALL sp_...(?,?,?,?)', [...]));
--   2. MySQL tidak punya nilai DEFAULT pada parameter. Parameter catatan WAJIB diisi (boleh NULL).
--   3. Kesalahan aturan bisnis dilempar dengan SIGNAL SQLSTATE '45000' (pesan maks. 128 karakter,
--      disusun lebih dulu di variabel v_pesan karena MESSAGE_TEXT tidak menerima ekspresi).
--      Aplikasi cukup menangkap pesan itu dan menampilkannya ke staf.
--   4. Ekspor SIAKAD: hasilnya lewat parameter OUT -> CALL sp_ekspor_siakad(1, 6, 'x.csv', 'csv', @id);
-- =====================================================================

DROP PROCEDURE IF EXISTS sp_verifikasi_berkas;
DROP PROCEDURE IF EXISTS sp_verifikasi_pembayaran;
DROP PROCEDURE IF EXISTS sp_ekspor_siakad;

DELIMITER //

-- ---------------------------------------------------------------------
-- 1. Verifikasi satu berkas (UC-03)
--    perlu_revisi  -> pendaftaran jadi 'perlu_perbaikan' (boleh untuk >1 berkas:
--                     staf memproses semua berkas satu pendaftar tanpa terhenti)
--    semua berkas WAJIB aktif terverifikasi -> pendaftaran jadi 'terverifikasi'
--    Berkas dan pendaftaran dikunci (FOR UPDATE) agar dua staf tidak saling menimpa.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_verifikasi_berkas(
  IN p_berkas_id   BIGINT,
  IN p_verifikator BIGINT,
  IN p_status      VARCHAR(20),     -- 'terverifikasi' | 'perlu_revisi'
  IN p_catatan     VARCHAR(255))    -- boleh NULL kecuali 'perlu_revisi'
BEGIN
  DECLARE v_pesan       VARCHAR(128);   -- MESSAGE_TEXT hanya menerima variabel/literal (maks. 128 karakter)
  DECLARE v_pendaftaran BIGINT DEFAULT NULL;
  DECLARE v_status_lama VARCHAR(20) DEFAULT NULL;
  DECLARE v_belum       INT DEFAULT 0;

  IF p_status IS NULL OR p_status NOT IN ('terverifikasi','perlu_revisi') THEN
    SET v_pesan = CONCAT('Status verifikasi berkas tidak valid: ', IFNULL(p_status, 'NULL'));
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
  END IF;

  -- hanya staf panitia yang boleh memverifikasi
  IF NOT EXISTS (SELECT 1 FROM pengguna u JOIN peran r ON r.peran_id = u.peran_id
                 WHERE u.pengguna_id = p_verifikator AND r.kode_peran IN ('panitia','admin')) THEN
    SET v_pesan = CONCAT('Pengguna ', IFNULL(p_verifikator, 'NULL'), ' tidak berhak memverifikasi berkas');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
  END IF;

  -- kunci baris berkas + pendaftaran agar dua verifikator tidak saling menimpa
  SELECT b.pendaftaran_id, p.status_pendaftaran INTO v_pendaftaran, v_status_lama
  FROM berkas_pendaftaran b JOIN pendaftaran p ON p.pendaftaran_id = b.pendaftaran_id
  WHERE b.berkas_id = p_berkas_id
  FOR UPDATE OF b, p;

  -- SELECT ... INTO tanpa baris tidak error di MySQL, jadi "tidak ditemukan" dicek lewat NULL
  IF v_pendaftaran IS NULL THEN
    SET v_pesan = CONCAT('Berkas ', IFNULL(p_berkas_id, 'NULL'), ' tidak ditemukan');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
  END IF;
  -- 'perlu_perbaikan' tetap boleh: berkas lain milik pendaftar yang sama masih harus diperiksa
  IF v_status_lama NOT IN ('menunggu_verifikasi','perlu_perbaikan') THEN
    SET v_pesan = CONCAT('Pendaftaran berstatus ', v_status_lama, ', berkas tidak bisa diverifikasi');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
  END IF;

  UPDATE berkas_pendaftaran
     SET status_verifikasi = p_status, catatan_verifikasi = p_catatan,
         diverifikasi_oleh = p_verifikator, diverifikasi_pada = NOW()
   WHERE berkas_id = p_berkas_id;

  IF p_status = 'perlu_revisi' THEN
    UPDATE pendaftaran SET status_pendaftaran = 'perlu_perbaikan' WHERE pendaftaran_id = v_pendaftaran;
  ELSE
    -- jenis wajib yang belum punya berkas aktif terverifikasi
    SELECT COUNT(*) INTO v_belum
    FROM jenis_berkas jb
    JOIN pendaftaran p ON p.pendaftaran_id = v_pendaftaran
    JOIN gelombang g   ON g.gelombang_id = p.gelombang_id AND g.kampus_id = jb.kampus_id
    LEFT JOIN v_berkas_terbaru vb ON vb.pendaftaran_id = v_pendaftaran
                                 AND vb.jenis_berkas_id = jb.jenis_berkas_id
    WHERE jb.wajib AND COALESCE(vb.status_verifikasi, '') <> 'terverifikasi';
    IF v_belum = 0 THEN
      UPDATE pendaftaran SET status_pendaftaran = 'terverifikasi' WHERE pendaftaran_id = v_pendaftaran;
    END IF;
  END IF;
END//

-- ---------------------------------------------------------------------
-- 2. Verifikasi bukti bayar oleh keuangan (UC-05)
--    diterima -> tagihan 'lunas'; formulir lunas -> pendaftaran 'menunggu_berkas'
--                ditolak dengan pesan jelas jika tagihan sudah lunas (bukti dobel)
--    ditolak  -> tagihan kembali 'belum_bayar' (pendaftar unggah ulang), KECUALI
--                tagihan sudah lunas (tidak diubah) atau masih ada bukti lain
--                yang menunggu (tetap 'menunggu_verifikasi').
--    Bukti dan tagihan dikunci (FOR UPDATE OF b, t): dua staf tidak bisa
--    memproses bukti yang sama; yang kedua menunggu lalu ditolak karena sudah diproses.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_verifikasi_pembayaran(
  IN p_pembayaran_id BIGINT,
  IN p_verifikator   BIGINT,
  IN p_status        VARCHAR(20),   -- 'diterima' | 'ditolak'
  IN p_catatan       VARCHAR(255))  -- boleh NULL kecuali 'ditolak'
BEGIN
  DECLARE v_pesan        VARCHAR(128);  -- MESSAGE_TEXT hanya menerima variabel/literal (maks. 128 karakter)
  DECLARE v_tagihan      BIGINT DEFAULT NULL;
  DECLARE v_jenis        VARCHAR(15);
  DECLARE v_nominal      BIGINT;
  DECLARE v_dibayar      BIGINT;
  DECLARE v_daftar       BIGINT;
  DECLARE v_stat_lama    VARCHAR(20);
  DECLARE v_stat_tagihan VARCHAR(20);

  IF p_status IS NULL OR p_status NOT IN ('diterima','ditolak') THEN
    SET v_pesan = CONCAT('Status pembayaran tidak valid: ', IFNULL(p_status, 'NULL'));
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pengguna u JOIN peran r ON r.peran_id = u.peran_id
                 WHERE u.pengguna_id = p_verifikator AND r.kode_peran IN ('keuangan','admin')) THEN
    SET v_pesan = CONCAT('Pengguna ', IFNULL(p_verifikator, 'NULL'), ' tidak berhak memverifikasi pembayaran');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
  END IF;

  SELECT t.tagihan_id, t.jenis_tagihan, t.nominal, b.nominal_dibayar, t.pendaftaran_id,
         b.status_verifikasi, t.status_tagihan
    INTO v_tagihan, v_jenis, v_nominal, v_dibayar, v_daftar, v_stat_lama, v_stat_tagihan
  FROM pembayaran b JOIN tagihan t ON t.tagihan_id = b.tagihan_id
  WHERE b.pembayaran_id = p_pembayaran_id
  FOR UPDATE OF b, t;

  IF v_tagihan IS NULL THEN
    SET v_pesan = CONCAT('Pembayaran ', IFNULL(p_pembayaran_id, 'NULL'), ' tidak ditemukan');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
  END IF;
  IF v_stat_lama <> 'menunggu' THEN
    SET v_pesan = CONCAT('Pembayaran sudah berstatus ', v_stat_lama);
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
  END IF;
  IF p_status = 'diterima' THEN
    IF v_stat_tagihan = 'lunas' THEN
      SET v_pesan = CONCAT('Tagihan ', v_tagihan, ' sudah lunas oleh bukti bayar lain; tolak bukti ini sebagai dobel');
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
    END IF;
    IF v_dibayar < v_nominal THEN
      SET v_pesan = CONCAT('Nominal dibayar (', v_dibayar, ') kurang dari tagihan (', v_nominal, ')');
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
    END IF;
  END IF;

  UPDATE pembayaran
     SET status_verifikasi = p_status, catatan_verifikasi = p_catatan,
         diverifikasi_oleh = p_verifikator, diverifikasi_pada = NOW()
   WHERE pembayaran_id = p_pembayaran_id;

  IF p_status = 'diterima' THEN
    UPDATE tagihan SET status_tagihan = 'lunas' WHERE tagihan_id = v_tagihan;
    IF v_jenis = 'formulir' THEN
      UPDATE pendaftaran SET status_pendaftaran = 'menunggu_berkas'
       WHERE pendaftaran_id = v_daftar AND status_pendaftaran = 'menunggu_pembayaran';
    END IF;
  ELSEIF v_stat_tagihan IN ('belum_bayar','menunggu_verifikasi') THEN
    -- tagihan 'lunas' / 'kedaluwarsa' sengaja tidak diubah oleh penolakan bukti
    UPDATE tagihan
       SET status_tagihan = CASE WHEN EXISTS (SELECT 1 FROM pembayaran x
                                              WHERE x.tagihan_id = v_tagihan
                                                AND x.pembayaran_id <> p_pembayaran_id
                                                AND x.status_verifikasi = 'menunggu')
                                 THEN 'menunggu_verifikasi' ELSE 'belum_bayar' END
     WHERE tagihan_id = v_tagihan;
  END IF;
END//

-- ---------------------------------------------------------------------
-- 3. Ekspor data ke SIAKAD (UC-07)
--    Menandai baris yang diekspor + mencatat log, dalam satu transaksi.
--    Mengembalikan ekspor_id lewat parameter OUT; aplikasi lalu mengambil data dari
--    v_ekspor_siakad dengan filter ekspor_id tersebut.
--    (PostgreSQL memakai tabel sementara ON COMMIT DROP; di MySQL cukup mengunci baris
--     dengan FOR UPDATE lalu memperbarui himpunan baris yang sama.)
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_ekspor_siakad(
  IN  p_gelombang_id BIGINT,
  IN  p_oleh         BIGINT,
  IN  p_nama_file    VARCHAR(255),
  IN  p_format       VARCHAR(5),    -- 'csv' | 'xlsx'
  OUT p_ekspor_id    BIGINT)
BEGIN
  DECLARE v_pesan VARCHAR(128);   -- MESSAGE_TEXT hanya menerima variabel/literal (maks. 128 karakter)
  DECLARE v_baris INT DEFAULT 0;

  SET p_ekspor_id = NULL;

  IF NOT EXISTS (SELECT 1 FROM pengguna u JOIN peran r ON r.peran_id = u.peran_id
                 WHERE u.pengguna_id = p_oleh AND r.kode_peran IN ('baak','admin')) THEN
    SET v_pesan = CONCAT('Pengguna ', IFNULL(p_oleh, 'NULL'), ' tidak berhak mengekspor ke SIAKAD');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
  END IF;

  -- kunci baris yang akan diekspor: sudah divalidasi, belum pernah diekspor, di gelombang ini
  SELECT COUNT(*) INTO v_baris
  FROM pendaftaran_ulang du
  JOIN pilihan_prodi pp ON pp.pilihan_id = du.pilihan_id
  JOIN pendaftaran p    ON p.pendaftaran_id = pp.pendaftaran_id
  WHERE p.gelombang_id = p_gelombang_id
    AND du.status_validasi = 'divalidasi'
    AND du.ekspor_id IS NULL
    AND du.nim IS NOT NULL
  FOR UPDATE OF du;

  IF v_baris = 0 THEN
    SET v_pesan = CONCAT('Tidak ada data baru yang siap diekspor untuk gelombang ', IFNULL(p_gelombang_id, 'NULL'));
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
  END IF;

  INSERT INTO ekspor_siakad (gelombang_id, diekspor_oleh, nama_file, format_file, jumlah_baris)
  VALUES (p_gelombang_id, p_oleh, p_nama_file, p_format, v_baris);
  SET p_ekspor_id = LAST_INSERT_ID();

  UPDATE pendaftaran_ulang du
  JOIN pilihan_prodi pp ON pp.pilihan_id = du.pilihan_id
  JOIN pendaftaran p    ON p.pendaftaran_id = pp.pendaftaran_id
     SET du.ekspor_id = p_ekspor_id
   WHERE p.gelombang_id = p_gelombang_id
     AND du.status_validasi = 'divalidasi'
     AND du.ekspor_id IS NULL
     AND du.nim IS NOT NULL;
END//

DELIMITER ;
