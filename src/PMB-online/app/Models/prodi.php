<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class prodi extends Model
{
    protected $table = 'prodi';
    protected $fillable = [
        'nama_prodi',
        'kode_prodi',
        'nilai',
        'kuota'];
}
