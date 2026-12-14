# Backup dan Pemulihan — PMB Online

> Disusun oleh: Muhammad Zaki Rayhan (Network/DevOps + QA) · Direview oleh: Bunga Olivia (Database) · v0.1 (draf) · 6 Desember 2026
>
> Pembagian: Bunga memiliki perintah dump dan skema database ([`docs/02_Data`](../02_Data/README.md)); Zaki memiliki penjadwalan, enkripsi, salinan offsite, dan pelaksanaan simulasi insiden. Skrip di [`config/`](config/). Satu hal harus disepakati dengan Bunga: apakah `backup.sh` memakai perintah dump bawaan (`mysqldump` atau `pg_dump`) atau skrip dump milik Bunga lewat `DUMP_CMD`.

## 1. Strategi

| Aspek | Keputusan |
|---|---|
| Yang dibackup | Database, folder unggahan (`/srv/pmb/uploads`) |
| Yang **tidak** dibackup | Kode (sudah di Git), rahasia (`.env`) — rahasia disimpan terpisah oleh tim, bukan di backup |
| Frekuensi | Harian pukul 02:00 WIB, plus backup manual sebelum deploy besar dan sebelum simulasi insiden |
| RPO (data maksimal yang boleh hilang) | 24 jam |
| RTO (waktu pulih) | Target 15 menit pada simulasi (database staging dianggap hilang, dipulihkan ke database baru) |
| Retensi | 7 hari di server, 30 hari offsite |
| Enkripsi | GPG dengan kunci publik tim; kunci privat disimpan di luar server oleh dua orang (Zaki dan Bunga) |
| Salinan | Tiga tempat: data hidup, salinan lokal, salinan offsite di object storage vendor |
| Integritas | Checksum SHA-256 untuk isi paket dan berkas `.gpg`; diverifikasi saat restore |

Berkas backup berisi data pribadi (termasuk berkas identitas pada produksi nyata). Karena itu enkripsi bukan opsional.

## 2. Alur

![Alur backup dan pemulihan](diagrams/backup-restore-flow.png)

Sumber: [`diagrams/backup-restore-flow.mmd`](diagrams/backup-restore-flow.mmd).

## 3. Persiapan satu kali

1. **Buat pasangan kunci GPG di laptop Zaki (bukan di server):**
   ```bash
   gpg --quick-generate-key "tim-pmb <alamat-email-tim>" rsa3072 encrypt 1y
   gpg --armor --export "tim-pmb" > tim-pmb-public.asc          # ini yang dibawa ke server
   gpg --armor --export-secret-keys "tim-pmb" > tim-pmb-secret.asc   # SIMPAN OFFLINE, jangan ke repo/server
   ```
   Salin `tim-pmb-secret.asc` ke penyimpanan aman milik Zaki dan Bunga (mis. pengelola kata sandi terenkripsi atau flashdisk). Catat tanggal kedaluwarsa kunci (1 tahun di contoh) di kalender tim.
2. Di server: impor **hanya** kunci publik, isi `/etc/pmb/backup.env` (contoh di [`backup.env.example`](config/backup.env.example)), dan konfigurasi offsite dengan `rclone config`.
3. Aktifkan timer (perintah lengkap di [runbook](runbook-deploy.md) §9).
4. Kata sandi database untuk skrip: `~/.my.cnf` (MySQL) atau `~/.pgpass` (PostgreSQL), milik user root, mode 600. Jangan ditulis di skrip atau repo.

## 4. Operasi harian

Cek singkat setiap hari kerja saat masa aktif (30 detik):

```bash
systemctl list-timers pmb-backup.timer          # NEXT dan LAST wajar
tail -5 /var/log/pmb-backup.log                 # baris terakhir "SELESAI backup"
ls -lh /var/backups/pmb | tail -4               # ukuran tidak mendadak 0 atau melonjak
rclone ls <remote> | tail -4                    # salinan offsite ada
```

Jika log tidak menunjukkan "SELESAI", anggap backup hari itu gagal dan jalankan manual `sudo systemctl start pmb-backup.service`.

## 5. Pemulihan

Selalu pulihkan ke **database baru dan folder baru**, tidak menimpa data yang hidup. `restore.sh` menolak jika database tujuan sudah ada atau folder unggahan tujuan tidak kosong.

```bash
# Di mesin pemulihan; kunci privat GPG harus sudah diimpor di mesin ini
sudo restore.sh /var/backups/pmb/pmb-<stempel>.tar.gpg pmb_restore /srv/pmb/uploads_restore
```

Setelah skrip selesai: arahkan `DB_NAME` aplikasi ke `pmb_restore`, ubah lokasi unggahan, restart aplikasi, lalu jalankan uji asap pada [simulasi insiden](simulasi-insiden-p15.md) §5.

## 6. Batasan yang diketahui (jujur untuk Gate dan Demo Day)

| Batasan | Dampak | Rencana |
|---|---|---|
| Unggahan dibackup penuh setiap hari | Dengan 12 GB unggahan dan retensi 30 hari, offsite bisa mencapai ≈ 360 GB, jauh di atas 50 GB yang diasumsikan di TCO. Aman hanya selama unggahan kecil (MVP, pilot, atau data dummy: total paket ≲ 1,6 GB) | Untuk produksi penuh, ganti unggahan ke sinkronisasi inkremental (`rclone sync` ke bucket terpisah) dan pisahkan dari dump database. Masuk roadmap fase 2 |
| Dump logis lambat untuk database besar | RTO 15 menit hanya terjamin untuk ukuran data MVP | Ukur waktu restore pada data demo; untuk data besar pertimbangkan backup fisik/replikasi (roadmap) |
| RPO 24 jam | Data setelah backup terakhir hilang bila server mati | Backup manual sebelum acara penting; roadmap: backup per jam atau replikasi |
| Backup belum diuji pada VPS nyata | Skrip hanya diuji di sandbox | Uji penuh pada staging dan catat di lembar bukti simulasi |
| Satu vendor untuk server dan storage (jika memakai satu penyedia) | Kegagalan vendor menghilangkan keduanya | Simpan salinan kedua di penyedia lain atau salinan berkala ke penyimpanan tim |

Jangan menyatakan di pitch bahwa pemulihan terjamin 15 menit sebelum waktunya benar-benar diukur dan dicatat di lembar bukti.
