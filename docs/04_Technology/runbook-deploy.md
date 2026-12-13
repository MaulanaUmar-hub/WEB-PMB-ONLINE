# Runbook Deploy — Staging (P14) dan Demo (P15)

> Disusun oleh: Muhammad Zaki Rayhan (Network/DevOps + QA) · Direview oleh: Rio Octara Abrialdi (Programmer) · v0.1 (draf) · 6 Desember 2026
>
> Skrip dan templat ada di [`config/`](config/). Skrip backup dan restore sudah diuji di sandbox (GPG nyata, perintah database diganti stub). Skrip provisioning, konfigurasi Nginx, dan unit systemd **belum dijalankan pada VPS nyata**; jalankan pertama kali di staging, bukan di produksi/demo.
>
> Hal yang hanya bisa dilengkapi di server sungguhan: alamat IP, domain, tangkapan layar, dan waktu eksekusi. Semuanya ditandai `[isi]` di bagian bukti.

## 0. Pembagian tugas

| Langkah | Pelaksana | Catatan |
|---|---|---|
| Beli VPS, DNS, server, firewall, HTTPS, backup | Zaki | Bagian dokumen ini |
| Perintah build, migrasi, dan menjalankan aplikasi | Rio | Diisi di `src/README.md`; Zaki menyalinnya ke §4 |
| DDL dan seed database, kata sandi pengguna DB | Bunga | Dari `docs/02_Data/sql/` |
| Keputusan membeli VPS | Maulana (CEO) | Biaya di [TCO](tco-12-bulan.md) |

## 1. Siapkan VPS dan DNS

1. Beli dua VPS sesuai [ADR-001](../06_Governance/adr/ADR-001-tech-stack-dan-hosting.md): staging (≈ 1 vCPU / 2 GB) dan produksi/demo (≈ 2 vCPU / 4 GB), Ubuntu 24.04 LTS. Saat sprint singkat, staging boleh diselesaikan lebih dulu dan produksi/demo dibeli menjelang P15.
2. Catat alamat IP publik (`[A]` produksi, `[B]` staging) dan isi [topologi](topologi-final-ip-plan.md) §2.1.
3. Buat dua catatan DNS tipe A: `pmb.[domain]` → `[A]`, `staging.pmb.[domain]` → `[B]`. Tunggu propagasi (`dig +short staging.pmb.[domain]` harus menampilkan `[B]`).
4. Buat user non-root dan pasang kunci SSH publik **tiap anggota** di `~/.ssh/authorized_keys` user itu.

```bash
# Di server, sebagai root, sekali saja
adduser --disabled-password --gecos "" deploy
install -d -m 700 -o deploy -g deploy /home/deploy/.ssh
# tempel kunci publik tiap anggota (satu per baris, dengan komentar nama) ke:
nano /home/deploy/.ssh/authorized_keys
chown deploy:deploy /home/deploy/.ssh/authorized_keys && chmod 600 /home/deploy/.ssh/authorized_keys
usermod -aG sudo deploy      # agar deploy bisa sudo setelah root dimatikan
```

**Sebelum lanjut:** buka SATU sesi SSH baru sebagai `deploy` dan pastikan bisa login dengan kunci. Skrip berikutnya mematikan login root dan kata sandi.

## 2. Baseline keamanan server

```bash
# Salin config/provision-baseline.sh ke server, lalu (sebagai root):
DEPLOY_USER=deploy ADMIN_IP_ALLOW="<IP-admin-1> <IP-admin-2>" bash provision-baseline.sh
```

`ADMIN_IP_ALLOW` opsional. Jika anggota tim berpindah-pindah jaringan, kosongkan agar SSH tidak terkunci; skrip lalu memakai pembatasan laju bawaan UFW. Setelah selesai, jalankan verifikasi A1–A5 di [checklist keamanan](checklist-keamanan.md).

## 3. Nginx dan HTTPS

```bash
sudo cp config/nginx-pmb.conf.template /etc/nginx/sites-available/pmb
sudo sed -i 's/__DOMAIN__/staging.pmb.[domain]/g' /etc/nginx/sites-available/pmb   # ganti sesuai node
sudo ln -sf /etc/nginx/sites-available/pmb /etc/nginx/sites-enabled/pmb
sudo rm -f /etc/nginx/sites-enabled/default
```

Blok HTTPS di templat merujuk ke sertifikat yang belum ada, sehingga `nginx -t` gagal sebelum sertifikat terbit. Urutan yang aman:

1. Terbitkan sertifikat dulu dengan blok port 80 saja: komentari sementara seluruh blok `listen 443`, lalu `sudo nginx -t && sudo systemctl reload nginx`.
2. `sudo certbot certonly --webroot -w /var/www/html -d staging.pmb.[domain]`
3. Aktifkan kembali blok 443, `sudo nginx -t && sudo systemctl reload nginx`.
4. `sudo certbot renew --dry-run` harus sukses (verifikasi B4).

Pilihan lain: `sudo certbot --nginx -d staging.pmb.[domain]` membuat semuanya otomatis, tetapi akan menulis ulang bagian TLS; periksa hasilnya dengan `nginx -T` agar header keamanan dan pembatas laju tetap ada.

Verifikasi B1–B8.

## 4. Deploy aplikasi (isi bersama Rio)

```bash
# Sebagai deploy, di /srv/pmb/app
git clone https://github.com/MaulanaUmar-hub/web-pmb-online.git /srv/pmb/repo
cd /srv/pmb/repo && git checkout dev          # staging: dev · produksi/demo: tag rilis atau main
# [isi Rio] perintah instalasi dan build sesuai src/README.md
```

