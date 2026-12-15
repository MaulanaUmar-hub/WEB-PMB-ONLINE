# Panduan Pengguna — Web PMB Online UNH

Versi 1.0 · 14 Desember 2026 · Mengikuti aplikasi di repositori [ashphxia/WEB-PMB](https://github.com/ashphxia/WEB-PMB) (alur v3, CR-06)

Disusun oleh: Maulana Umar Al-Faroq · Direview oleh: [isi] · Draf disusun dengan bantuan Claude (dicatat di tabel Pernyataan Penggunaan AI)

Aplikasi punya dua peran. **Pendaftar** adalah calon mahasiswa. **Admin** dipakai bersama oleh Staf Keuangan, Panitia PMB, dan BAAK; tiap staf mengerjakan menu sesuai tugasnya.

---

## A. Pendaftar (calon mahasiswa)

Bisa dibuka dari ponsel atau laptop. Di sisi kiri portal ada penanda tahap: tahap berikutnya baru terbuka setelah tahap sebelumnya selesai.

### 1. Membuat akun dan masuk
1. Buka alamat web PMB, pilih **Daftar**.
2. Isi nama, email, nomor HP, dan kata sandi, lalu kirim.
3. Berikutnya masuk dengan email dan kata sandi yang sama.

### 2. Biodata (tahap 01)
1. Pilih **Isi biodata**.
2. Isi data sesuai KTP dan Kartu Keluarga: NIK, tempat dan tanggal lahir, alamat lengkap, nomor HP, dan data lain yang bertanda wajib.
3. Simpan.

### 3. Daftar seleksi (tahap 02)
1. Pilih **Daftar seleksi**.
2. Pilih jalur (reguler atau beasiswa) dan jadwal tes.
3. Pilih program studi. Pilihan 1 wajib; pilihan 2 dan 3 boleh dikosongkan.
4. Simpan.

### 4. Konfirmasi (tahap 03)
1. Periksa ringkasan biodata dan pilihan seleksi.
2. Tekan **Konfirmasi**. **Setelah dikonfirmasi, data tidak dapat diubah lagi.**

### 5. Pembayaran biaya formulir (tahap 04)
1. Transfer biaya formulir sesuai informasi dari kampus.
2. Pilih **Pembayaran**, unggah foto bukti transfer (JPG, JPEG, atau PNG, maksimal 2 MB). Pastikan nominal dan tanggal transfer terlihat jelas.
3. Status berubah menjadi **menunggu** sampai staf keuangan memverifikasi. Bila bukti salah, unggah ulang bukti yang benar.
4. Setelah diverifikasi, ruang tes Anda tampil di portal.

### 6. Tes seleksi
Datang ke ruang tes sesuai jadwal yang dipilih. Tes dilaksanakan langsung di kampus (luring).

### 7. Melihat hasil seleksi
1. Pilih **Pengumuman hasil seleksi**.
2. Status **MENUNGGU** berarti nilai belum diproses. Bila diterima, tampil program studi tempat Anda diterima. Hasil hanya bisa dilihat pemilik akun.

### 8. Daftar ulang (khusus yang diterima)
Selesaikan enam langkah sebelum batas waktu yang tertera di halaman daftar ulang:

| Langkah | Isi |
|---|---|
| 1. Konfirmasi | Pilih mengambil kursi atau mengundurkan diri, kelas (pagi/malam), ukuran jas almamater, dan centang pernyataan |
| 2. Data pribadi | Data sesuai KTP dan KK |
| 3. Orang tua / wali | Data ayah, ibu, dan wali bila ada |
| 4. Pendidikan dan dokumen | Sekolah asal, jurusan, tahun lulus, lalu unggah ijazah/SKL, pas foto 3×4, KTP/Kartu Pelajar, KK, dan surat pernyataan bermeterai (wajib); surat keterangan sehat (opsional). JPG, PNG, atau PDF, maksimal 1 MB per berkas |
| 5. Pembayaran | Bank pengirim, nama rekening, nominal, dan bukti transfer biaya daftar ulang (maksimal 1 MB) |
| 6. Tinjau dan kirim | Periksa ringkasan, lalu kirim. Setelah dikirim, data dikunci dan diperiksa BAAK |

Memilih **mengundurkan diri** di langkah 1 langsung mengirim pengunduran diri ke panitia dan menutup langkah berikutnya.

---

## B. Admin (Staf Keuangan, Panitia PMB, BAAK)

Masuk dengan akun admin yang dibuat oleh tim. Akun pendaftar tidak dapat membuka halaman admin.

### 1. Staf Keuangan — verifikasi pembayaran
1. Buka **Verifikasi pembayaran** (beranda admin). Ringkasan di atas menunjukkan jumlah yang menunggu verifikasi, belum mengunggah, dan sudah terverifikasi.
2. Buka bukti bayar setiap pendaftar yang berstatus menunggu, cocokkan nominal dan tanggal dengan mutasi rekening kampus.
3. Bila sesuai, tekan **Verifikasi**. Sistem langsung menetapkan ruang tes sesuai gelombang pendaftar.
4. Bila tidak sesuai, hubungi pendaftar untuk mengunggah ulang bukti. Aplikasi belum menyediakan tombol tolak.

### 2. Panitia PMB — input nilai
1. Buka **Penilaian peserta**. Hanya peserta yang pembayarannya terverifikasi yang tampil.
2. Isi nilai tes tiap peserta, lalu tekan **Simpan semua nilai**. Kolom yang dikosongkan tidak mengubah nilai yang sudah ada.

### 3. Panitia PMB — penentuan prodi
1. Buka **Penentuan prodi**. Peserta diurutkan dari nilai tertinggi per program studi; baris merah berarti nilai di bawah passing grade.
2. Tekan **Jalankan seleksi** dan konfirmasi. Sistem memproses pilihan 1, lalu pilihan 2 dan 3, sesuai passing grade dan sisa kuota. Peserta yang sudah diterima tidak diproses ulang.
3. Hasil langsung tampil di halaman pengumuman masing-masing pendaftar.

### 4. BAAK — verifikasi daftar ulang
1. Buka **Verifikasi daftar ulang**. Tiap baris menampilkan prodi, pembayaran daftar ulang, dan tautan dokumen.
2. Buka dan periksa setiap dokumen serta bukti bayar.
3. Bila lengkap dan sesuai, tekan **Verifikasi**. Peserta resmi diterima sebagai mahasiswa.

### 5. Ekspor ke SIAKAD
Belum tersedia di aplikasi (CR-05). Sampai fitur ini selesai, data mahasiswa yang diterima masih dimasukkan ke SIAKAD secara manual.

---

## C. Masalah yang sering terjadi

| Masalah | Penyebab dan solusi |
|---|---|
| Tombol tahap berikutnya tidak bisa dibuka | Tahap sebelumnya belum selesai. Lihat penanda tahap di sisi kiri |
| Data pendaftaran tidak bisa diubah | Sudah dikonfirmasi. Hubungi panitia |
| Unggah bukti bayar gagal | File bukan JPG/JPEG/PNG atau lebih dari 2 MB |
| Unggah dokumen daftar ulang gagal | File lebih dari 1 MB atau bukan JPG/PNG/PDF |
| Status pembayaran lama "menunggu" | Bukti belum diperiksa staf keuangan. Hubungi panitia PMB |
