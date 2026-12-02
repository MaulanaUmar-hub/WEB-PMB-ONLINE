-- =====================================================================
-- PMB Online UNH · 05_prosedur.sql (transaksi proses kritis)
-- DBMS        : PostgreSQL 14+ · jalankan SETELAH 01_schema.sql dan 02_seed.sql
-- Fitur       : F-02 verifikasi berkas · F-03 verifikasi pembayaran · F-05 ekspor SIAKAD
-- Disusun oleh: Bunga Olivia (Database Officer)
-- Direview oleh: [isi nama reviewer]
-- Prinsip     : tiap prosedur = satu transaksi atomik. Gagal di tengah = batal semua.
--               Aplikasi cukup memanggil CALL ..., tanpa menulis ulang logika status.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Verifikasi satu berkas (UC-03)
--    perlu_revisi  -> pendaftaran jadi 'perlu_perbaikan' (boleh untuk >1 berkas:
--                     staf memproses semua berkas satu pendaftar tanpa terhenti)
--    semua berkas WAJIB aktif terverifikasi -> pendaftaran jadi 'terverifikasi'
--    Berkas dan pendaftaran dikunci (FOR UPDATE) agar dua staf tidak saling menimpa.
-- ---------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE sp_verifikasi_berkas(
  p_berkas_id   BIGINT,
  p_verifikator BIGINT,
  p_status      VARCHAR,          -- 'terverifikasi' | 'perlu_revisi'
  p_catatan     VARCHAR DEFAULT NULL)
LANGUAGE plpgsql AS $$
DECLARE
  v_pendaftaran BIGINT;
  v_status_lama VARCHAR;
  v_belum       INT;
BEGIN
  IF p_status NOT IN ('terverifikasi','perlu_revisi') THEN
    RAISE EXCEPTION 'Status verifikasi berkas tidak valid: %', p_status;
  END IF;

  -- hanya staf panitia yang boleh memverifikasi
  IF NOT EXISTS (SELECT 1 FROM pengguna u JOIN peran r USING (peran_id)
                 WHERE u.pengguna_id = p_verifikator AND r.kode_peran IN ('panitia','admin')) THEN
    RAISE EXCEPTION 'Pengguna % tidak berhak memverifikasi berkas', p_verifikator;
  END IF;

  -- kunci baris pendaftaran agar dua verifikator tidak saling menimpa
  SELECT b.pendaftaran_id, p.status_pendaftaran INTO v_pendaftaran, v_status_lama
  FROM berkas_pendaftaran b JOIN pendaftaran p USING (pendaftaran_id)
  WHERE b.berkas_id = p_berkas_id
  FOR UPDATE OF b, p;

  IF NOT FOUND THEN
    RAISE EXCEPTION 'Berkas % tidak ditemukan', p_berkas_id;
  END IF;
  -- 'perlu_perbaikan' tetap boleh: berkas lain milik pendaftar yang sama masih harus diperiksa
  IF v_status_lama NOT IN ('menunggu_verifikasi','perlu_perbaikan') THEN
    RAISE EXCEPTION 'Pendaftaran berstatus %, berkas tidak bisa diverifikasi', v_status_lama;
  END IF;

  UPDATE berkas_pendaftaran
     SET status_verifikasi = p_status, catatan_verifikasi = p_catatan,
         diverifikasi_oleh = p_verifikator, diverifikasi_pada = now()
   WHERE berkas_id = p_berkas_id;

  IF p_status = 'perlu_revisi' THEN
    UPDATE pendaftaran SET status_pendaftaran = 'perlu_perbaikan' WHERE pendaftaran_id = v_pendaftaran;
  ELSE
    -- jenis wajib yang belum punya berkas aktif terverifikasi
    SELECT count(*) INTO v_belum
    FROM jenis_berkas jb
    JOIN pendaftaran p ON p.pendaftaran_id = v_pendaftaran
    JOIN gelombang g   ON g.gelombang_id = p.gelombang_id AND g.kampus_id = jb.kampus_id
    LEFT JOIN v_berkas_terbaru vb ON vb.pendaftaran_id = v_pendaftaran
                                 AND vb.jenis_berkas_id = jb.jenis_berkas_id
    WHERE jb.wajib AND COALESCE(vb.status_verifikasi,'') <> 'terverifikasi';
    IF v_belum = 0 THEN
      UPDATE pendaftaran SET status_pendaftaran = 'terverifikasi' WHERE pendaftaran_id = v_pendaftaran;
    END IF;
  END IF;
END $$;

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
CREATE OR REPLACE PROCEDURE sp_verifikasi_pembayaran(
  p_pembayaran_id BIGINT,
  p_verifikator   BIGINT,
  p_status        VARCHAR,        -- 'diterima' | 'ditolak'
  p_catatan       VARCHAR DEFAULT NULL)
LANGUAGE plpgsql AS $$
DECLARE
  v_tagihan   BIGINT;
  v_jenis     VARCHAR;
  v_nominal   BIGINT;
  v_dibayar   BIGINT;
  v_daftar    BIGINT;
  v_stat_lama VARCHAR;
  v_stat_tagihan VARCHAR;
