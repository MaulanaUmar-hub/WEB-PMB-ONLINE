# Log Change Request (CR) — PMB Online UNH

**Fase TOGAF:** H (Architecture Change Management) · **Folder:** `docs/06_Governance`
**Disusun oleh:** Maulana Umar Al-Faroq (CEO/PO) · **Direview oleh:** [isi nama reviewer]
**Sumber:** Laporan Akhir R001 Kelompok 2, Tabel 7.2 dan subbab 7.2
**Catatan AI:** disusun dengan bantuan AI generatif dari isi laporan; wajib diungkap di refleksi individu.

**Alur CR:** catat → analisis dampak → putuskan → komunikasikan. Batas fitur Must adalah 5; permintaan di luar itu diproses lewat CR, tidak langsung diterima.

## Ringkasan

| ID | Tanggal | Keputusan | Diputuskan oleh |
|---|---|---|---|
| CR-01 | 25 Nov 2026 | Diterima sebagian | CEO |
| CR-02 | 24 Nov 2026 | Ditunda ke fase 2 | CEO |
| CR-03 | 24 Nov 2026 | Diterima | CEO |
| CR-04 | 30 Nov 2026 | Diterima | CEO bersama Programmer, Database, Network |
| CR-05 | 13 Des 2026 | Diterima | CEO |
| CR-06 | 13 Des 2026 | Diterima (aplikasi menjadi acuan) | CEO dan Programmer |
| CR-07 | 13 Des 2026 | Diterima | CEO |

## Rincian

### CR-01 — Kartu Kejutan Pasar P14: jalur beasiswa
- **Pemicu:** Rektor menambah jalur beasiswa dengan berkas tambahan dan alur verifikasi berbeda.
- **Dampak:** menambah jenis berkas, cabang verifikasi di BPMN to-be, use case, FR, dan kasus uji; melampaui batas lima Must. Data jalur sudah tersimpan per pendaftar (kolom jalur di `data_pendaftar`).
- **Keputusan:** diterima sebagian. Beasiswa menjadi pilihan jalur (sudah ada di aplikasi, termasuk isian KIP saat daftar ulang); berkas tambahan dan alur verifikasi khusus ditunda ke fase 2.

### CR-02 — Wireframe tes seleksi online (CBT)
- **Pemicu:** wireframe T01–T03 dan D07 dibuat padahal CBT berstatus Won't.
- **Dampak:** butuh tabel bank soal, sesi, dan jawaban; melampaui 5 Must.
- **Keputusan:** ditunda ke fase 2; skor tes diinput manual.

### CR-03 — Daftar ulang online (UC08)
- **Pemicu:** daftar ulang online di luar 5 Must, tetapi menjadi sumber data F-05.
- **Dampak:** tabel `pendaftaran_ulang` dipertahankan; wireframe daftar ulang 6 tahap.
- **Keputusan:** diterima; daftar ulang dibangun 6 langkah sebagai bagian F-02 (lihat CR-06).

### CR-04 — Proyek tanpa uang nyata (PostgreSQL → MySQL, Railway → server lokal)
- **Pemicu:** proyek tidak boleh mengeluarkan uang nyata; Railway berbayar.
- **Dampak:** DBMS PostgreSQL → MySQL + phpMyAdmin; hosting Railway → server lokal; skrip 01–09, Bab 4–5, topologi, TCO.
  - Data: tipe kolom, indeks unik parsial, dan prosedur dikonversi; model logis tidak berubah.
  - Aplikasi: kecil, Laravel cukup diarahkan ke koneksi mysql.
  - Teknologi: tidak ada URL publik dan HTTPS selama MVP; backup dijadwalkan sendiri di laptop server.
  - Jadwal: konversi dan uji ulang prosedur ± 3 jam (estimasi; **[konfirmasi dari Bunga/Rio]**).
- **Keputusan:** diterima; biaya infrastruktur MVP menjadi nol. Terkait ADR-01 dan ADR-03 (revisi), risiko R-11 dan R-12.

### CR-05 — Ekspor SIAKAD belum dibangun saat feature freeze
- **Pemicu:** saat freeze, ekspor SIAKAD (F-05) belum ada.
- **Dampak:** data diterima masih disalin manual ke SIAKAD; TC-08 belum bisa diuji; K3 belum tercapai.
- **Keputusan:** diterima. Programmer membangun "Kirim ke SIAKAD" (15 Des 2026) yang menulis langsung ke basis data SIAKAD simulasi, bukan file seperti ADR-05; TC-08 diuji QA.

### CR-06 — Aplikasi memakai alur berbeda dari rancangan P13
- **Pemicu:** aplikasi Programmer memakai 1–3 pilihan prodi dengan penentuan otomatis, ruang tes saat bayar diverifikasi, berkas diunggah saat daftar ulang, dan satu peran admin untuk semua staf.
- **Dampak:** BPMN to-be dan use case v3, FR-01 sampai FR-08, komponen APP, route, status fitur, kasus uji.
- **Keputusan:** diterima; aplikasi menjadi acuan.

### CR-07 — UAT tiga pengguna proksi tidak dilaksanakan
- **Pemicu:** UAT dibatalkan.
- **Dampak:** subbab 6.4, Lampiran D, Ringkasan Eksekutif, Tabel 6.5, dan 8.1. Kasus uji TC-01 sampai TC-10 dijalankan tim sebagai uji fungsional; kegunaan diukur dengan kuesioner SUS lewat Google Form.
- **Keputusan:** diterima.

## Keterlacakan

CR → artefak terdampak: BPMN (`docs/01_Business/bpmn`), use case (`docs/03_Application`), ERD dan skrip (`docs/02_Data`), topologi dan TCO (`docs/04_Technology`), ADR (`docs/06_Governance/adr`).
