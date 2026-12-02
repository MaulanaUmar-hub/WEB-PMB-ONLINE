-- =====================================================================
-- PMB Online UNH · 06_uji_prosedur.sql
-- Menguji 05_prosedur.sql. Semua di dalam transaksi lalu ROLLBACK (data aman).
-- Hasil benar: setiap baris berlabel LULUS.
-- =====================================================================
SET client_min_messages = notice;
BEGIN;
DO $$
DECLARE v_b BIGINT; v_p BIGINT; v_pay BIGINT; v_e BIGINT; v_s VARCHAR; v_n INT; v_ts VARCHAR;
BEGIN
  -- P01 bukti bayar diterima -> tagihan lunas + pendaftaran maju ke menunggu_berkas
  SELECT b.pembayaran_id, t.pendaftaran_id INTO v_pay, v_p
  FROM pembayaran b JOIN tagihan t USING (tagihan_id)
  JOIN pendaftaran p USING (pendaftaran_id)
  WHERE b.status_verifikasi='menunggu' AND t.jenis_tagihan='formulir' AND p.status_pendaftaran='menunggu_pembayaran' LIMIT 1;
  CALL sp_verifikasi_pembayaran(v_pay, 5, 'diterima');
  SELECT status_pendaftaran INTO v_s FROM pendaftaran WHERE pendaftaran_id = v_p;
  RAISE NOTICE '% P01 bayar diterima -> pendaftaran = %', CASE WHEN v_s='menunggu_berkas' THEN 'LULUS' ELSE 'GAGAL' END, v_s;

  -- P02 verifikasi bayar dua kali ditolak
  BEGIN CALL sp_verifikasi_pembayaran(v_pay, 5, 'diterima'); RAISE NOTICE 'GAGAL P02 verifikasi ganda lolos';
  EXCEPTION WHEN OTHERS THEN RAISE NOTICE 'LULUS P02 verifikasi ganda ditolak -> %', SQLERRM; END;

  -- P03 verifikator non-keuangan ditolak
  BEGIN CALL sp_verifikasi_pembayaran(v_pay, 3, 'diterima'); RAISE NOTICE 'GAGAL P03 peran salah lolos';
  EXCEPTION WHEN OTHERS THEN RAISE NOTICE 'LULUS P03 peran salah ditolak -> %', SQLERRM; END;

  -- P04 berkas perlu_revisi -> pendaftaran perlu_perbaikan
  SELECT b.berkas_id, b.pendaftaran_id INTO v_b, v_p
  FROM v_berkas_terbaru b JOIN pendaftaran p USING (pendaftaran_id)
  WHERE b.status_verifikasi='menunggu' AND p.status_pendaftaran='menunggu_verifikasi' LIMIT 1;
  CALL sp_verifikasi_berkas(v_b, 3, 'perlu_revisi', 'Foto buram');
  SELECT status_pendaftaran INTO v_s FROM pendaftaran WHERE pendaftaran_id = v_p;
  RAISE NOTICE '% P04 berkas perlu_revisi -> pendaftaran = %', CASE WHEN v_s='perlu_perbaikan' THEN 'LULUS' ELSE 'GAGAL' END, v_s;

  -- P05 semua berkas wajib terverifikasi -> pendaftaran terverifikasi
  SELECT pendaftaran_id INTO v_p FROM pendaftaran WHERE status_pendaftaran='menunggu_verifikasi' LIMIT 1;
  FOR v_b IN SELECT berkas_id FROM v_berkas_terbaru WHERE pendaftaran_id=v_p AND status_verifikasi='menunggu' LOOP
    CALL sp_verifikasi_berkas(v_b, 3, 'terverifikasi');
  END LOOP;
  SELECT status_pendaftaran INTO v_s FROM pendaftaran WHERE pendaftaran_id = v_p;
  RAISE NOTICE '% P05 semua berkas OK -> pendaftaran = %', CASE WHEN v_s='terverifikasi' THEN 'LULUS' ELSE 'GAGAL' END, v_s;

  -- P06 ekspor: tidak ada data baru (semua tervalidasi sudah diekspor?) atau sukses; cek konsistensi log
  UPDATE pendaftaran_ulang SET ekspor_id = NULL WHERE ekspor_id IS NOT NULL;
  DELETE FROM ekspor_siakad;
  CALL sp_ekspor_siakad(1, 6, 'uji_siakad.csv', 'csv', v_e);
  SELECT jumlah_baris INTO v_n FROM ekspor_siakad WHERE ekspor_id = v_e;
  RAISE NOTICE '% P06 ekspor: log % baris = data % baris', CASE WHEN v_n = (SELECT count(*) FROM pendaftaran_ulang WHERE ekspor_id=v_e) AND v_n>0 THEN 'LULUS' ELSE 'GAGAL' END, v_n, (SELECT count(*) FROM pendaftaran_ulang WHERE ekspor_id=v_e);

  -- P07 ekspor ulang tanpa data baru ditolak (tidak ada ekspor ganda)
  BEGIN CALL sp_ekspor_siakad(1, 6, 'uji2.csv', 'csv', v_e); RAISE NOTICE 'GAGAL P07 ekspor ganda lolos';
  EXCEPTION WHEN OTHERS THEN RAISE NOTICE 'LULUS P07 ekspor ganda ditolak -> %', SQLERRM; END;
  -- P08 tolak bukti DOBEL: tagihan yang sudah lunas tidak boleh kembali belum_bayar
  SELECT t.tagihan_id INTO v_p FROM pembayaran b JOIN tagihan t USING (tagihan_id)
   WHERE b.status_verifikasi='diterima' AND t.status_tagihan='lunas' LIMIT 1;
  INSERT INTO pembayaran (tagihan_id, path_bukti, nominal_dibayar, tanggal_transfer)
    SELECT tagihan_id, 'uploads/dobel.jpg', nominal, current_date FROM tagihan WHERE tagihan_id = v_p
    RETURNING pembayaran_id INTO v_pay;
  CALL sp_verifikasi_pembayaran(v_pay, 5, 'ditolak', 'Bukti dobel');
  SELECT status_tagihan INTO v_s FROM tagihan WHERE tagihan_id = v_p;
  RAISE NOTICE '% P08 tolak bukti dobel -> tagihan tetap = %', CASE WHEN v_s='lunas' THEN 'LULUS' ELSE 'GAGAL' END, v_s;

  -- P09 terima bukti kedua untuk tagihan lunas -> ditolak dengan pesan jelas (bukan error constraint)
  INSERT INTO pembayaran (tagihan_id, path_bukti, nominal_dibayar, tanggal_transfer)
    SELECT tagihan_id, 'uploads/dobel2.jpg', nominal, current_date FROM tagihan WHERE tagihan_id = v_p
    RETURNING pembayaran_id INTO v_pay;
  BEGIN CALL sp_verifikasi_pembayaran(v_pay, 5, 'diterima'); RAISE NOTICE 'GAGAL P09 terima ganda lolos';
  EXCEPTION WHEN OTHERS THEN
    RAISE NOTICE '% P09 terima ganda ditolak -> %', CASE WHEN SQLERRM LIKE '%sudah lunas%' THEN 'LULUS' ELSE 'GAGAL (pesan bukan dari prosedur)' END, SQLERRM; END;

  -- P10 dua bukti menunggu untuk satu tagihan: tolak satu -> tagihan tetap menunggu_verifikasi
  SELECT t.tagihan_id INTO v_p FROM tagihan t WHERE t.status_tagihan='menunggu_verifikasi'
     AND EXISTS (SELECT 1 FROM pembayaran b WHERE b.tagihan_id=t.tagihan_id AND b.status_verifikasi='menunggu') LIMIT 1;
  INSERT INTO pembayaran (tagihan_id, path_bukti, nominal_dibayar, tanggal_transfer)
    SELECT tagihan_id, 'uploads/kedua.jpg', nominal, current_date FROM tagihan WHERE tagihan_id = v_p;
  SELECT pembayaran_id INTO v_pay FROM pembayaran WHERE tagihan_id = v_p AND status_verifikasi='menunggu' ORDER BY pembayaran_id LIMIT 1;
  CALL sp_verifikasi_pembayaran(v_pay, 5, 'ditolak', 'Buram');
  SELECT status_tagihan INTO v_s FROM tagihan WHERE tagihan_id = v_p;
  RAISE NOTICE '% P10 masih ada bukti lain menunggu -> tagihan = %', CASE WHEN v_s='menunggu_verifikasi' THEN 'LULUS' ELSE 'GAGAL' END, v_s;

  -- P11 staf menandai DUA berkas perlu_revisi pada satu pendaftar (skenario UAT: KTP & ijazah buram)
  SELECT pendaftaran_id INTO v_p FROM pendaftaran WHERE status_pendaftaran='menunggu_verifikasi' ORDER BY pendaftaran_id LIMIT 1;
  FOR v_b IN SELECT berkas_id FROM v_berkas_terbaru WHERE pendaftaran_id=v_p AND status_verifikasi='menunggu' ORDER BY berkas_id LIMIT 2 LOOP
    CALL sp_verifikasi_berkas(v_b, 3, 'perlu_revisi', 'Buram');
  END LOOP;
  SELECT count(*), min(status_pendaftaran) INTO v_n, v_s FROM v_berkas_terbaru b JOIN pendaftaran p USING (pendaftaran_id)
   WHERE b.pendaftaran_id = v_p AND b.status_verifikasi='perlu_revisi';
  RAISE NOTICE '% P11 dua berkas perlu_revisi -> % berkas, pendaftaran = %', CASE WHEN v_n=2 AND v_s='perlu_perbaikan' THEN 'LULUS' ELSE 'GAGAL' END, v_n, v_s;
END $$;
ROLLBACK;
