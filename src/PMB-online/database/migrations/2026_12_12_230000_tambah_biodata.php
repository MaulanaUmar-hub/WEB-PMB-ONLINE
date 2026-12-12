<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Untuk database yang tabel biodata-nya sudah terlanjur dibuat.
     * Pada database baru kolom ini sudah dibuat oleh migration biodata, jadi dilewati.
     */
    public function up(): void
    {
        $kolomBaru = ['tempat_lahir', 'nisn', 'nama_ibu', 'kewarganegaraan',
                      'npwp', 'kabupaten', 'provinsi', 'kode_pos'];

        foreach ($kolomBaru as $kolom) {
            if (! Schema::hasColumn('biodata', $kolom)) {
                Schema::table('biodata', function (Blueprint $table) use ($kolom) {
                    $table->string($kolom)->nullable();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