1. Buat `/etc/pmb/app.env` (pemilik root, mode 640, grup `deploy`) berisi kredensial database dan kunci aplikasi. **Jangan commit.**
2. Salin [`config/pmb-app.service.template`](config/pmb-app.service.template) ke `/etc/systemd/system/pmb-app.service`, isi `ExecStart`, lalu `sudo systemctl daemon-reload && sudo systemctl enable --now pmb-app`.
3. Cek `sudo ss -tlnp | grep 8000` harus menunjukkan `127.0.0.1:8000`.

## 5. Database (isi bersama Bunga)

1. Instal mesin database sesuai ADR, hanya mendengarkan di `127.0.0.1`.
2. Buat database dan pengguna aplikasi dengan hak minimum (kontrol D4).
3. Jalankan `docs/02_Data/sql/ddl.sql` lalu `seed.sql` (data dummy).
4. Verifikasi jumlah baris tabel master (≥ 30 baris per tabel master dari seed).

## 6. Uji asap staging

Jalankan dari laptop (bukan dari server):

| # | Uji | Hasil yang diharapkan | Lulus? |
|---|---|---|---|
| 1 | `curl -sI https://staging.pmb.[domain]` | `200` atau `302`, ada header keamanan | ☐ |
| 2 | Buka dari ponsel | Tanpa peringatan sertifikat | ☐ |
| 3 | Login sebagai pendaftar dummy | Berhasil | ☐ |
| 4 | F-01: daftar dan unggah satu berkas | Berkas tersimpan; database bertambah satu baris | ☐ |
| 5 | F-02: login verifikator, ubah status berkas | Status berubah | ☐ |
| 6 | `curl -I https://staging.pmb.[domain]/uploads/<nama-berkas>` tanpa login | `403` atau `404` | ☐ |

## 7. Bukti untuk Gate 2 (isi saat eksekusi)

| Item | Isi |
|---|---|
| URL staging | `[isi]` |
| Tanggal dan jam deploy | `[isi]` |
| Commit/branch yang ter-deploy | `[isi]` |
| Tangkapan layar halaman staging dengan gembok HTTPS | `[isi, simpan di docs/07_Evidence/]` |
| Keluaran `ufw status verbose` dan `ss -tlnp` | `[isi]` |
| Hasil uji asap §6 | `[isi]` |
| Deploy dilakukan oleh | Zaki, didampingi `[Rio / Bunga]` |

## 8. Demo (P15): produksi/demo dan HTTPS

Ulangi §1–§6 untuk node produksi/demo dengan domain `pmb.[domain]`, memakai tag rilis atau `main`. Lalu:

1. Pasang backup terjadwal (§9).
2. Pastikan akun dan data demo siap ([checklist kesiapan demo](checklist-kesiapan-demo.md)).
3. Beri akses dosen: berikan URL dan akun demo. Jangan membagikan akses SSH.

## 9. Backup terjadwal

```bash
sudo install -m 750 config/backup.sh /usr/local/bin/pmb-backup.sh
sudo install -m 750 config/restore.sh /usr/local/bin/pmb-restore.sh
sudo install -m 600 config/backup.env.example /etc/pmb/backup.env   # lalu edit sesuai server
sudo cp config/pmb-backup.service config/pmb-backup.timer /etc/systemd/system/
# Impor KUNCI PUBLIK tim (bukan privat) untuk enkripsi:
sudo gpg --import tim-pmb-public.asc
sudo systemctl daemon-reload && sudo systemctl enable --now pmb-backup.timer
sudo systemctl start pmb-backup.service      # uji sekali sekarang
sudo systemctl list-timers pmb-backup.timer
tail /var/log/pmb-backup.log
```

Konfigurasi offsite dengan `sudo rclone config` (jenis S3-compatible untuk object storage). Detail dan batasan ada di [backup dan pemulihan](backup-dan-pemulihan.md).

## 10. Jalur LAN cadangan (tanpa internet)

Dipakai bila internet venue putus. Dibuat di laptop server demo sebelum Demo Day.

1. Instal Nginx, aplikasi, dan database di laptop; muat dump terbaru (pulihkan dari backup memakai `restore.sh`).
2. Buat sertifikat lokal dengan [mkcert](https://github.com/FiloSottile/mkcert):

```bash
mkcert -install                                   # membuat CA lokal di laptop ini
mkcert -cert-file pmb-lan.pem -key-file pmb-lan-key.pem 192.168.50.10 pmb.demo.lan
```

3. Arahkan `ssl_certificate` dan `ssl_certificate_key` Nginx ke berkas hasil mkcert, dan `server_name` ke `192.168.50.10 pmb.demo.lan`.
4. Di laptop presenter, jalankan `mkcert -install` (atau impor `rootCA.pem` dari `mkcert -CAROOT`) agar browser percaya. **Perangkat lain** (mis. ponsel dosen) akan menampilkan peringatan sertifikat kecuali CA itu dipasang; untuk demo, tampilkan dari laptop presenter.
5. Uji dari laptop presenter: `https://192.168.50.10` tampil tanpa peringatan.

## 11. Rollback

| Situasi | Tindakan |
|---|---|
| Kode baru rusak, skema DB tidak berubah | `git checkout <tag-sebelumnya>` lalu restart `pmb-app` |
| Skema atau data DB rusak | Pulihkan dari backup ke database baru ([prosedur](backup-dan-pemulihan.md)), arahkan aplikasi ke database itu |
| Server tidak bisa dipakai | Beli atau pakai server cadangan, ulangi §1–§5, pulihkan backup, ubah DNS (TTL rendah mempercepat) |
| Demo hidup bermasalah | Jalur LAN (§10), lalu video cadangan |
