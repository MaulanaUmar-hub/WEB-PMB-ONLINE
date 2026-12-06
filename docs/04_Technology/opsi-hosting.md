# Opsi Hosting — PMB Online

> Disusun oleh: Muhammad Zaki Rayhan (Network/DevOps + QA) · Direview oleh: Rio Octara Abrialdi (Programmer) · Disetujui CEO: **belum** (menunggu Maulana Umar Al-Faroq) · v0.1 (draf) · 6 Desember 2026
>
> Kait ke dokumen lain: keputusan di [ADR-001](../06_Governance/adr/ADR-001-tech-stack-dan-hosting.md) · rincian biaya di [TCO 12 bulan](tco-12-bulan.md) · kebutuhan di [kebutuhan non-fungsional](kebutuhan-non-fungsional.md) · topologi di [topologi & IP plan](topologi-final-ip-plan.md).
>
> **Harga adalah estimasi dari halaman vendor yang dibaca pada 5–6 Desember 2026 dan bisa berubah.** Verifikasi ulang saat membeli. Biaya adalah biaya tunai 12 bulan termasuk cadangan PPN 11% dan kontingensi 10%, tanpa biaya tenaga.

## 1. Kebutuhan yang harus dipenuhi hosting

Diturunkan dari [kebutuhan non-fungsional](kebutuhan-non-fungsional.md) dan ADR-001.

