# Kebutuhan Non-Fungsional — PMB Online

> Disusun oleh: Muhammad Zaki Rayhan (Network/DevOps + QA) · Direview oleh: Rio Octara Abrialdi (Programmer) · v0.1 (draf) · 6 Desember 2026
>
> Kait ke dokumen lain: asumsi awal di [topologi & IP plan](topologi-final-ip-plan.md) §3 · keputusan teknologi di [ADR-001](../06_Governance/adr/ADR-001-tech-stack-dan-hosting.md) · kontrol keamanan di [checklist keamanan](checklist-keamanan.md) · pemulihan di [backup dan pemulihan](backup-dan-pemulihan.md) · biaya di [TCO](tco-12-bulan.md).
>
> Dokumen ini menggantikan tabel asumsi sementara di topologi §3 dan menjadi acuan ukuran server, TCO, dan skenario uji. Angka bertanda **[Asumsi]** berasal dari tim dan **harus dikoreksi dengan data mitra** (`[isi dari mitra]`). Angka bertanda **[Usulan]** belum ada di dokumen lain di repo; ini usulan Network yang perlu disetujui Rio (aplikasi) dan CEO sebelum menjadi target resmi.

## 1. Ruang lingkup dan asumsi dasar

| Hal | Nilai | Status |
|---|---|---|
| Skenario | Satu kampus mitra, tahap MVP dan pilot | Sesuai TCO §1 |
| Jumlah pendaftar per gelombang | 2.000 | **[Asumsi]**,  |
| Berkas per pendaftar | 3 (ijazah/SKL, KTP/KK, pas foto) | Backlog F-01 |
| Ukuran maksimal per berkas | 2 MB sebagai asumsi kapasitas; batas teknis di Nginx dan aplikasi 5 MB | Topologi §3 dan ADR-001 |
| Total unggahan per gelombang | ≈ 12 GB (2.000 × 3 × 2 MB) | Hitungan dari baris di atas |
| Pengguna bersamaan saat puncak | ≈ 100 | **[Asumsi]**,  |
| Peran pengguna | Pendaftar, verifikator, admin keuangan, admin akademik | Checklist kesiapan demo §3 |
| Lingkungan | Staging (data dummy) dan produksi/demo (dummy atau anonim; data asli hanya setelah UAT dan persetujuan tertulis mitra) | Deployment diagram |

## 2. Ringkasan kebutuhan

| ID | Kategori | Kebutuhan singkat | Prioritas |
|---|---|---|---|
| NFR-P1, P2 | Performa | Responsif pada ≈ 100 pengguna bersamaan; unggahan berkas berjalan lancar dari ponsel | Should |
| NFR-S1–S8 | Keamanan | HTTPS wajib, akses per peran, berkas identitas tidak terbuka lewat URL, backup terenkripsi, tidak ada data asli di repo | **Must** |
| NFR-A1–A3 | Ketersediaan | 99% selama masa pendaftaran; demo tersedia pada jam Demo Day dengan jalur cadangan | Must (demo) / Should (pendaftaran) |
| NFR-K1–K3 | Kompatibilitas ponsel | Alur F-01 selesai dari browser ponsel dengan sertifikat valid | **Must** |
| NFR-R1–R3 | Pemulihan | RPO 24 jam, RTO target 15 menit, backup terbukti bisa dipulihkan | **Must** (Gate 3) |
| NFR-T1 | Skalabilitas | Bisa dinaikkan spesifikasinya tanpa mengubah arsitektur | Should |
| NFR-O1–O3 | Operasional | Deploy lewat Git, log terbaca, pemantauan dari luar | Should |
| NFR-L1 | Kepatuhan | Perlindungan data pribadi pendaftar | **Must** |

## 3. Performa

Dokumen lain hanya menetapkan asumsi kapasitas (100 pengguna bersamaan, 2.000 pendaftar). Target waktu respons belum pernah ditulis, jadi baris di bawah adalah **[Usulan]**.

