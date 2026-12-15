# Catatan konversi PostgreSQL → MySQL 8 (v1.1)

Diuji di MySQL 8.0.46: skema + seed (jumlah baris sama dengan header seed), `03_cek_data` (semua cek B = 0 baris),
`04_uji_constraint` 18/18 LULUS, `06_uji_prosedur` 11/11 LULUS, backup → restore 20 tabel cocok, uji konkurensi LULUS.

## Sesuai tabel
| File | Perubahan |
|---|---|
| 01_schema.sql | `GENERATED ALWAYS AS IDENTITY` → `AUTO_INCREMENT`; `TIMESTAMPTZ` → `DATETIME`; regex `~` → `REGEXP`; unique index parsial → kolom bantu `tagihan_diterima` (generated, STORED) + `UNIQUE`; `urutan IN (1,2)` → `(1,2,3)` (CR-06) |
| 02_seed.sql | `OVERRIDING SYSTEM VALUE` dihapus; blok `setval` dibuang (MySQL menyesuaikan AUTO_INCREMENT sendiri) |
| 05_prosedur.sql | `plpgsql` → `DELIMITER //` + `CREATE PROCEDURE … BEGIN … END`; `RAISE EXCEPTION` → `SIGNAL SQLSTATE '45000'` |
| 04_uji_constraint.sql | Ditulis ulang untuk MySQL (U03 diubah: urutan 4 ditolak; ditambah U03b: urutan 3 diterima) |
| 07/08/09 *.sh | `pg_dump/pg_restore/psql` → `mysqldump/mysql` |

## Tambahan yang WAJIB (tidak ada di tabel, tapi tanpa ini tidak jalan/salah)
1. **Foreign key**: MySQL mengabaikan diam-diam `REFERENCES` inline di kolom → 30 FK ditulis eksplisit (`CONSTRAINT fk_… FOREIGN KEY`).
2. **View `v_berkas_terbaru`**: `DISTINCT ON` tidak ada di MySQL → `ROW_NUMBER() OVER (…)`.
3. **`06_uji_prosedur.sql`** ikut dikonversi (blok `DO $$` tidak ada di MySQL → prosedur sementara).
4. `BEGIN/COMMIT` dihapus dari skema (DDL MySQL commit otomatis); `DROP TABLE … CASCADE` → `FOREIGN_KEY_CHECKS=0` + `DROP VIEW`.
5. Subquery `UPDATE` ke tabel yang sama dibungkus tabel turunan (error 1093) pada uji constraint.

## Perubahan perilaku yang perlu diketahui tim aplikasi
- **Prosedur memakai transaksi pemanggil.** Panggil di dalam `START TRANSACTION … COMMIT` (Laravel: `DB::transaction`). Tanpa itu tiap pernyataan commit sendiri dan kunci baris `FOR UPDATE` tidak bertahan.
- **Parameter tanpa DEFAULT**: `CALL sp_verifikasi_berkas(id, staf, 'terverifikasi', NULL)` — argumen ke-4 wajib (boleh NULL).
- `sp_ekspor_siakad` mengembalikan id lewat parameter OUT: `CALL sp_ekspor_siakad(1, 6, 'x.csv', 'csv', @id);`
- **Zona waktu**: DATETIME tidak menyimpan zona. Set server/Laravel ke `+07:00`.
- Backup sekarang `.sql.gz` (bukan `.dump`); kata sandi lewat `MYSQL_PWD` atau `~/.my.cnf`.
- Collation default MySQL tidak membedakan huruf besar/kecil: `UNIQUE` pada email menganggap `A@x.com` = `a@x.com`.

## Belum dikerjakan
- `ERD_PMB_Online_UNH_v1.3.drawio` (+PNG): **tidak ada di kedua zip**. `ERD_Physical_PMB.drawio.png` yang ada adalah ERD aplikasi Laravel (users, biodata, …), bukan ERD PostgreSQL 14 tabel ini. Untuk v1.4: judul "ERD Fisik (MySQL)", `TIMESTAMPTZ`→`DATETIME`, hapus `GENERATED ALWAYS`, tambah kolom `pembayaran.tagihan_diterima`, `urutan` IN (1,2,3), catatan versi "v1.4: DBMS MySQL 8".
