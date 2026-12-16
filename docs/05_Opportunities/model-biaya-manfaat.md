# Model Biaya dan Manfaat — PMB Online UNH

**Fase TOGAF:** E (Opportunities and Solutions) · **Folder:** `docs/05_Opportunities`
**Disusun oleh:** Maulana Umar Al-Faroq (CEO/PO) · **Direview oleh:** [isi nama reviewer]
**Sumber:** Laporan Akhir R001 Kelompok 2 (Tabel 5.3, Tabel 6.5, subbab 6.6) dan `docs/04_Technology/tco-12-bulan.md`
**Catatan AI:** disusun dengan bantuan AI generatif dari isi laporan; wajib diungkap di refleksi individu.

> Semua angka di bawah diambil dari laporan. Angka yang belum divalidasi mitra ditandai **[asumsi]** atau **[isi dari mitra]**. Tidak ada angka baru yang ditambahkan.

## 1. Biaya per gelombang (Tabel 6.5, roadmap)

| Gelombang | Waktu | Paket kerja | Perkiraan biaya |
|---|---|---|---|
| 1 (MVP) | Des 2026 – Jan 2027 | WP-01, WP-02, WP-03 | Rp0 infrastruktur (server lokal, perangkat lunak gratis) |
| 2 | Feb–Des 2027 | WP-04, WP-05 (satu gelombang berjalan di portal; hosting di Indonesia dengan HTTPS) | ± Rp3.450.000 per tahun (hosting Rp280.000 per bulan + domain .my.id Rp90.000 per tahun, tarif RAB) |
| 3 | 2028 | WP-06 (kampus kedua, payment gateway) | ± Rp3.450.000 per tahun untuk infrastruktur yang sama; biaya payment gateway per transaksi **belum dihitung** |

## 2. Estimasi biaya infrastruktur (Tabel 5.3)

| Komponen | MVP (demo dan UAT) | Fase 2 (produksi kampus) |
|---|---|---|
| Perangkat lunak (Laravel, MySQL, phpMyAdmin, paket server lokal) | Rp0 | Rp0 |
| Server / hosting | Rp0 (laptop tim) | Rp868.000 per bulan (usulan: dua VPS Biznet Gio, produksi Rp559.000 dan staging Rp309.000; belum PPN). Server kampus belum dihitung karena belum ada data mitra |
| Domain dan HTTPS | Tidak dipakai | Domain .id ≈ Rp367.080 per tahun; Let's Encrypt Rp0 |
| Backup | Rp0 (Google Drive 15 GB) | ≈ Rp50.000 per bulan (50 GB object storage) |
| **TCO 12 bulan** | **Rp0** | **≈ Rp13,85 juta** (Opsi A; termasuk cadangan PPN 11% dan kontingensi 10%, tanpa biaya tenaga) |

> **Perlu diselaraskan:** biaya fase 2 pada Tabel 5.3 (≈ Rp13,85 juta per 12 bulan, dua VPS) tidak sama dengan Tabel 6.5 (≈ Rp3,45 juta per tahun, satu hosting). Keduanya berasal dari opsi hosting yang berbeda. Tim perlu menentukan opsi yang dipakai sebelum angka dipresentasikan.

## 3. Biaya bagi mitra (model bisnis, hipotesis BMC v0.3)

- Langganan tahunan: paket Standar **Rp15 juta per tahun** (sampai ± 3.000 pendaftar) dan biaya setup **Rp3–5 juta**. **[asumsi: belum divalidasi calon pelanggan]**

## 4. Manfaat bagi kampus (dihitung dari jam kerja yang dihemat)

| Sumber manfaat | Dasar | Jam per tahun |
|---|---|---|
| Pencocokan bukti transfer | turun dari 15–20 menit menjadi ± 5 menit per pendaftar, untuk 2.400 pendaftar | ≈ 500 jam |
| Pengetikan ulang data ke SIAKAD | ± 1.500 data tidak lagi diketik ulang | ≈ 125 jam |
| **Total** | | **≈ 625 jam** |

- Upah acuan ≈ **Rp20.000 per jam** dari UMP Jambi 2026 (Pemerintah Provinsi Jambi, 2025). **[asumsi; ganti dengan data upah dan waktu kerja mitra: isi dari mitra]**
- Nilai manfaat: 625 jam × Rp20.000 = **± Rp12,5 juta per tahun**, mendekati harga paket Standar (Rp15 juta). Angka ini batas bawah.

## 5. Perbandingan ringkas

| Komponen | Nilai | Status |
|---|---|---|
| Biaya infrastruktur MVP | Rp0 | Terbukti (Tabel 5.3) |
| Biaya langganan ke mitra | Rp15 juta per tahun + setup Rp3–5 juta | Hipotesis |
| Manfaat jam kerja | ± Rp12,5 juta per tahun | Asumsi upah |
| Biaya hosting fase 2 | ± Rp3,45 juta (Tabel 6.5) atau ≈ Rp13,85 juta (Tabel 5.3) | Perlu diselaraskan |

Pada angka laporan, manfaat jam kerja (± Rp12,5 juta) belum menutup langganan (Rp15 juta) apalagi hosting. Nilai jual produk karena itu perlu didukung manfaat lain yang belum dihitung (pengurangan salah verifikasi, kecepatan pengumuman) dan data mitra.

## 6. Keterlacakan

- BR-07 (anggaran TI terbatas; biaya MVP Rp0) → NFR-06 → Tabel 5.3.
- Roadmap → Tabel 6.5, Gambar 6.3 (Lampiran H) → paket kerja WP-01 sampai WP-06.
- Model bisnis → BMC v0.3 (`docs/01_Business`).

## 7. Yang masih perlu diisi

- [isi dari mitra] upah dan jam kerja riil panitia, jumlah pendaftar riil.
- [isi dari mitra] kesediaan membayar langganan.
- Keputusan opsi hosting fase 2 (lihat catatan di bagian 2).