| ID | Kebutuhan | Target | Dasar | Cara verifikasi |
|---|---|---|---|---|
| NFR-P1 | Sistem melayani pengguna bersamaan saat puncak pendaftaran tanpa kegagalan | ≈ 100 pengguna bersamaan tanpa error 5xx | Asumsi kapasitas topologi §3; server produksi 2 vCPU / 4 GB | Uji beban ringan di staging (mis. `ab` atau `k6` pada halaman login dan daftar); catat hasil |
| NFR-P2 | Waktu muat halaman umum (login, dasbor, formulir) | **[Usulan]** ≤ 3 detik pada koneksi seluler 4G biasa | Pendaftar memakai ponsel (prinsip 4) | Uji dari ponsel di jaringan seluler; DevTools Network |
| NFR-P3 | Unggahan satu berkas hingga batas maksimal | **[Usulan]** selesai tanpa timeout pada koneksi 4G | Batas 5 MB di Nginx (`client_max_body_size 5m`) | Unggah berkas 2 MB dan 5 MB dari ponsel; berkas 5,1 MB harus ditolak |
| NFR-P4 | Ruang penyimpanan cukup untuk satu gelombang | Disk 60 GB memuat ≈ 12 GB unggahan, sistem, log, dan sisa untuk 1–2 gelombang | Topologi §3 | `df -h` dipantau; peringatan bila pemakaian > 70% |

Catatan: pembatas laju login (10 permintaan per menit per IP, burst 5) di Nginx dapat memengaruhi pengujian beban pada halaman login; uji beban dilakukan pada halaman lain atau dengan batas dilonggarkan khusus di staging.

## 4. Keamanan

Kebutuhan keamanan diturunkan dari prinsip arsitektur 2 dan 3, risiko R-07 (kebocoran data pribadi), dan backlog F-01/F-02. Verifikasi rinci berada di [checklist keamanan](checklist-keamanan.md) (39 kontrol); bagian ini hanya memetakan kebutuhan ke kontrol.

| ID | Kebutuhan | Pemilik | Kontrol terkait | Cara verifikasi (ringkas) |
|---|---|---|---|---|
| NFR-S1 | Semua lalu lintas pengguna memakai HTTPS (TLS 1.2 dan 1.3); HTTP dialihkan | Network | B1–B4 | `curl -sI http://…` harus 301 ke https; `openssl s_client -tls1_1` harus gagal |
| NFR-S2 | Hanya port 80 dan 443 terbuka ke publik; database dan aplikasi hanya di `127.0.0.1` | Network | A2, A3, A6 | `nmap -Pn -p 22,80,443,3306,5432,8000 <IP>` dari luar |
| NFR-S3 | Akses admin server hanya dengan kunci SSH pribadi per anggota; root dan kata sandi dimatikan | Network | A1, A4, A7 | `sshd -T`, `fail2ban-client status sshd` |
| NFR-S4 | Akses berdasarkan peran; pendaftar hanya melihat data dan berkasnya sendiri | Programmer | C1, C2 | Uji ubah ID di URL dan buka dasbor peran lain |
| NFR-S5 | Berkas identitas (ijazah, KTP/KK) tidak bisa dibuka lewat URL langsung; disimpan di luar webroot dan dilayani setelah cek peran | Programmer dan Network | C5 | `curl -I …/uploads/<berkas>` tanpa login harus 403 atau 404 |
| NFR-S6 | Unggahan divalidasi (jenis PDF/JPG/PNG, ukuran maks. 5 MB, nama acak); akses verifikator ke berkas identitas tercatat | Programmer dan Database | C4, C9 | Unggah `.exe` dan berkas > 5 MB; cek log atau tabel audit |
| NFR-S7 | Kata sandi pengguna disimpan sebagai hash; kueri database berparameter; pengguna DB aplikasi berhak minimum | Programmer dan Database | C3, C6, D4 | Tinjauan kode di PR dan cek `GRANT` |
| NFR-S8 | Tidak ada rahasia atau data pribadi asli di repo; staging dan demo hanya data dummy atau anonim | Semua | D1–D3, D6, D7 | Tinjauan PR; `git ls-files \| grep -E '\.env$'` kosong |
| NFR-S9 | Header keamanan dan pembatas laju login terpasang | Network | B5, B6, B8 | `curl -sI https://…`; uji > 15 percobaan login per menit |

## 5. Ketersediaan

