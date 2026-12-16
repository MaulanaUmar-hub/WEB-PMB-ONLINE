# Checklist Kesiapan Demo — PMB Online

> Disusun oleh: Muhammad Zaki Rayhan (Network/DevOps + QA) · Direview oleh: Maulana Umar Al-Faroq (CEO) · v0.1 (draf) · 6 Desember 2026
>
> Dasar: tugas Network sebelum P16 "checklist kesiapan demo: internet cadangan, akun demo, data demo" dan jebakan nomor 6 dari PDF sprint, "Demo gagal karena internet" (solusi: akun demo, data demo, video cadangan). Kait: risiko R-04 · [runbook](runbook-deploy.md) §10 · [simulasi insiden](simulasi-insiden-p15.md).
>
> Aturan PDF: bila demo live gagal, video cadangan boleh diputar dengan pengurangan nilai maksimal satu level. Jadi video adalah jaring pengaman terakhir, bukan rencana utama.

## 1. Jalur demo berlapis

| Lapis | Jalur | Dipakai bila | Siap? |
|---|---|---|---|
| 1 | Server produksi/demo di VPS (`https://pmb.[domain]`) lewat internet venue | Normal | ☐ |
| 2 | Server produksi/demo lewat hotspot ponsel (internet cadangan) | Internet venue lambat atau putus | ☐ |
| 3 | Jalur LAN: laptop server demo + router portabel (`https://192.168.50.10`) | Internet mati total atau VPS tidak bisa dijangkau | ☐ |
| 4 | Video demo cadangan (rekaman layar alur F-01 sampai F-05) | Semua jalur di atas gagal | ☐ |

## 2. Internet cadangan

| Item | Rincian | Status |
|---|---|---|
| Hotspot ponsel dari **dua operator berbeda** | Uji kecepatan di lokasi venue (atau lokasi serupa) sehari sebelumnya; catat hasilnya | ☐ |
| Kuota | Cukup untuk 3 kali demo penuh; cek sisa kuota H-1 | ☐ |
| Router portabel (untuk LAN) | Dibawa dengan kabel daya dan konfigurasi tersimpan; client isolation dimatikan | ☐ |
| Kabel LAN dan adaptor (USB-LAN, HDMI/USB-C) | Satu set cadangan | ☐ |
| Charger dan power bank | Untuk laptop presenter dan ponsel hotspot | ☐ |

## 3. Akun demo

Kredensial **tidak** ditulis di repo. Simpan di pengelola kata sandi tim atau kertas yang dipegang Zaki, dan salinan di laptop presenter.

| Akun | Peran | Dipakai untuk | Disiapkan oleh | Status |
|---|---|---|---|---|
| `demo-pendaftar` | Pendaftar | F-01, F-03, F-04 | Bunga/Rio | ☐ |
| `demo-verifikator` | Verifikator | F-02 | Bunga/Rio | ☐ |
| `demo-keuangan` | Admin keuangan | F-03 (verifikasi bayar) | Bunga/Rio | ☐ |
| `demo-admin` | Admin akademik | F-04 (hasil seleksi), F-05 (ekspor) | Bunga/Rio | ☐ |

- [ ] Kata sandi akun demo diganti setelah Demo Day dan tidak dipakai di lingkungan lain
- [ ] Setiap akun sudah login sekali di browser presenter dan di jalur LAN (tidak ada kejutan "ganti kata sandi" saat live)
- [ ] Akun untuk dosen (hanya baca atau akun demo terpisah) diberikan bila dosen ingin mencoba sendiri

## 4. Data demo

| Item | Target | Status |
|---|---|---|
| Hanya data dummy atau anonim | Tidak ada NIK, nama, atau berkas asli | ☐ |
| Pendaftar siap alur live | Minimal 5 pendaftar berstatus "menunggu verifikasi" (skenario UAT: verifikator memproses 5 pendaftar) | ☐ |
| Satu pendaftar untuk dibuat live dari awal | Berkas contoh (PDF/JPG kecil) tersedia di laptop presenter | ☐ |
| Pendaftar berstatus lunas dan sudah ada hasil seleksi | Agar F-04 dan F-05 bisa didemonstrasikan tanpa menunggu | ☐ |
| Ekspor F-05 menghasilkan berkas yang bisa dibuka | Uji buka CSV/Excel di laptop presenter | ☐ |
| Dump data demo disimpan | Satu salinan di laptop presenter dan satu di offsite untuk mengulang (reset) data demo | ☐ |
| Prosedur reset data demo | Ditulis dan dilatih: pulihkan dump demo dalam < 5 menit | ☐ |

## 5. Server dan sertifikat

