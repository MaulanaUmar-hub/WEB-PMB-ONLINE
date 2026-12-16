<?php

return [

    /*
     * Data PMB hanya boleh dikirim ke Siakad pada tanggal ini (format Y-m-d, waktu WIB).
     * Samakan dengan batas daftar ulang.
     */
    'tanggal_kirim_siakad' => env('PMB_TANGGAL_KIRIM', '2026-12-12'),

    /* Untuk testing: true = boleh kirim kapan saja, tanggal di atas diabaikan. */
    'kirim_siakad_bebas' => (bool) env('PMB_KIRIM_BEBAS', false),

];
