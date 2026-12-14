<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('data_pendaftar', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->string('gelombang');
            $table->date('jadwal');
            $table->string('ruangan')->nullable();
            $table->string('status');
            $table->string('jalur');
            $table->string('Pilihan1');
            $table->string('Pilihan2');
            $table->string('Pilihan3');
            $table->string('confirmed');
            $table->string('pembayaran');
            $table->integer('nilai');
            $table->string('kelulusan');
            $table->timestamps();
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
