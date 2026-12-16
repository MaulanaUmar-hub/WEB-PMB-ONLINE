<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\prodi;
use App\Models\seleksi;

class all extends Controller
{
    public function landing_page(){
        $prodi   = Prodi::orderBy('kode_prodi')->get();
        $seleksi = seleksi::orderBy('status')->get();
        return view('landing' ,compact('prodi','seleksi'));
    }
}
