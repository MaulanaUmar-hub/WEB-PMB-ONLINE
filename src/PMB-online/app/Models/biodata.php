<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class biodata extends Model
{
    protected $table = 'biodata';

    protected $fillable = [
        'email',
        'nama',
        'nik',
        'tempat_lahir',
        'tanggal_lahir',
        'gender',
        'nisn',
        'nama_ibu',
        'kewarganegaraan',
        'npwp',
        'alamat',
        'rt',
        'rw',
        'kelurahan',
        'kecamatan',
        'kabupaten',
        'provinsi',
        'kode_pos',
        'agama',
        'nomor_hp',
        'confirmed'
    ];

    public function getIsCompleteAttribute(): bool
    {
        // Biodata lama yang sudah dikonfirmasi tetap dianggap lengkap, walaupun
        // kolom baru (tempat_lahir, nisn, dst.) kosong. Kolom itu diisi di daftar ulang.
        if ($this->confirmed == 1) {
            return true;
        }

        return !empty($this->nama)
            && !empty($this->nik)
            && !empty($this->tempat_lahir)
            && !empty($this->tanggal_lahir)
            && !empty($this->gender)
            && !empty($this->nisn)
            && !empty($this->nama_ibu)
            && !empty($this->kewarganegaraan)
            && !empty($this->alamat)
            && !empty($this->rt)
            && !empty($this->rw)
            && !empty($this->kelurahan)
            && !empty($this->kecamatan)
            && !empty($this->kabupaten)
            && !empty($this->provinsi)
            && !empty($this->kode_pos)
            && !empty($this->agama)
            && !empty($this->nomor_hp);
    }
}