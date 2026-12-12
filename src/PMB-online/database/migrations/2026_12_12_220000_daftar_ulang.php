<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Diisi bertahap (bisa disimpan sebagai draf), jadi kolom isian nullable.
        // Data yang sudah ada di tabel biodata tidak disimpan ulang di sini.
        Schema::create('daftar_ulang', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->string('id_daftar');

            // 1. Konfirmasi
            $table->string('ambil_kursi')->nullable();
            $table->string('kelas')->nullable();
            $table->string('ukuran_jas')->nullable();
            $table->integer('setuju_peraturan')->nullable();
            $table->integer('setuju_biaya')->nullable();

            // 2. Data pribadi
            $table->string('tempat_lahir')->nullable();
            $table->string('nisn')->nullable();
            $table->string('nama_ibu')->nullable();
            $table->string('kewarganegaraan')->nullable();
            $table->string('npwp')->nullable();
            $table->string('kabupaten')->nullable();
            $table->string('provinsi')->nullable();
            $table->string('kode_pos')->nullable();
            $table->integer('alamat_sama')->nullable();
            $table->text('alamat_domisili')->nullable();
            $table->string('jenis_tinggal')->nullable();
            $table->string('transportasi')->nullable();
            $table->string('penerima_kip')->nullable();
            $table->string('nomor_kip')->nullable();

            // 3. Orang tua / wali
            $table->integer('ayah_meninggal')->nullable();
            $table->string('nama_ayah')->nullable();
            $table->string('nik_ayah')->nullable();
            $table->date('tanggal_lahir_ayah')->nullable();
            $table->string('pendidikan_ayah')->nullable();
            $table->string('pekerjaan_ayah')->nullable();
            $table->string('penghasilan_ayah')->nullable();
            $table->string('hp_ayah')->nullable();
            $table->string('nik_ibu')->nullable();
            $table->date('tanggal_lahir_ibu')->nullable();
            $table->string('pendidikan_ibu')->nullable();
            $table->string('pekerjaan_ibu')->nullable();
            $table->string('penghasilan_ibu')->nullable();
            $table->string('hp_ibu')->nullable();
            $table->string('ada_wali')->nullable();
            $table->string('nama_wali')->nullable();
            $table->string('hubungan_wali')->nullable();
            $table->string('hp_wali')->nullable();

            // 4. Pendidikan dan dokumen (file_* berisi path)
            $table->string('asal_sekolah')->nullable();
            $table->string('jurusan')->nullable();
            $table->integer('tahun_lulus')->nullable();
            $table->string('nomor_ijazah')->nullable();
            $table->string('file_ijazah')->nullable();
            $table->string('file_foto')->nullable();
            $table->string('file_ktp')->nullable();
            $table->string('file_kk')->nullable();
            $table->string('file_pernyataan')->nullable();
            $table->string('file_sehat')->nullable();

            // 5. Pembayaran
            $table->date('tanggal_transfer')->nullable();
            $table->string('bank_pengirim')->nullable();
            $table->string('nama_rekening')->nullable();
            $table->integer('nominal')->nullable();
            $table->string('file_bukti')->nullable();

            // terkirim: 0 = masih draf, 1 = sudah dikirim pendaftar dan terkunci
            // confirmed: 0 = belum dicek admin, 1 = sudah dicek admin
            $table->string('terkirim')->default('0');
            $table->string('confirmed')->default('0');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
