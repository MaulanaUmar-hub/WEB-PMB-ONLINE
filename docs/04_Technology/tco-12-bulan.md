# Estimasi TCO Infrastruktur 12 Bulan — PMB Online

> Disusun oleh: Muhammad Zaki Rayhan (Network/DevOps + QA) · Direview oleh: Maulana Umar Al-Faroq (CEO) · v0.1 (draf) · 6 Desember 2026
>
> Kait: keputusan hosting di [ADR-001](../06_Governance/adr/ADR-001-tech-stack-dan-hosting.md) · struktur biaya di [Business Model Canvas](../01_Business/business-model-canvas.md) · dipakai CEO untuk model biaya di slide 9 pitch.
>
> **Harga adalah estimasi dari halaman vendor yang dibaca pada 5–6 Desember 2026 dan bisa berubah.** Verifikasi ulang saat membeli. Perhitungan dibuat dengan kode, bukan manual, dan dicek ulang di bawah.

## 1. Asumsi

| Asumsi | Nilai | Catatan |
|---|---|---|
| Skenario | Satu kampus mitra, MVP/pilot, dua server (staging dan produksi/demo) | Sesuai [topologi](topologi-final-ip-plan.md) |
| Spesifikasi produksi | 2 vCPU / 4 GB RAM / 60 GB | Cukup untuk asumsi kapasitas topologi §3 |
| Spesifikasi staging | 1 vCPU / 2 GB RAM | Data dummy, beban rendah |
| Penyimpanan offsite | 50 GB | Cukup hanya selama paket backup ≲ 1,6 GB dengan retensi 30 hari; lihat batasan di [backup](backup-dan-pemulihan.md) §6 |
| Kurs | Rp18.400 per USD | Penutupan 1 Des 2026 Rp18.370 ([Kontan](https://pusatdata.kontan.co.id/news/kurs-rupiah-bangkit-dari-keterpurukan-ditutup-rp-18370-per-dolar-as-hari-ini-112)); 2 Des Rp18.403 ([Bisnis.com](https://market.bisnis.com/read/20261202/93/2026262/nilai-tukar-rupiah-ditutup-melemah-ke-rp18403-hari-ini-212)) |
| PPN | Cadangan 11% pada hosting dan storage | **Asumsi.** Halaman Biznet tidak menyebut apakah harga sudah termasuk PPN; dipasang sebagai cadangan agar tidak kurang |
| Kontingensi | 10% dari subtotal | Asumsi tim untuk kenaikan harga dan kebutuhan tak terduga |
| Domain | `.id` Rp367.080 per tahun ($19,95 × kurs) | Bila kampus mitra memberi subdomain, biaya ini nol |
| SSL | Rp0 | Let's Encrypt |
| Pemantau ketersediaan | Rp0 | Paket gratis layanan uptime monitor; syarat paket gratis dicek saat mendaftar |
| Tenaga operasional | 4 jam/bulan × Rp50.000/jam | **Asumsi tim**, dipisah dari biaya tunai karena dikerjakan anggota tim |

## 2. Opsi A — VPS di Indonesia (Biznet Gio NEO Lite Pro + NEO Object Storage)

| Komponen | Hitungan | Biaya 12 bulan |
|---|---|---|
| VPS produksi MS.4.2 (2 vCPU / 4 GB / 60 GB NVMe) | Rp559.000 × 12 | Rp6.708.000 |
| VPS staging SS.2.1 (1 vCPU / 2 GB / 40 GB NVMe) | Rp309.000 × 12 | Rp3.708.000 |
| Object storage offsite single region | 50 GB × Rp1.000 × 12 | Rp600.000 |
| **Subtotal hosting dan storage** | | **Rp11.016.000** |
| Cadangan PPN 11% | 11% × Rp11.016.000 | Rp1.211.760 |
| Domain `.id` | $19,95 × Rp18.400 | Rp367.080 |
| **Subtotal** | | **Rp12.594.840** |
| Kontingensi 10% | | Rp1.259.484 |
| **Total biaya tunai Opsi A** | | **≈ Rp13.854.324** |
| Biaya tenaga operasional (tak tunai) | 4 jam × Rp50.000 × 12 | Rp2.400.000 |
| **TCO termasuk tenaga** | | **≈ Rp16.254.324** |

Catatan harga: [halaman NEO Lite Pro](https://biznetgio.com/product/neo-lite-pro) menyatakan harga yang tampil sudah dipotong diskon (diskon langganan tahunan lewat kode promo), sehingga angka di atas mengandaikan langganan tahunan. Harga bulanan tanpa komitmen belum diketahui dan kemungkinan lebih tinggi. Tarif object storage dari [daftar harga Biznet](https://biznetgio.com/pricelist) (single region Rp1.000 per GB per bulan). Halaman menyebut data center di Indonesia.

## 3. Opsi B — Cloud Singapura (DigitalOcean Droplet + Spaces)

| Komponen | Hitungan (USD) | Rupiah (kurs Rp18.400) |
|---|---|---|
| Droplet produksi 4 GB (2 vCPU) | $24 × 12 = $288,00 | Rp5.299.200 |
| Droplet staging 2 GB (1 vCPU) | $12 × 12 = $144,00 | Rp2.649.600 |
| Backup harian produksi (30% harga droplet) | $7,20 × 12 = $86,40 | Rp1.589.760 |
| Backup mingguan staging (20% harga droplet) | $2,40 × 12 = $28,80 | Rp529.920 |
| Spaces object storage (250 GiB termasuk) | $5 × 12 = $60,00 | Rp1.104.000 |
| **Subtotal hosting dan storage** | **$607,20** | **Rp11.172.480** |
| Cadangan PPN 11% | | Rp1.228.973 |
| Domain `.id` | $19,95 | Rp367.080 |
| **Subtotal** | | **Rp12.768.533** |
| Kontingensi 10% | | Rp1.276.853 |
| **Total biaya tunai Opsi B** | | **≈ Rp14.045.386** |
| Biaya tenaga operasional (tak tunai) | | Rp2.400.000 |
| **TCO termasuk tenaga** | | **≈ Rp16.445.386** |

Sumber harga: [Droplets](https://digitalocean.com/pricing/droplets) dan [Spaces](https://www.digitalocean.com/pricing/spaces-object-storage). Angka backup dihitung dari persentase yang tercantum di halaman. Halaman harga Spaces tidak menyebut region; ketersediaan region Singapura **belum terverifikasi**.

### Sensitivitas kurs (Opsi B)

| Kurs | Total tunai Opsi B |
|---|---|
| Rp16.560 (−10%) | ≈ Rp12.640.847 |
| Rp18.400 (dasar) | ≈ Rp14.045.386 |
| Rp20.240 (+10%) | ≈ Rp15.449.925 |

Opsi A tidak terkena sensitivitas kurs karena tagihan Rupiah.

## 4. Perbandingan

| Aspek | Opsi A | Opsi B |
|---|---|---|
| Total tunai 12 bulan | ≈ Rp13,85 juta | ≈ Rp14,05 juta |
| Selisih | Dasar | +1,4% terhadap A |
| Mata uang | Rupiah | USD (risiko kurs ±Rp1,4 juta untuk ±10%) |
| Lokasi data | Indonesia | Singapura |
| Komitmen | Harga diskon mengandaikan langganan tahunan | Bisa bulanan (menurut halaman harga) |
| Backup | Dibuat sendiri (skrip tim) + object storage | Backup terkelola ditambah skrip tim |

Rekomendasi: Opsi A, karena selisih biaya kecil sehingga lokasi data dan kepastian kurs menjadi pembeda. Detail keputusan ada di ADR-001.

## 5. Biaya nyata sampai Demo Day

Biaya sprint bisa jauh di bawah TCO 12 bulan karena hanya sekitar satu bulan berjalan:

| Pilihan | Perkiraan biaya |
|---|---|
| Opsi A, dua server selama satu periode tagihan | Rp309.000 + Rp559.000 = Rp868.000 (belum PPN; syarat tagihan bulanan harus dicek) |
| Opsi B, dua server plus backup dan Spaces, satu bulan | ≈ Rp931.040 |
| Satu server saja untuk staging sekaligus demo | Sekitar separuh angka di atas; dianjurkan hanya selama sprint, dipisah lagi sebelum data pendaftar nyata |
| Jalur LAN di laptop | Rp0 server, hanya kuota atau router |

## 6. Cara memakai angka ini

- **CEO (slide 9, model biaya dan manfaat):** pakai total tunai ≈ Rp13,85 juta per tahun per kampus sebagai biaya infrastruktur dasar. Biaya per kampus turun jika beberapa kampus berbagi satu platform (C-03, multi-kampus di roadmap).
- **Business Model Canvas, blok Cost Structure:** acu ke dokumen ini untuk baris hosting dan domain.
- **Pitch slide 6 (Technology Architecture):** sebut dua opsi, alasan memilih A, dan bahwa angka adalah estimasi dengan asumsi yang tertulis.

## 7. Yang belum terverifikasi

1. Apakah harga Biznet sudah termasuk PPN, dan harga bulanan tanpa langganan tahunan.
2. Ketersediaan region Singapura untuk Spaces.
3. Syarat paket gratis layanan uptime monitor yang akan dipakai.
4. Harga domain `.my.id` atau `.ac.id` (tidak ditemukan pada halaman yang dibaca); subdomain dari kampus mitra adalah pilihan termurah.
5. Opsi C (server di kampus mitra): menunggu data dari tim IT kampus.

## 8. Pengecekan hitungan

Subtotal Opsi A: 6.708.000 + 3.708.000 + 600.000 = 11.016.000; × 1,11 = 12.227.760; + 367.080 = 12.594.840; × 1,10 = 13.854.324. Subtotal Opsi B: $607,20 × 18.400 = 11.172.480; × 1,11 = 12.401.453; + 367.080 = 12.768.533; × 1,10 = 14.045.386.
