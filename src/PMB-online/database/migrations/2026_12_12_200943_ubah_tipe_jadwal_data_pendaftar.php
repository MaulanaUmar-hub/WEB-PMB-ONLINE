<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Kolom jadwal menyimpan id dari tabel jadwal, bukan tanggal.
     */
    public function up(): void
    {
        Schema::table('data_pendaftar', function (Blueprint $table) {
            $table->integer('jadwal')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
