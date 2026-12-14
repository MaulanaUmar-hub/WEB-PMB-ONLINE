<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class pembayaran extends Model
{
    protected $table='pembayaran';
    protected $fillable=[
        'path','id_daftar','email','confirmed'
    ];
    public function pendaftar()
{
    return $this->belongsTo(data_pendaftar::class, 'id_daftar');
}
}
