<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class data_pendaftar extends Model
{
    protected $table = 'data_pendaftar';

    protected $fillable = [
        'email',
        'ruangan',
        'jadwal',
        'gelombang',
        'status',
        'jalur',
        'Pilihan1',
        'Pilihan2',
        'Pilihan3',
        'confirmed',
        'pembayaran',
        'kelulusan',
        'nilai',
    ];

    public function dataPembayaran()
    {
        return $this->hasOne(pembayaran::class, 'id_daftar');
    }

    
}