<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $siakad = config('database.connections.siakad');

        if ($siakad['driver'] !== 'sqlite') {
            DB::statement('CREATE DATABASE IF NOT EXISTS `'.$siakad['database'].'`');
        }

        // migrate:fresh tidak mengosongkan database siakad, jadi tabelnya bisa sudah ada
        if (Schema::connection('siakad')->hasTable('data_pmb')) {
            return;
        }

        Schema::connection('siakad')->create('data_pmb', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nomor_pendaftaran')->unique();
            $table->string('email');
            $table->string('nama');
            $table->string('nik');
            $table->string('nisn')->nullable();
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('gender')->nullable();
            $table->string('agama')->nullable();
            $table->string('nama_ibu')->nullable();
            $table->text('alamat')->nullable();
            $table->string('nomor_hp')->nullable();
            $table->string('kode_prodi');
            $table->string('nama_prodi')->nullable();
            $table->string('kelas')->nullable();
            $table->string('jalur')->nullable();
            $table->string('gelombang')->nullable();
            $table->integer('nilai')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Data di Siakad sengaja tidak dihapus saat rollback.
     */
    public function down(): void
    {
        //
    }
};