| ID | Kebutuhan | Target | Dasar | Cara verifikasi |
|---|---|---|---|---|
| NFR-A1 | Ketersediaan selama masa pendaftaran | **99%** (≈ 7 jam 18 menit downtime per 30 hari) | **[Asumsi]** tim; dikonfirmasi saat UAT dengan mitra | Uptime monitor eksternal (kontrol F1), laporan bulanan |
| NFR-A2 | Demo tersedia pada jam Demo Day | Jalur berlapis: (1) VPS lewat internet venue, (2) VPS lewat hotspot ponsel, (3) LAN lokal, (4) video cadangan | R-04; [checklist kesiapan demo](checklist-kesiapan-demo.md) §1 | Latihan penuh H-1 di jalur 1, 2, dan 3 |
| NFR-A3 | Pengalihan jalur saat gangguan cepat | Beralih ke hotspot dalam 20 detik, ke LAN dalam 40 detik berikutnya | Checklist kesiapan demo §8 | Latihan H-1 dengan stopwatch |
| NFR-A4 | Gangguan terdeteksi tanpa menunggu laporan pengguna | Notifikasi ke grup tim saat situs tidak bisa dijangkau | Kontrol F1 | Matikan Nginx sebentar di staging; notifikasi harus masuk |

Batas yang diketahui: arsitektur MVP memakai satu node produksi tanpa redundansi, jadi 99% adalah target upaya terbaik, bukan jaminan kontrak. Replikasi dan failover masuk roadmap.

## 6. Kompatibilitas ponsel

Berdasarkan prinsip arsitektur 4 (bisa diselesaikan dari ponsel) dan F-01.

| ID | Kebutuhan | Target | Cara verifikasi |
|---|---|---|---|
| NFR-K1 | Sertifikat TLS valid dan tepercaya sehingga browser ponsel tidak menampilkan peringatan | Let's Encrypt dengan perpanjangan otomatis | Buka dari ponsel tanpa peringatan; `certbot renew --dry-run` |
| NFR-K2 | Alur pendaftaran F-01 (daftar, isi formulir, unggah berkas) dapat diselesaikan dari browser ponsel | Diuji pada minimal 1 pendaftar UAT dari ponsel | Uji UAT dengan perangkat Android dan iOS yang tersedia di tim |
| NFR-K3 | Tampilan responsif pada layar kecil; HTTP/2 aktif | Tata letak tidak terpotong pada lebar layar ponsel umum | Uji manual di DevTools (mode perangkat) dan perangkat nyata |
| NFR-K4 | Browser yang didukung | **[Usulan]** dua versi mayor terakhir Chrome, Firefox, Safari, dan Edge; Chrome Android dan Safari iOS | Daftar ditetapkan bersama Rio dan diuji di UAT |

Catatan jalur LAN: sertifikat CA lokal hanya terpasang di laptop presenter; ponsel lain akan menampilkan peringatan sertifikat. Ini diterima untuk jalur cadangan (lihat [runbook](runbook-deploy.md)), bukan untuk jalur utama.

## 7. Pemulihan dan integritas data

| ID | Kebutuhan | Target | Dasar | Cara verifikasi |
|---|---|---|---|---|
| NFR-R1 | RPO (data maksimal yang boleh hilang) | 24 jam | Backup harian 02:00 WIB | Selisih data pada simulasi insiden (lembar bukti §6) |
| NFR-R2 | RTO (waktu pulih) | Target 15 menit pada simulasi (database staging dianggap hilang, dipulihkan ke database baru) | PDF sprint P15, R-08 | Stopwatch pada simulasi; **jangan klaim terjamin sebelum terukur** |
| NFR-R3 | Backup terenkripsi, dengan tiga salinan (data hidup, lokal, offsite); retensi 7 hari lokal dan 30 hari offsite | GPG; kunci privat di luar server, dipegang dua orang | Backup §1 | Kontrol E1–E3, E5 |
| NFR-R4 | Integritas backup diverifikasi saat restore | Checksum SHA-256 cocok | Backup §1 | `sha256sum -c` pada restore |
| NFR-R5 | Pemulihan tidak menimpa data hidup | Restore selalu ke database dan folder baru | Backup §5 | `restore.sh` menolak bila tujuan sudah ada |

Batasan jujur (lihat [backup](backup-dan-pemulihan.md) §6): RTO 15 menit hanya valid untuk ukuran data MVP; backup unggahan penuh harian tidak cocok untuk produksi dengan unggahan besar (roadmap: sinkronisasi inkremental).