BEGIN
  IF p_status NOT IN ('diterima','ditolak') THEN
    RAISE EXCEPTION 'Status pembayaran tidak valid: %', p_status;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pengguna u JOIN peran r USING (peran_id)
                 WHERE u.pengguna_id = p_verifikator AND r.kode_peran IN ('keuangan','admin')) THEN
    RAISE EXCEPTION 'Pengguna % tidak berhak memverifikasi pembayaran', p_verifikator;
  END IF;

  SELECT t.tagihan_id, t.jenis_tagihan, t.nominal, b.nominal_dibayar, t.pendaftaran_id,
         b.status_verifikasi, t.status_tagihan
    INTO v_tagihan, v_jenis, v_nominal, v_dibayar, v_daftar, v_stat_lama, v_stat_tagihan
  FROM pembayaran b JOIN tagihan t USING (tagihan_id)
  WHERE b.pembayaran_id = p_pembayaran_id
  FOR UPDATE OF b, t;

  IF NOT FOUND THEN
    RAISE EXCEPTION 'Pembayaran % tidak ditemukan', p_pembayaran_id;
  END IF;
  IF v_stat_lama <> 'menunggu' THEN
    RAISE EXCEPTION 'Pembayaran sudah berstatus %', v_stat_lama;
  END IF;
  IF p_status = 'diterima' THEN
    IF v_stat_tagihan = 'lunas' THEN
      RAISE EXCEPTION 'Tagihan % sudah lunas oleh bukti bayar lain; tolak bukti ini sebagai dobel', v_tagihan;
    END IF;
    IF v_dibayar < v_nominal THEN
      RAISE EXCEPTION 'Nominal dibayar (%) kurang dari tagihan (%)', v_dibayar, v_nominal;
    END IF;
  END IF;

  UPDATE pembayaran
     SET status_verifikasi = p_status, catatan_verifikasi = p_catatan,
         diverifikasi_oleh = p_verifikator, diverifikasi_pada = now()
   WHERE pembayaran_id = p_pembayaran_id;

  IF p_status = 'diterima' THEN
    UPDATE tagihan SET status_tagihan = 'lunas' WHERE tagihan_id = v_tagihan;
    IF v_jenis = 'formulir' THEN
      UPDATE pendaftaran SET status_pendaftaran = 'menunggu_berkas'
       WHERE pendaftaran_id = v_daftar AND status_pendaftaran = 'menunggu_pembayaran';
    END IF;
  ELSIF v_stat_tagihan IN ('belum_bayar','menunggu_verifikasi') THEN
    -- tagihan 'lunas' / 'kedaluwarsa' sengaja tidak diubah oleh penolakan bukti
    UPDATE tagihan
       SET status_tagihan = CASE WHEN EXISTS (SELECT 1 FROM pembayaran x
                                              WHERE x.tagihan_id = v_tagihan
                                                AND x.pembayaran_id <> p_pembayaran_id
                                                AND x.status_verifikasi = 'menunggu')
                                 THEN 'menunggu_verifikasi' ELSE 'belum_bayar' END
     WHERE tagihan_id = v_tagihan;
  END IF;
END $$;

-- ---------------------------------------------------------------------
-- 3. Ekspor data ke SIAKAD (UC-07)
--    Menandai baris yang diekspor + mencatat log, dalam satu transaksi.
--    Mengembalikan ekspor_id; aplikasi lalu mengambil data dari v_ekspor_siakad
--    dengan filter ekspor_id tersebut.
-- ---------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE sp_ekspor_siakad(
  p_gelombang_id BIGINT,
  p_oleh         BIGINT,
  p_nama_file    VARCHAR,
  p_format       VARCHAR,         -- 'csv' | 'xlsx'
  INOUT p_ekspor_id BIGINT DEFAULT NULL)
LANGUAGE plpgsql AS $$
DECLARE
  v_baris INT;
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pengguna u JOIN peran r USING (peran_id)
                 WHERE u.pengguna_id = p_oleh AND r.kode_peran IN ('baak','admin')) THEN
    RAISE EXCEPTION 'Pengguna % tidak berhak mengekspor ke SIAKAD', p_oleh;
  END IF;

  -- baris yang akan diekspor: sudah divalidasi, belum pernah diekspor, di gelombang ini
  CREATE TEMP TABLE _calon_ekspor ON COMMIT DROP AS
  SELECT du.daftar_ulang_id
  FROM pendaftaran_ulang du
  JOIN pilihan_prodi pp ON pp.pilihan_id = du.pilihan_id
  JOIN pendaftaran p    ON p.pendaftaran_id = pp.pendaftaran_id
  WHERE p.gelombang_id = p_gelombang_id
    AND du.status_validasi = 'divalidasi'
    AND du.ekspor_id IS NULL
    AND du.nim IS NOT NULL
  FOR UPDATE OF du;

  SELECT count(*) INTO v_baris FROM _calon_ekspor;
  IF v_baris = 0 THEN
    RAISE EXCEPTION 'Tidak ada data baru yang siap diekspor untuk gelombang %', p_gelombang_id;
  END IF;

  INSERT INTO ekspor_siakad (gelombang_id, diekspor_oleh, nama_file, format_file, jumlah_baris)
  VALUES (p_gelombang_id, p_oleh, p_nama_file, p_format, v_baris)
  RETURNING ekspor_id INTO p_ekspor_id;

  UPDATE pendaftaran_ulang SET ekspor_id = p_ekspor_id
   WHERE daftar_ulang_id IN (SELECT daftar_ulang_id FROM _calon_ekspor);

  DROP TABLE _calon_ekspor;
END $$;
