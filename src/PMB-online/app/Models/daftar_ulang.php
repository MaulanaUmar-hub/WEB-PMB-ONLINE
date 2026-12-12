<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class daftar_ulang extends Model
{
    protected $table = 'daftar_ulang';

    protected $fillable = [
        'email', 'id_daftar',
        // 1. Konfirmasi
        'ambil_kursi', 'kelas', 'ukuran_jas', 'setuju_peraturan', 'setuju_biaya',
        // 2. Data pribadi
        'tempat_lahir', 'nisn', 'nama_ibu', 'kewarganegaraan', 'npwp',
        'kabupaten', 'provinsi', 'kode_pos', 'alamat_sama', 'alamat_domisili',
        'jenis_tinggal', 'transportasi', 'penerima_kip', 'nomor_kip',
        // 3. Orang tua / wali
        'ayah_meninggal', 'nama_ayah', 'nik_ayah', 'tanggal_lahir_ayah',
        'pendidikan_ayah', 'pekerjaan_ayah', 'penghasilan_ayah', 'hp_ayah',
        'nik_ibu', 'tanggal_lahir_ibu', 'pendidikan_ibu', 'pekerjaan_ibu',
        'penghasilan_ibu', 'hp_ibu',
        'ada_wali', 'nama_wali', 'hubungan_wali', 'hp_wali',
        // 4. Pendidikan dan dokumen
        'asal_sekolah', 'jurusan', 'tahun_lulus', 'nomor_ijazah',
        'file_ijazah', 'file_foto', 'file_ktp', 'file_kk', 'file_pernyataan', 'file_sehat',
        // 5. Pembayaran
        'tanggal_transfer', 'bank_pengirim', 'nama_rekening', 'nominal', 'file_bukti',
        // Status
        'terkirim', 'confirmed',
    ];

    public function pendaftar()
    {
        return $this->belongsTo(data_pendaftar::class, 'id_daftar');
    }
}
