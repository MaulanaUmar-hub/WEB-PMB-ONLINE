# Topologi Final & IP Plan — PMB Online

> Disusun oleh: Muhammad Zaki Rayhan (Network/DevOps + QA) · Direview oleh: Rio Octara Abrialdi (Programmer) · v0.1 (draf) · 6 Desember 2026
>
> Kait ke dokumen lain: keputusan di [ADR-001](../06_Governance/adr/ADR-001-tech-stack-dan-hosting.md) · biaya di [TCO](tco-12-bulan.md) · kontrol di [checklist keamanan](checklist-keamanan.md). Alamat IP bertanda `[A]`, `[B]` diisi setelah VPS dibeli.

## 1. Topologi final

![Topologi final PMB Online](diagrams/topologi-final.png)

Sumber diagram: [`diagrams/topologi-final.mmd`](diagrams/topologi-final.mmd) (Mermaid; bisa dirender langsung di GitHub). Ekspor gambar: `diagrams/topologi-final.png`.

Ringkasan alur:

1. Pendaftar dan panitia mengakses `https://pmb.[domain]` lewat internet. Mereka hanya bisa menjangkau port 443 (dan 80 yang dialihkan ke 443).
2. Nginx mengakhiri TLS dan meneruskan permintaan ke aplikasi di `127.0.0.1:8000`. Aplikasi dan database **tidak** menerima koneksi dari luar server.
3. Berkas unggahan disimpan di folder di luar webroot dan hanya bisa dibuka lewat aplikasi setelah cek peran.
4. Backup harian dienkripsi lalu disalin ke object storage offsite.
5. Tim mengelola server lewat SSH dengan kunci, bukan kata sandi. Staging adalah server terpisah dengan data dummy.

Topologi as-is dan to-be di lokasi mitra (target P13) belum ada di repo. Diagram di atas adalah topologi to-be final untuk sisi server. Bagian jaringan kampus mitra: `[isi dari mitra]`. Jika mitra tidak menyediakan data, asumsikan pengguna panitia mengakses lewat internet kampus biasa dan tidak ada integrasi jaringan internal.

## 2. IP plan

### 2.1 Node publik

| Node | Peran | Alamat | Hostname | OS |
|---|---|---|---|---|
| Produksi / demo | Aplikasi, database, unggahan, backup | `[A]` (IP publik VPS) | `pmb.[domain]` | Ubuntu 24.04 LTS |
| Staging | Uji fitur sebelum gate, data dummy | `[B]` (IP publik VPS) | `staging.pmb.[domain]` | Ubuntu 24.04 LTS |
| Object storage | Salinan backup terenkripsi | endpoint dari vendor | tidak diekspos ke pengguna | tidak berlaku |

Jika belum punya domain, pakai subdomain kampus mitra (minta ke tim IT kampus). Sebagai jalan sementara untuk menguji HTTPS, layanan DNS wildcard seperti `sslip.io` memetakan `203-0-113-10.sslip.io` ke `203.0.113.10`, tetapi jangan dipakai untuk demo final karena batas penerbitan sertifikat dipakai bersama banyak pengguna.

### 2.2 Alamat di dalam setiap server

Kedua server memakai pola yang sama. Semua layanan internal hanya mendengarkan di `127.0.0.1`.

| Layanan | Alamat:port | Terbuka ke |
|---|---|---|
| Nginx | `0.0.0.0:80`, `0.0.0.0:443` | Internet |
| Aplikasi PMB | `127.0.0.1:8000` (ubah jika Rio memilih port lain) | Hanya Nginx di server yang sama |
| Database | `127.0.0.1:3306` (MySQL) atau `127.0.0.1:5432` (PostgreSQL) | Hanya aplikasi dan skrip backup |
| SSH | `0.0.0.0:22` dengan pembatasan | Hanya IP admin tim jika `ADMIN_IP_ALLOW` diisi; selain itu dibatasi laju |

### 2.3 Matriks firewall

| Dari | Ke | Port | Aksi | Alasan |
|---|---|---|---|---|
| Internet | Server | 80/tcp | Izinkan | Alihkan ke HTTPS dan validasi sertifikat |
| Internet | Server | 443/tcp | Izinkan | Akses pengguna |
| IP admin tim | Server | 22/tcp | Izinkan | Pengelolaan server |
| Internet (selain IP admin) | Server | 22/tcp | Tolak (atau batasi laju bila IP admin tidak diisi) | Kurangi serangan tebak sandi |
| Internet | Server | 3306, 5432, 8000 | Tolak (default deny) | Database dan aplikasi tidak boleh terbuka |
| Server | Internet | semua | Izinkan (keluar) | Pembaruan paket, ACME, backup offsite |

