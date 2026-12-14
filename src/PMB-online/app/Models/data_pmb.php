<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class data_pmb extends Model
{
    protected $connection = 'siakad';

    protected $table = 'data_pmb';

    protected $fillable = [
        'nomor_pendaftaran', 'email', 'nama', 'nik', 'nisn', 'tempat_lahir', 'tanggal_lahir',
        'gender', 'agama', 'nama_ibu', 'alamat', 'nomor_hp', 'kode_prodi', 'nama_prodi',
        'kelas', 'jalur', 'gelombang', 'nilai',
    ];
}
