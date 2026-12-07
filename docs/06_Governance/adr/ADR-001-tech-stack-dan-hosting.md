# ADR-001: Tech stack infrastruktur dan hosting PMB Online

> Disusun oleh: Muhammad Zaki Rayhan (Network/DevOps) bersama Rio Octara Abrialdi (Programmer) dan Bunga Olivia (Database) · Direview oleh: Rio Octara Abrialdi · Disetujui CEO: **belum** (menunggu Maulana Umar Al-Faroq) · v0.1 (draf) · 6 Desember 2026

## Status
**Diusulkan.** Berubah menjadi *Diterima* setelah CEO menyetujui di PR. Baris bertanda `[isi Rio]` dan `[isi Bunga]` wajib dilengkapi pemilik domainnya sebelum persetujuan, karena keputusan runtime aplikasi dan mesin database bukan wewenang Network.

## Konteks
Keputusan ini harus menjawab kebutuhan berikut dari [Architecture Vision](../../00_Vision/architecture-vision-v1.0.md) dan [backlog](../backlog-moscow.md):

| Kebutuhan | Sumber | Konsekuensi ke teknologi |
|---|---|---|
| Satu database terpusat sebagai sumber data | Prinsip 1 | Satu node database, bukan data tersebar |
| Akses per peran (pendaftar, verifikator, admin) | Prinsip 2 | Kontrol akses di aplikasi; server hanya bisa diakses tim lewat kunci SSH |
| Berkas identitas (ijazah, KTP/KK) dilindungi, akses tercatat | Prinsip 3, R-07, F-01/F-02 | HTTPS wajib, folder unggahan di luar webroot, backup terenkripsi, data asli tidak masuk repo |
| Bisa diselesaikan dari ponsel | Prinsip 4, F-01 | Sertifikat TLS valid (browser ponsel menolak sertifikat tidak tepercaya), batas unggahan wajar |
| Siap tumbuh ke banyak kampus | Prinsip 5, C-03 | Server bisa dinaikkan spesifikasinya (vertical scaling) tanpa mengubah arsitektur |
| Demo tidak boleh gagal karena internet atau server | R-04 | Jalur LAN cadangan, backup yang terbukti bisa dipulihkan |
| Backup harus bisa dipulihkan dalam 15 menit pada simulasi insiden P15 | PDF sprint P15, R-08 | Backup terenkripsi + skrip restore yang sudah diuji |

## Opsi yang dipertimbangkan

Biaya adalah estimasi 12 bulan dari [tco-12-bulan.md](../../04_Technology/tco-12-bulan.md) (sudah termasuk cadangan PPN 11% dan kontingensi 10%, tanpa biaya tenaga). Harga vendor diambil dari halaman resmi per 5–6 Desember 2026 dan harus diverifikasi ulang saat membeli.

| Opsi | Kelebihan | Kekurangan | Biaya 12 bulan |
|---|---|---|---|
| **A. VPS di Indonesia** (Biznet Gio NEO Lite Pro + object storage Biznet) | Data tetap di Indonesia (mendukung argumen kepatuhan UU PDP); latensi rendah ke pengguna kampus; tagihan Rupiah, tanpa risiko kurs | Harga di halaman adalah harga setelah diskon langganan tahunan, jadi ada komitmen setahun; tidak ada backup terkelola, kita membuatnya sendiri | ≈ Rp13,85 juta |
| **B. Cloud di Singapura** (DigitalOcean Droplet + Spaces) | Backup terkelola tersedia (harian 30% dari harga droplet); dokumentasi dan ekosistem luas; bisa bayar bulanan | Tagihan USD, rentan kurs (selisih ±10% kurs ≈ ±Rp1,4 juta); data berada di luar Indonesia; ketersediaan region Singapura untuk Spaces belum terverifikasi dari halaman harga | ≈ Rp14,05 juta (kurs Rp18.400) |
| C. Server di kampus mitra (on-premise) | Biaya langganan nol; data di bawah kendali kampus | Bergantung pada tim IT kampus; listrik, jaringan, dan akses fisik di luar kendali kita; belum ada data dari mitra | [isi dari mitra] |

Selisih biaya A dan B hanya sekitar 1,4%, jadi biaya **bukan** pembeda. Pembedanya adalah lokasi data, risiko kurs, dan komitmen kontrak.

## Keputusan