### 2.4 Jalur LAN cadangan untuk Demo Day

Dipakai bila internet venue putus (R-04). Satu laptop menjalankan salinan aplikasi dan database demo; presenter mengakses dari laptop yang sama atau perangkat di router yang sama.

| Perangkat | Alamat | Catatan |
|---|---|---|
| Router portabel / gateway | `192.168.50.1` | Nonaktifkan isolasi klien (client isolation) |
| Laptop server demo | `192.168.50.10` (statis) | Menjalankan Nginx + aplikasi + database |
| Laptop presenter | `192.168.50.21` (statis) | Laptop ini yang memasang sertifikat CA lokal |
| Laptop cadangan | `192.168.50.22` (statis) | Salinan lengkap bila laptop server mati |
| Perangkat lain (ponsel dosen, dll.) | `192.168.50.100–199` (DHCP) | Akan memperingatkan sertifikat; lihat [runbook](runbook-deploy.md) |

Jika memakai hotspot ponsel sebagai pengganti router, subnet ditentukan ponsel (sering `192.168.43.x` di Android). Cek subnet yang sebenarnya dan sesuaikan tabel di atas; jangan menganggap `192.168.50.0/24` otomatis berlaku.

## 3. Asumsi kapasitas dan kebutuhan non-fungsional

Dokumen kebutuhan non-fungsional lengkap (target P13) belum ada di repo. Asumsi perencanaan berikut dipakai untuk ukuran server dan TCO, dan **harus dikoreksi dengan data mitra**.

| Aspek | Asumsi perencanaan | Dasar | Dikoreksi dari mitra? |
|---|---|---|---|
| Jumlah pendaftar per gelombang | 2.000 | Asumsi tim | `[isi dari mitra]` |
| Berkas per pendaftar | 3 (ijazah/SKL, KTP/KK, pas foto), maks. 2 MB per berkas | Backlog F-01 | Ya, setelah dicek ke panitia |
| Total unggahan per gelombang | ≈ 12 GB (2.000 × 3 × 2 MB) | Hitungan di atas | Mengikuti kolom sebelumnya |
| Pengguna bersamaan saat puncak | ≈ 100 | Asumsi tim | `[isi dari mitra]` |
| Ketersediaan | Target 99% selama masa pendaftaran; demo harus tersedia pada jam Demo Day | Asumsi tim | Dikonfirmasi saat UAT |
| Keamanan | HTTPS wajib; akses per peran; berkas identitas tidak terbuka lewat URL langsung | Prinsip arsitektur 2–3 | Tidak perlu |
| Kompatibilitas ponsel | Alur F-01 selesai dari browser ponsel dengan sertifikat valid | Prinsip arsitektur 4 | Diuji di UAT (≥ 1 pendaftar dari ponsel) |
| Pemulihan | RPO 24 jam, RTO 15 menit pada simulasi | PDF sprint P15 | Tidak perlu |

Server produksi 2 vCPU / 4 GB RAM / 60 GB cukup untuk asumsi ini pada tahap MVP dan pilot satu kampus. Ruang disk 60 GB muat 12 GB unggahan beserta sistem dan log, dengan sisa untuk pertumbuhan satu atau dua gelombang.

## 4. Ketelusuran ke prinsip arsitektur

| Prinsip arsitektur ([Vision](../00_Vision/architecture-vision-v1.0.md)) | Keputusan teknologi di dokumen ini | Bukti |
|---|---|---|
| 1. Satu sumber data | Satu database di node produksi; staging terpisah dengan data dummy | Topologi §1 |
| 2. Akses per peran | Database dan aplikasi hanya di localhost; SSH kunci saja; peran pengguna di aplikasi | Matriks firewall §2.3, checklist keamanan |
| 3. Data pribadi dilindungi | HTTPS, unggahan di luar webroot, backup terenkripsi, tidak ada data asli di repo | Checklist keamanan, [backup](backup-dan-pemulihan.md) |
| 4. Mobile-friendly | Sertifikat Let's Encrypt valid, HTTP/2, batas unggahan 5 MB | Konfigurasi [Nginx](config/nginx-pmb.conf.template) |
| 5. Siap tumbuh | Server bisa dinaikkan spesifikasinya; domain per kampus lewat subdomain | ADR-001 §Konsekuensi |

Baris untuk matriks ketelusuran utama (diusulkan ke CEO, karena file itu milik CEO): kebutuhan non-fungsional "Data pribadi dilindungi" → fitur F-01, F-02 → topologi final + checklist keamanan → uji: pemindaian port dari luar menunjukkan hanya 80/443 terbuka.