## 8. Skalabilitas

| ID | Kebutuhan | Target | Dasar |
|---|---|---|---|
| NFR-T1 | Kapasitas dapat dinaikkan tanpa mengubah arsitektur | Vertical scaling (naik paket VPS); domain per kampus lewat subdomain | Prinsip 5, C-03, ADR-001 |
| NFR-T2 | Batas kapasitas MVP dinyatakan terbuka | Satu kampus, ≈ 2.000 pendaftar, ≈ 100 pengguna bersamaan; multi-kampus penuh belum didukung | Checklist kesiapan demo §9 |

## 9. Operasional dan kemudahan pemeliharaan

| ID | Kebutuhan | Target | Dasar |
|---|---|---|---|
| NFR-O1 | Perubahan server hanya lewat Git | Tidak ada perubahan langsung di server; bila terpaksa, dicatat di notulen dan dimasukkan ke repo hari yang sama | Deployment diagram, alur deploy |
| NFR-O2 | Deploy dapat dijelaskan dan diulang oleh semua anggota | `git pull` dari `dev` (staging) dan `main` (produksi) lewat SSH, dengan langkah di runbook; CI/CD ditunda ke roadmap | ADR-001 |
| NFR-O3 | Log Nginx dan aplikasi tersimpan dan terbaca | Kontrol F2 | Checklist keamanan |
| NFR-O4 | Pembaruan keamanan otomatis; tidak ada pembaruan besar dalam 48 jam sebelum Demo Day | `unattended-upgrades` aktif | Kontrol A5; checklist kesiapan demo §5 |

## 10. Kepatuhan dan data pribadi

| ID | Kebutuhan | Catatan |
|---|---|---|
| NFR-L1 | Data pribadi pendaftar, termasuk berkas identitas, dilindungi sesuai prinsip UU Pelindungan Data Pribadi (UU No. 27 Tahun 2022) | Dokumen ini bukan nasihat hukum. Klaim kepatuhan di halaman vendor hosting adalah klaim vendor, bukan jaminan hukum, dan tidak boleh dikutip sebagai fakta di pitch (ADR-001) |
| NFR-L2 | Prosedur bila ada dugaan kebocoran data | Satu halaman prosedur berisi siapa dihubungi dan apa yang dilakukan (kontrol F3, pemilik CEO dan Network) |
| NFR-L3 | Data asli hanya dengan persetujuan tertulis mitra, dihapus atau dianonimkan setelah UAT | Kontrol D7; bukti di `docs/07_Evidence/mitra/` |

## 11. Ketelusuran

| Kebutuhan non-fungsional | Fitur terkait | Artefak yang memenuhi | Uji |
|---|---|---|---|
| Data pribadi dilindungi (NFR-S1–S8, NFR-L1) | F-01, F-02 | Topologi final, checklist keamanan, konfigurasi Nginx | Pemindaian port dari luar hanya menampilkan 80 dan 443 |
| Mobile-friendly (NFR-K1–K3) | F-01 | Nginx + Let's Encrypt, batas unggahan 5 MB | UAT dari ponsel (≥ 1 pendaftar) |
| Ketersediaan demo (NFR-A2, A3) | F-01 sampai F-05 | Jalur LAN, video cadangan | Latihan H-1 pada tiga jalur |
| Pemulihan (NFR-R1–R5) | Semua | `backup.sh`, `restore.sh`, timer systemd | Simulasi insiden P15 |
| Skalabilitas (NFR-T1) | C-03 | ADR-001 | Tinjauan arsitektur |

## 12. Yang belum terverifikasi

1. Angka kapasitas dari mitra: jumlah pendaftar per gelombang, pengguna bersamaan saat puncak, dan jumlah berkas per pendaftar .
2. Target waktu respons (NFR-P2, P3) dan daftar browser (NFR-K4) menunggu persetujuan Rio dan CEO.
3. Hasil uji beban dan waktu pemulihan nyata: menunggu server staging hidup dan simulasi P15.
4. Kondisi jaringan di lokasi mitra (topologi as-is dan to-be, target P13): belum ada data dari tim IT kampus. Bila tidak tersedia, asumsikan panitia mengakses lewat internet kampus biasa tanpa integrasi jaringan internal.
