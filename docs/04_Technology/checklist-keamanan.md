# Checklist Keamanan — PMB Online

> Disusun oleh: Muhammad Zaki Rayhan (Network/DevOps + QA) · Direview oleh: Rio Octara Abrialdi (Programmer) · v0.1 (draf) · 6 Desember 2026
>
> Cara pakai: centang kotak hanya setelah menjalankan perintah verifikasi dan menyimpan buktinya (tangkapan layar atau keluaran perintah) di kolom Bukti atau di folder `docs/07_Evidence/`. Kotak yang belum diverifikasi tetap kosong; di Gate 2 dosen menilai bukti, bukan niat.
>
> Kait: risiko R-07 (kebocoran data pribadi) di [register risiko](../06_Governance/risk-register.md) · prinsip arsitektur 2 dan 3 di [Vision](../00_Vision/architecture-vision-v1.0.md). Data yang dilindungi adalah data pribadi pendaftar, termasuk berkas identitas; ini relevan dengan UU Pelindungan Data Pribadi (UU No. 27 Tahun 2022). Dokumen ini bukan nasihat hukum.

Pemilik: **N** = Network (Zaki), **P** = Programmer (Rio), **D** = Database (Bunga).

## A. Server dan jaringan

| ID | Kontrol | Pemilik | Cara verifikasi | Status | Bukti |
|---|---|---|---|---|---|
| A1 | Login SSH hanya dengan kunci; kata sandi dan root dimatikan | N | `sudo sshd -T \| grep -Ei 'passwordauthentication\|permitrootlogin'` harus menampilkan `no` | ☐ | |
| A2 | Firewall aktif; hanya 80 dan 443 terbuka ke publik | N | `sudo ufw status verbose`; dari laptop lain: `nmap -Pn -p 22,80,443,3306,5432,8000 <IP>` | ☐ | |
| A3 | Database dan aplikasi hanya mendengarkan di localhost | N | `sudo ss -tlnp` — 3306/5432/8000 harus di `127.0.0.1`, bukan `0.0.0.0` | ☐ | |
| A4 | Fail2ban aktif untuk SSH | N | `sudo fail2ban-client status sshd` | ☐ | |
| A5 | Pembaruan keamanan otomatis aktif | N | `systemctl status unattended-upgrades` dan `apt list --upgradable` | ☐ | |
| A6 | Tidak ada layanan tak terpakai yang mendengarkan | N | `sudo ss -tlnp` dibandingkan tabel di [topologi](topologi-final-ip-plan.md) §2.2 | ☐ | |
| A7 | Kunci SSH tiap anggota terdaftar atas nama sendiri; tidak ada kunci bersama | N | `cat ~/.ssh/authorized_keys` (satu kunci per orang, dengan komentar nama) | ☐ | |

## B. HTTPS dan Nginx

| ID | Kontrol | Pemilik | Cara verifikasi | Status | Bukti |
|---|---|---|---|---|---|
| B1 | Sertifikat valid dan tepercaya | N | `curl -vI https://pmb.[domain] 2>&1 \| grep -Ei 'subject\|expire\|issuer'`; buka dari ponsel tanpa peringatan | ☐ | |
| B2 | HTTP dialihkan ke HTTPS | N | `curl -sI http://pmb.[domain]` harus `301` ke `https://` | ☐ | |
| B3 | Hanya TLS 1.2 dan 1.3 | N | `openssl s_client -connect pmb.[domain]:443 -tls1_1` harus gagal | ☐ | |
| B4 | Perpanjangan sertifikat otomatis | N | `sudo certbot renew --dry-run` sukses | ☐ | |
| B5 | Header keamanan terpasang | N | `curl -sI https://pmb.[domain]` memuat `Strict-Transport-Security`, `X-Content-Type-Options`, `X-Frame-Options`, `Content-Security-Policy` | ☐ | |
| B6 | Versi Nginx tidak ditampilkan | N | Header `Server` tidak memuat nomor versi | ☐ | |
| B7 | File tersembunyi tidak bisa diakses | N | `curl -s -o /dev/null -w '%{http_code}' https://pmb.[domain]/.env` dan `/.git/config` harus `404` atau `403` | ☐ | |
| B8 | Pembatas laju pada login | N | Kirim >15 permintaan login dalam semenit; sisanya mendapat `503` atau `429` | ☐ | |

## C. Aplikasi