| Kebutuhan | Konsekuensi untuk pilihan hosting |
|---|---|
| Satu database terpusat; aplikasi dan database hanya di localhost | Satu node produksi dengan akses root/SSH penuh (bukan hosting bersama) |
| Berkas identitas dilindungi (R-07), HTTPS wajib | Bisa memasang Nginx, certbot (Let's Encrypt), dan firewall sendiri; lokasi data menjadi bahan pertimbangan UU PDP |
| Bisa diselesaikan dari ponsel | Sertifikat TLS valid dan latensi baik ke pengguna di Indonesia |
| Pilot ≈ 2.000 pendaftar, ≈ 100 pengguna bersamaan, ≈ 12 GB unggahan | Produksi minimal 2 vCPU / 4 GB RAM / 60 GB disk; staging 1 vCPU / 2 GB RAM |
| Backup terenkripsi dan bisa dipulihkan dalam 15 menit (simulasi P15) | Object storage offsite untuk salinan backup |
| Demo tidak boleh gagal karena internet atau server (R-04) | Jalur LAN cadangan; opsi hosting tidak menjadi satu-satunya jalur demo |
| Siap tumbuh ke banyak kampus | Server bisa dinaikkan spesifikasinya (vertical scaling) |

## 2. Ringkasan dua opsi utama

| | **Opsi A — VPS di Indonesia** | **Opsi B — Cloud Singapura** |
|---|---|---|
| Penyedia | Biznet Gio NEO Lite Pro + NEO Object Storage | DigitalOcean Droplet + Spaces |
| Server produksi | MS.4.2: 2 vCPU / 4 GB / 60 GB NVMe, Rp559.000/bulan | Droplet 4 GB (2 vCPU), $24/bulan |
| Server staging | SS.2.1: 1 vCPU / 2 GB / 40 GB NVMe, Rp309.000/bulan | Droplet 2 GB (1 vCPU), $12/bulan |
| Penyimpanan offsite | 50 GB × Rp1.000/GB/bulan | Spaces $5/bulan (250 GiB termasuk) |
| Backup terkelola | Tidak ada; dibuat sendiri dengan skrip tim | Ada (harian 30% harga droplet untuk produksi, mingguan 20% untuk staging) |
| Mata uang | Rupiah | USD (kurs asumsi Rp18.400) |
| Lokasi data | Indonesia (menurut halaman vendor) | Singapura (ketersediaan Spaces di region Singapura belum terverifikasi) |
| Komitmen | Harga yang tampil mengandaikan langganan tahunan | Bisa bulanan (menurut halaman harga) |
| **Total tunai 12 bulan** | **≈ Rp13,85 juta** | **≈ Rp14,05 juta** |
| Termasuk tenaga operasional (4 jam/bulan × Rp50.000) | ≈ Rp16,25 juta | ≈ Rp16,45 juta |

Selisih biaya A dan B hanya sekitar **1,4%**, jadi biaya bukan pembeda. Pembedanya adalah lokasi data, risiko kurs, dan komitmen kontrak.

## 3. Opsi A — VPS di Indonesia (Biznet Gio)

### Rincian biaya 12 bulan

| Komponen | Hitungan | Biaya |
|---|---|---|
| VPS produksi MS.4.2 | Rp559.000 × 12 | Rp6.708.000 |
| VPS staging SS.2.1 | Rp309.000 × 12 | Rp3.708.000 |
| Object storage offsite | 50 GB × Rp1.000 × 12 | Rp600.000 |
| **Subtotal hosting dan storage** | | **Rp11.016.000** |
| Cadangan PPN 11% | | Rp1.211.760 |
| Domain `.id` | $19,95 × Rp18.400 | Rp367.080 |
| Kontingensi 10% | dari subtotal Rp12.594.840 | Rp1.259.484 |
| **Total tunai** | | **≈ Rp13.854.324** |

### Kelebihan

- Data tetap di Indonesia, mendukung argumen perlindungan data pribadi saat ditanya dosen Teknologi & Keamanan.
- Latensi rendah ke pengguna kampus.
- Tagihan Rupiah, sehingga TCO stabil dan tidak terkena risiko kurs.

### Kekurangan dan risiko

- Harga di halaman adalah harga setelah diskon langganan tahunan, jadi ada komitmen setahun; harga bulanan tanpa komitmen belum diketahui dan kemungkinan lebih tinggi.
- Tidak ada backup terkelola; tim membuat sendiri (`backup.sh`, enkripsi GPG, rclone ke object storage).
- Halaman vendor tidak menyebut apakah harga sudah termasuk PPN; cadangan 11% dipasang agar anggaran tidak kurang.
- Pernyataan "UU PDP compliant" di halaman vendor adalah klaim vendor, bukan jaminan hukum; jangan diulang sebagai fakta di pitch.

## 4. Opsi B — Cloud di Singapura (DigitalOcean)

### Rincian biaya 12 bulan (kurs Rp18.400)

| Komponen | Hitungan (USD) | Rupiah |
|---|---|---|
| Droplet produksi 4 GB (2 vCPU) | $24 × 12 = $288,00 | Rp5.299.200 |
| Droplet staging 2 GB (1 vCPU) | $12 × 12 = $144,00 | Rp2.649.600 |
| Backup harian produksi (30%) | $7,20 × 12 = $86,40 | Rp1.589.760 |
| Backup mingguan staging (20%) | $2,40 × 12 = $28,80 | Rp529.920 |
| Spaces object storage | $5 × 12 = $60,00 | Rp1.104.000 |
| **Subtotal hosting dan storage** | **$607,20** | **Rp11.172.480** |
| Cadangan PPN 11% | | Rp1.228.973 |
| Domain `.id` | $19,95 | Rp367.080 |
| Kontingensi 10% | dari subtotal Rp12.768.533 | Rp1.276.853 |
| **Total tunai** | | **≈ Rp14.045.386** |

### Sensitivitas kurs

| Kurs | Total tunai Opsi B |
|---|---|
| Rp16.560 (−10%) | ≈ Rp12.640.847 |
| Rp18.400 (dasar) | ≈ Rp14.045.386 |
| Rp20.240 (+10%) | ≈ Rp15.449.925 |

Opsi A tidak terkena sensitivitas kurs karena tagihan Rupiah.

### Kelebihan

- Backup terkelola tersedia sebagai lapisan tambahan di atas skrip tim.
- Dokumentasi dan ekosistem luas.
- Bisa dibayar bulanan, sehingga komitmen lebih fleksibel.

### Kekurangan dan risiko

- Tagihan USD: selisih kurs ±10% berarti kira-kira ±Rp1,4 juta.
- Data berada di luar Indonesia, melemahkan argumen perlindungan data pribadi.
- Ketersediaan region Singapura untuk Spaces **belum terverifikasi** dari halaman harga.

## 5. Opsi C — Server di kampus mitra (on-premise), ditunda

| Aspek | Keterangan |
|---|---|
| Biaya langganan | Nol |
| Kelebihan | Data di bawah kendali kampus; tidak ada biaya sewa |
| Kekurangan | Bergantung pada tim IT kampus; listrik, jaringan, dan akses fisik di luar kendali tim; belum ada data dari mitra |
| Biaya 12 bulan | `[isi dari mitra]` |
| Status | **Ditunda** sampai tim IT kampus memberi data (spesifikasi, jaringan, SLA, kebijakan akses) |

Opsi C tetap layak dibahas dengan mitra, tetapi tidak bisa dibandingkan angka-ke-angka dengan A dan B sebelum data masuk.

## 6. Perbandingan berdasarkan kriteria

Skala: ● kuat · ◐ sedang · ○ lemah. Penilaian adalah pendapat Network berdasarkan data di atas, bukan skor resmi.

| Kriteria | Opsi A | Opsi B | Opsi C |
|---|---|---|---|
| Biaya tunai 12 bulan | ● ≈ Rp13,85 juta | ● ≈ Rp14,05 juta | ● nol langganan (data mitra belum ada) |
| Kepastian biaya (kurs, komitmen) | ● Rupiah; ◐ komitmen tahunan | ○ rentan kurs | ◐ belum diketahui |
| Lokasi data dan argumen UU PDP | ● Indonesia | ○ Singapura | ● di kampus |
| Latensi ke pengguna di Indonesia | ● | ◐ | ● (jaringan kampus) |
| Backup | ◐ buat sendiri | ● terkelola + skrip tim | ○ buat sendiri, bergantung perangkat kampus |
| Fleksibilitas kontrak | ◐ setahun | ● bulanan | ● |
| Kendali tim atas server | ● | ● | ○ bergantung tim IT kampus |
| Kesiapan untuk Gate 2 dan 3 | ● | ● | ○ belum ada data |
| Skalabilitas ke banyak kampus | ● naik paket | ● naik paket | ○ terbatas perangkat kampus |

## 7. Rekomendasi

**Usulan: Opsi A untuk produksi/demo dan staging, dengan jalur LAN sebagai cadangan demo.** Alasan:

1. Berkas identitas pendaftar adalah data pribadi; menyimpannya di Indonesia memperkuat jawaban soal UU PDP (tanpa mengulang klaim vendor sebagai fakta).
2. Tagihan Rupiah membuat TCO stabil untuk model biaya CEO (slide 9).
3. Selisih biaya dengan Opsi B kecil, jadi tidak ada alasan menukar lokasi data dengan penghematan.

**Opsi B sebagai cadangan** bila Opsi A gagal dibeli atau tidak tersedia. **Opsi C ditunda** sampai ada data dari tim IT mitra.

Status: usulan sampai CEO menyetujui di PR. Setelah disetujui, ADR-001 berubah dari *Diusulkan* menjadi *Diterima*. Bagian runtime aplikasi (`[isi Rio]`) dan mesin database (`[isi Bunga]`) di ADR-001 harus dilengkapi pemiliknya sebelum persetujuan.

## 8. Biaya nyata sampai Demo Day

Biaya sprint jauh di bawah TCO 12 bulan karena hanya sekitar satu bulan berjalan.

| Pilihan | Perkiraan biaya |
|---|---|
| Opsi A, dua server selama satu periode tagihan | Rp309.000 + Rp559.000 = Rp868.000 (belum PPN; syarat tagihan bulanan harus dicek) |
| Opsi B, dua server plus backup dan Spaces, satu bulan | ≈ Rp931.040 |
| Satu server untuk staging sekaligus demo | Sekitar separuh angka di atas; dianjurkan hanya selama sprint, dipisah lagi sebelum data pendaftar nyata |
| Jalur LAN di laptop | Rp0 server; hanya kuota atau router |

## 9. Cara memakai angka ini

- **CEO (slide 9, model biaya dan manfaat):** pakai ≈ Rp13,85 juta per tahun per kampus sebagai biaya infrastruktur dasar. Biaya per kampus turun jika beberapa kampus berbagi satu platform (C-03, roadmap).
- **Business Model Canvas, blok Cost Structure:** acu ke dokumen ini dan TCO untuk baris hosting dan domain.
- **Pitch slide 6 (Technology Architecture):** sebut dua opsi, alasan memilih A, dan bahwa angka adalah estimasi dengan asumsi tertulis.

## 10. Risiko hosting yang perlu masuk register risiko

| Risiko | Dampak | Mitigasi | Pemilik |
|---|---|---|---|
| Harga vendor berubah atau paket tidak tersedia saat membeli | Anggaran meleset, jadwal provisioning mundur | Verifikasi ulang harga sebelum membeli; Opsi B sebagai cadangan | Zaki |
| Satu vendor untuk server dan storage gagal | Server dan backup hilang bersamaan | Simpan salinan kedua di penyedia lain atau salinan berkala ke penyimpanan tim | Zaki dan Bunga |
| Kunci privat GPG hilang | Backup tidak bisa dibuka | Kunci dipegang dua orang secara terpisah, di luar server | Zaki dan Bunga |
| Pembelian atau perpanjangan VPS jatuh tempo sebelum Demo Day | Demo gagal | Cek jatuh tempo di [checklist kesiapan demo](checklist-kesiapan-demo.md) §5 | Zaki |

## 11. Yang belum terverifikasi

1. Apakah harga Biznet sudah termasuk PPN, dan berapa harga bulanan tanpa langganan tahunan.
2. Ketersediaan region Singapura untuk DigitalOcean Spaces.
3. Syarat paket gratis layanan uptime monitor yang akan dipakai.
4. Harga domain `.my.id` atau `.ac.id` (tidak ditemukan di halaman yang dibaca); subdomain dari kampus mitra adalah pilihan termurah dan membuat biaya domain nol.
5. Opsi C: menunggu data dari tim IT kampus mitra.
6. Persetujuan CEO untuk pembelian VPS, yang diperlukan sebelum langkah provisioning di [runbook](runbook-deploy.md).

## 12. Pengecekan hitungan

Subtotal Opsi A: 6.708.000 + 3.708.000 + 600.000 = 11.016.000; × 1,11 = 12.227.760; + 367.080 = 12.594.840; × 1,10 = 13.854.324. Subtotal Opsi B: $607,20 × 18.400 = 11.172.480; × 1,11 = 12.401.453; + 367.080 = 12.768.533; × 1,10 = 14.045.386. Selisih B terhadap A: 191.062 ÷ 13.854.324 ≈ 1,4%.