- [ ] Sertifikat TLS berlaku minimal 30 hari ke depan (`echo | openssl s_client -connect pmb.[domain]:443 2>/dev/null | openssl x509 -noout -enddate`)
- [ ] Backup terbaru ada (`tail /var/log/pmb-backup.log`) dan salinan offsite ada
- [ ] Pembaruan paket besar **tidak** dijalankan dalam 48 jam sebelum Demo Day (hindari kejutan restart)
- [ ] Uptime monitor aktif dan notifikasi sampai ke grup tim
- [ ] Pembelian atau perpanjangan VPS tidak jatuh tempo sebelum Demo Day
- [ ] TTL DNS cukup rendah (≤ 300 detik) jika perlu mengalihkan ke server cadangan

## 6. Video cadangan

- [ ] Rekaman layar alur lengkap F-01 sampai F-05, ≤ 5 menit (alokasi demo live 5 menit)
- [ ] Format MP4, disimpan di laptop presenter dan ponsel, bukan hanya di cloud (tanpa internet harus tetap bisa diputar)
- [ ] Diputar sekali penuh untuk memastikan suara dan resolusi
- [ ] Penanggung jawab rekaman: `[isi: Ratu / Rio]`; Zaki memastikan file bisa diputar di perangkat venue

## 7. Linimasa persiapan

| Waktu | Tindakan | Pelaksana |
|---|---|---|
| H-3 | Jalankan [checklist keamanan](checklist-keamanan.md) lengkap; perbaiki yang belum | Zaki |
| H-2 | Bekukan konfigurasi server (feature freeze dan tanpa pembaruan besar) | Zaki dan Rio |
| H-1 | Latihan demo penuh di jalur 1, 2, dan 3; ukur waktu; uji reset data demo; backup manual | Seluruh tim |
| H-1 malam | Isi daya semua perangkat; kemas perlengkapan §2; periksa kuota | Zaki |
| Hari-H, 60 menit sebelum | Buka semua jalur dan akun; tes URL dari ponsel; jalur LAN siap di meja | Zaki |
| Hari-H, 10 menit sebelum | Reset data demo; tutup aplikasi yang tidak perlu; matikan notifikasi laptop | Presenter |

## 8. Keputusan cepat saat demo

| Gejala | Waktu keputusan | Tindakan |
|---|---|---|
| Halaman lambat atau error | 20 detik | Beralih ke hotspot (jalur 2) |
| Masih gagal | 40 detik | Beralih ke LAN (jalur 3) |
| LAN gagal juga | 30 detik | Putar video cadangan (jalur 4); jelaskan dengan tenang dan lanjut ke tanya jawab |

Keputusan beralih diambil oleh Zaki dan disampaikan lewat satu kalimat singkat ke presenter. Presenter tidak berhenti berbicara menunggu perbaikan.

## 9. Kemungkinan pertanyaan Dosen 4 (Teknologi & Keamanan) dan arah jawaban

Siapa pun bisa ditunjuk menjawab. Jawaban harus bisa menelusuri ke dokumen, bukan hafalan.

| Pertanyaan | Arah jawaban | Rujukan |
|---|---|---|
| Mengapa memilih hosting ini? | Dua opsi, selisih biaya ≈ 1,4%, data tetap di Indonesia, Rupiah | ADR-001, TCO |
| Berapa biaya infrastruktur setahun dan asumsinya? | ≈ Rp13,85 juta tunai per kampus; sebutkan PPN, kontingensi, dan yang belum terverifikasi | TCO §1, §7 |
| Bagaimana data pribadi pendaftar dilindungi? | HTTPS, akses per peran, unggahan di luar webroot, backup terenkripsi, hanya data dummy di repo | Checklist keamanan |
| Apa yang terjadi bila server mati? | Backup harian terenkripsi, offsite; restore ke database baru; hasil simulasi P15 sebagai bukti | Backup, simulasi insiden |
| Seberapa cepat pulih dan datanya sampai kapan? | Sebut RTO dan RPO **hasil ukur nyata**, bukan target | Lembar bukti simulasi |
| Siapa saja bisa mengakses server? | Hanya anggota dengan kunci SSH pribadi; root dan kata sandi dimatikan | Kontrol A1, A7 |
| Mengapa database tidak bisa diakses dari internet? | Hanya mendengarkan di localhost; firewall menolak port lain | Matriks firewall |
| Bagaimana jika internet venue putus? | Jalur berlapis: hotspot, LAN, video cadangan | §1 dokumen ini |
| Apa batasan sistem ini saat ini? | Backup penuh harian (tidak inkremental), RPO 24 jam, belum ada CI/CD dan replikasi; semua ada di roadmap | Backup §6 |
| Bagaimana jika kampus kedua bergabung? | Naikkan spesifikasi atau pisah per kampus (C-03 di roadmap); belum multi-kampus penuh | ADR-001 konsekuensi |