**Dipilih (usulan): Opsi A untuk produksi/demo dan staging, dengan jalur LAN sebagai cadangan demo.** Alasannya:

1. Berkas identitas pendaftar adalah data pribadi; menyimpannya di Indonesia memperkuat jawaban saat dosen Teknologi & Keamanan bertanya soal UU PDP. Catatan: pernyataan "UU PDP compliant" di halaman vendor adalah klaim vendor, bukan jaminan hukum; kita tidak boleh mengulanginya sebagai fakta di pitch.
2. Tagihan Rupiah membuat TCO stabil untuk model biaya CEO (slide 9).
3. Selisih biaya dengan Opsi B kecil, sehingga tidak ada alasan menukar lokasi data dengan penghematan.

Opsi B tetap menjadi cadangan jika Opsi A gagal dibeli atau tidak tersedia. Opsi C ditunda sampai ada data dari tim IT kampus mitra.

### Komponen stack (bagian infrastruktur diputuskan Network; bagian lain diisi pemiliknya)

| Lapisan | Pilihan | Pemutus | Alasan singkat |
|---|---|---|---|
| Sistem operasi | Ubuntu Server 24.04 LTS | Zaki | LTS, pembaruan keamanan panjang, dokumentasi luas |
| Web server / reverse proxy | Nginx | Zaki | Terminasi TLS, pembatas laju login, header keamanan di satu tempat |
| Sertifikat TLS | Let's Encrypt via certbot (perpanjangan otomatis) | Zaki | Gratis, dipercaya semua browser ponsel |
| Firewall & proteksi brute-force | UFW + Fail2ban | Zaki | Hanya 80/443 publik; SSH dibatasi |
| Akses admin | SSH kunci saja, root dimatikan | Zaki | Menutup serangan tebak sandi |
| Backup | Skrip `backup.sh` → enkripsi GPG → rclone ke object storage, timer systemd harian | Zaki dengan Bunga | RPO 24 jam, RTO target 15 menit |
| Runtime / framework aplikasi | `[isi Rio]` | Rio | Harus mendengarkan di `127.0.0.1:8000` di belakang Nginx (atau beri tahu Zaki port lain) |
| Mesin database | `[isi Bunga]` (MySQL atau PostgreSQL, sesuai DDL) | Bunga | Skrip backup mendukung keduanya lewat `DB_ENGINE` |
| Penyimpanan unggahan | Folder `/srv/pmb/uploads` di luar webroot, dilayani lewat aplikasi setelah cek peran | Rio dengan Zaki | Berkas identitas tidak boleh diakses lewat URL langsung |
| Deploy | `git pull` dari `dev` (staging) dan `main` (produksi) lewat SSH, dengan skrip yang dicatat di runbook | Zaki dengan Rio | Sederhana dan bisa dijelaskan oleh semua anggota; CI/CD ditunda ke roadmap |

## Konsekuensi

- **Data:** backup berisi data pribadi, jadi wajib terenkripsi. Kunci privat GPG **tidak** disimpan di server; dipegang Zaki dan Bunga secara terpisah. Di repo dan di staging hanya data dummy atau anonim.
- **Aplikasi:** Rio harus menyediakan port lokal, batas ukuran unggahan (usulan 5 MB per berkas), dan penyajian berkas lewat cek peran. Detailnya ada di [checklist keamanan](../../04_Technology/checklist-keamanan.md).
- **Teknologi:** dua node (staging dan produksi/demo) plus object storage. Jalur LAN memakai laptop demo dan router portabel.
- **Jadwal:** staging harus hidup sebelum Gate 2; produksi/demo, HTTPS, dan backup terjadwal sebelum Gate 3. Pembelian VPS memerlukan keputusan tim paling lambat sebelum langkah provisioning di [runbook](../../04_Technology/runbook-deploy.md).
- **Biaya:** lihat [TCO](../../04_Technology/tco-12-bulan.md). Jika tim memakai satu server untuk staging dan demo selama masa sprint, biaya tahun pertama turun, tetapi pemisahan staging dari produksi tetap dianjurkan sebelum ada data pendaftar nyata.
- **Risiko baru yang perlu masuk [register risiko](../risk-register.md):** harga vendor berubah atau tidak tersedia (pemilik Zaki); kunci privat GPG hilang sehingga backup tidak bisa dibuka (pemilik Zaki dan Bunga).
