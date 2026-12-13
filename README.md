# PMB Online — Kelompok 2 · Arsitektur Sistem Perusahaan (R001)

Web Penerimaan Mahasiswa Baru (PMB) untuk Universitas Nurdin Hamzah (studi kasus simulasi). Calon mahasiswa mendaftar dan memilih 1–3 prodi, mengunggah bukti bayar formulir, mengikuti tes, lalu melihat hasil kelulusan. Prodi ditentukan otomatis dari nilai, passing grade, dan kuota. Pendaftar yang diterima mengisi daftar ulang dan mengunggah berkas, lalu datanya diekspor ke SIAKAD.

Kode aplikasi (Laravel + MySQL) ada di repositori **[ashphxia/WEB-PMB](https://github.com/ashphxia/WEB-PMB)**. Repositori ini berisi Architecture Repository (dokumen TOGAF).

Proyek ini dikerjakan sebagai role play startup berbasis **TOGAF ADM** (Fase C–H) selama Sprint Akhir P13–P16.

## Tim

| Nama | Peran utama | Domain arsitektur |
|---|---|---|
| Maulana Umar Al-Faroq | CEO / Product Owner | Business Architecture + Governance |
| Ratu Nafisah | System Analyst & UI/UX | Application Architecture (kebutuhan) |
| Bunga Olivia | Database Officer | Data Architecture |
| Rio Octara Abrialdi | Programmer | Application Architecture (implementasi) |
| Muhammad Zaki Rayhan | QA → Network/DevOps* | Technology Architecture + Security |

\* Menunggu konfirmasi dosen. Lihat [pembagian peran](docs/00_Vision/pembagian-peran.md).

## Alur PMB (to-be v3, mengikuti aplikasi — CR-06)

1. Pendaftar membuat akun, mengisi biodata, memilih jalur, jadwal tes, dan 1–3 pilihan prodi, lalu mengonfirmasi (data terkunci).
2. Pendaftar mengunggah bukti bayar formulir.
3. Admin (staf keuangan) memverifikasi bukti bayar; sistem mencatat lunas dan menetapkan ruang tes sesuai gelombang.
4. Tes seleksi luring; admin (panitia) menginput nilai.
5. Sistem menentukan prodi dalam 3 putaran (pilihan 1, 2, lalu 3) berdasarkan nilai, passing grade, dan kuota.
6. Pendaftar melihat hasil kelulusan.
7. Pendaftar yang diterima mengisi daftar ulang 6 langkah: konfirmasi kursi, data diri, orang tua, pendidikan + unggah berkas (ijazah, foto, KTP, KK, surat pernyataan), bukti bayar daftar ulang, dan tinjau/kirim.
8. Admin (BAAK) memverifikasi daftar ulang (data dan berkas).
9. Sistem mengekspor data diterima ke file CSV/Excel format impor SIAKAD, lalu BAAK mengimpornya (belum dibangun — CR-05).

Peran sistem: **pendaftar** dan **admin** (dipakai Staf Keuangan, Panitia PMB, dan BAAK).

## Fitur Must MVP (maksimal 5)

| ID | Fitur | Status di aplikasi |
|---|---|---|
| F-01 | Pendaftaran: akun, biodata, jalur, jadwal tes, 1–3 pilihan prodi | Ada |
| F-02 | Verifikasi berkas daftar ulang (data dan berkas) | Ada |
| F-03 | Pembayaran: unggah bukti, verifikasi admin, penetapan ruang tes | Ada |
| F-04 | Seleksi dan pengumuman: input nilai, penentuan prodi otomatis, hasil kelulusan | Ada |
| F-05 | Ekspor data pendaftar diterima ke format impor SIAKAD | Belum dibangun (CR-05) |

Diagram acuan: [BPMN to-be v3](docs/01_Business/bpmn/to-be-pmb-v3.bpmn) ([gambar](docs/01_Business/to-be-pmb-v3.png)), [BPMN as-is v2](docs/01_Business/bpmn/as-is-pmb-v2.bpmn), dan [use case v3](docs/03_Application/use-case-pmb-v3.drawio) ([gambar](docs/03_Application/use-case-pmb-v3.png)).

Detail prioritas ada di [backlog MoSCoW](docs/06_Governance/P13_Backlog_MoSCoW_DoD_Ketelusuran.pdf).

## Struktur repo

```
.
├── docs/                      Architecture Repository (dikumpulkan H-1 sebelum P16)
│   ├── 00_Vision/             Vision, stakeholder, team charter, pembagian peran
│   ├── 01_Business/           BPMN as-is & to-be, Business Model Canvas
│   ├── 02_Data/               ERD, kamus data, SQL (DDL, seed), migrasi
│   ├── 03_Application/        Use case, user story, wireframe, prototipe
│   ├── 04_Technology/         Topologi, deployment, keamanan, TCO
│   ├── 05_Opportunities/      Gap analysis, roadmap, rencana implementasi
│   ├── 06_Governance/         Backlog, DoD, WBS, Gantt, RACI, risiko, ADR, log CR, ProjectLibre, RAB
│   ├── 07_Evidence/           Notulen stand-up, bukti mitra, UAT, SUS
│   └── 09_Pitch/              Pitch deck final
├── src/                       Purwarupa awal; aplikasi final ada di ashphxia/WEB-PMB
├── CONTRIBUTING.md            Alur branch, commit, dan pull request
└── .github/                   Template PR dan issue
```

## Jadwal sprint

| Pertemuan | Fase | Fokus | Gate |
|---|---|---|---|
| P13 | C | Architecture Freeze & Desain Sistem | Gate 1 · Design Review |
| P14 | D | Technology Architecture & Build | Gate 2 · Build Review |
| P15 | E–F | Integrasi, UAT & Roadmap | Gate 3 · Dry-run Pitch |
| P16 | G–H | Demo Day & Penilaian Akhir | Panel 4 dosen |

## Cara menjalankan aplikasi

Aplikasi ada di [ashphxia/WEB-PMB](https://github.com/ashphxia/WEB-PMB). Ringkasnya: jalankan Apache dan MySQL (XAMPP/Laragon), buat basis data di phpMyAdmin, salin `.env.example` menjadi `.env` dan ubah `DB_CONNECTION=mysql` beserta `DB_HOST`, `DB_PORT`, `DB_DATABASE`, lalu jalankan `composer install`, `php artisan key:generate`, `php artisan migrate --seed`, dan `php artisan serve --host=0.0.0.0`.
