<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class data_pendaftar extends Model
{
    protected $table = 'data_pendaftar';

    /** Isi kolom kelulusan bila tidak diterima di prodi mana pun. */
    public const TIDAK_LULUS = 'Tidak Lulus';

    /** Nilai kelulusan yang bukan kode prodi: '0' = belum ditentukan. */
    public const BUKAN_PRODI = ['0', self::TIDAK_LULUS];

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

    public function isDiterima(): bool
    {
        return $this->kelulusan && ! in_array((string) $this->kelulusan, self::BUKAN_PRODI, true);
    }

    public function dataPembayaran()
    {
        return $this->hasOne(pembayaran::class, 'id_daftar');
    }
}
