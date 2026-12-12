<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class seleksi extends Model
{
    protected $table = 'seleksi';
    protected $fillable = [
        'gelombang',
        'tanggal_mulai',
        'tanggal_selesai',
        'status'
    ];
}