| ID | Kontrol | Pemilik | Cara verifikasi | Status | Bukti |
|---|---|---|---|---|---|
| C1 | Akses berdasarkan peran: pendaftar tidak bisa membuka halaman verifikator atau admin | P | Login sebagai pendaftar, buka URL dasbor verifikator langsung; harus ditolak | ☐ | |
| C2 | Pendaftar hanya melihat data dan berkas miliknya | P | Dengan akun pendaftar A, coba buka berkas atau data pendaftar B lewat mengubah ID di URL; harus ditolak | ☐ | |
| C3 | Kata sandi disimpan sebagai hash (bukan teks biasa) | P | Periksa kolom kata sandi di database dummy: bukan teks terbaca | ☐ | |
| C4 | Unggahan divalidasi: jenis berkas (PDF/JPG/PNG), ukuran maksimal, nama acak | P | Coba unggah `.exe` dan berkas >5 MB; harus ditolak | ☐ | |
| C5 | Folder unggahan di luar webroot; berkas dibuka lewat aplikasi setelah cek peran | P dan N | `curl -I https://pmb.[domain]/uploads/<nama-berkas>` tanpa login harus `404` atau `403` | ☐ | |
| C6 | Kueri database memakai parameter (tidak menyambung string dari input) | P | Tinjauan kode di PR; uji input `' OR '1'='1` pada form login tidak menembus | ☐ | |
| C7 | Pesan error tidak menampilkan jejak kode atau kredensial | P | Picu error (mis. ID tidak ada); halaman hanya menampilkan pesan umum | ☐ | |
| C8 | Sesi login berakhir dan cookie memakai `Secure` dan `HttpOnly` | P | Inspeksi cookie di browser (DevTools → Application) | ☐ | |
| C9 | Akses ke berkas identitas oleh verifikator tercatat (siapa, kapan) | P dan D | Buka satu berkas lalu cek log atau tabel audit | ☐ | |

## D. Data dan rahasia

| ID | Kontrol | Pemilik | Cara verifikasi | Status | Bukti |
|---|---|---|---|---|---|
| D1 | Tidak ada data pribadi asli di repo | semua | `git log -p \| grep -Ei 'nik\|ktp'` untuk pola mencurigakan; tinjauan PR | ☐ | |
| D2 | `.env` dan `backup.env` tidak di-commit; ada `.gitignore` | P dan N | `git ls-files \| grep -E '\.env$'` tidak menampilkan apa pun | ☐ | |
| D3 | Tidak ada kata sandi atau token di riwayat Git | semua | `git log -p \| grep -Ei 'password\|secret\|token'` ditinjau manual | ☐ | |
| D4 | Pengguna database aplikasi tidak memakai akun admin (hak minimum) | D | Cek `GRANT` pengguna aplikasi: hanya SELECT/INSERT/UPDATE (dan DELETE bila perlu) pada skema PMB | ☐ | |
| D5 | Kata sandi database unik per lingkungan (staging ≠ produksi) | D dan N | Konfirmasi tertulis di notulen; nilainya tidak ditulis di mana pun di repo | ☐ | |
| D6 | Staging dan demo hanya berisi data dummy atau anonim | D | Tinjau `seed.sql`; nama dan NIK fiktif | ☐ | |
| D7 | Data asli (bila ada saat UAT) hanya dengan persetujuan tertulis mitra dan dihapus atau dianonimkan setelah UAT | CEO dan D | Persetujuan mitra di `docs/07_Evidence/mitra/` | ☐ | |

## E. Backup dan pemulihan

| ID | Kontrol | Pemilik | Cara verifikasi | Status | Bukti |
|---|---|---|---|---|---|
| E1 | Backup harian berjalan otomatis | N | `systemctl list-timers pmb-backup.timer` dan `tail /var/log/pmb-backup.log` | ☐ | |
| E2 | Backup terenkripsi; kunci privat tidak ada di server | N | `file /var/backups/pmb/*.gpg` menunjukkan data terenkripsi; `gpg --list-secret-keys` di server kosong | ☐ | |
| E3 | Salinan offsite ada | N | `rclone ls <remote>` menampilkan berkas terbaru | ☐ | |
| E4 | Restore pernah diuji dan terdokumentasi | N dan D | Lembar bukti di [simulasi insiden](simulasi-insiden-p15.md) | ☐ | |
| E5 | Dua orang memegang kunci privat GPG, di luar server | N dan D | Konfirmasi di notulen (tanpa menuliskan kuncinya) | ☐ | |

## F. Pemantauan dan respons

| ID | Kontrol | Pemilik | Cara verifikasi | Status | Bukti |
|---|---|---|---|---|---|
| F1 | Pemantau ketersediaan dari luar (uptime monitor) aktif dan memberi tahu grup tim | N | Matikan Nginx sebentar di staging; notifikasi masuk | ☐ | |
| F2 | Log Nginx dan aplikasi tersimpan dan bisa dibaca | N dan P | `sudo tail /var/log/nginx/access.log` | ☐ | |
| F3 | Ada prosedur bila dugaan kebocoran data: siapa dihubungi dan apa yang dilakukan | CEO dan N | Satu halaman di notulen atau `docs/06_Governance/` | ☐ | |

## Ringkasan untuk Gate 2

Isi saat verifikasi selesai: **jumlah kontrol terverifikasi ___ dari 39**. Kontrol yang belum terverifikasi harus punya alasan dan tenggat di tabel berikut.

| ID | Alasan belum | PIC | Tenggat |
|---|---|---|---|
| | | | |
