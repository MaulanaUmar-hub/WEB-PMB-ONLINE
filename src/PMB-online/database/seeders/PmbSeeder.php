<?php

namespace Database\Seeders;

use App\Models\jadwal;
use App\Models\prodi;
use App\Models\ruang;
use App\Models\seleksi;
use Illuminate\Database\Seeder;

class PmbSeeder extends Seeder
{
    /**
     * Data dummy PMB. Aman dijalankan berulang: baris yang sudah ada diperbarui, tidak digandakan.
     */
    public function run(): void
    {
        $this->seedSeleksi();
        $this->seedProdi();
        $this->seedRuang();
        $this->seedJadwal();
    }

    private function seedSeleksi(): void
    {
        $daftarSeleksi = [
            ['gelombang' => 1, 'tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-11-30', 'status' => 1],
            ['gelombang' => 2, 'tanggal_mulai' => '2026-12-01', 'tanggal_selesai' => '2026-12-30', 'status' => 1],
        ];

        // Tabel seleksi tidak punya kolom created_at dan updated_at.
        seleksi::withoutTimestamps(function () use ($daftarSeleksi): void {
            foreach ($daftarSeleksi as $data) {
                seleksi::updateOrCreate(['gelombang' => $data['gelombang']], $data);
            }
        });
    }

    private function seedProdi(): void
    {
        $daftarProdi = [
            ['kode_prodi' => 'F1', 'nama_prodi' => 'sistem informasi', 'nilai' => 400, 'kuota' => 30],
            ['kode_prodi' => 'F2', 'nama_prodi' => 'Institut teknologi', 'nilai' => 400, 'kuota' => 30],
            ['kode_prodi' => 'F3', 'nama_prodi' => 'nyawit', 'nilai' => 500, 'kuota' => 30],
        ];

        // Tabel prodi tidak punya kolom created_at dan updated_at.
        prodi::withoutTimestamps(function () use ($daftarProdi): void {
            foreach ($daftarProdi as $data) {
                prodi::updateOrCreate(['kode_prodi' => $data['kode_prodi']], $data);
            }
        });
    }

    private function seedRuang(): void
    {
        $daftarRuang = [
            ['nama_ruang' => 'R1', 'gelombang' => 1],
            ['nama_ruang' => 'R2', 'gelombang' => 2],
        ];

        foreach ($daftarRuang as $data) {
            ruang::updateOrCreate(['nama_ruang' => $data['nama_ruang']], $data);
        }
    }

    private function seedJadwal(): void
    {
        $daftarJadwal = [
            ['sesi' => 1, 'jam_mulai' => '09:00:00', 'jam_selesai' => '12:00:00', 'gelombang' => 1, 'hari' => '2026-11-01'],
            ['sesi' => 2, 'jam_mulai' => '13:00:00', 'jam_selesai' => '15:00:00', 'gelombang' => 1, 'hari' => '2026-11-01'],
            ['sesi' => 3, 'jam_mulai' => '09:00:00', 'jam_selesai' => '12:00:00', 'gelombang' => 2, 'hari' => '2026-12-01'],
            ['sesi' => 4, 'jam_mulai' => '13:00:00', 'jam_selesai' => '15:00:00', 'gelombang' => 2, 'hari' => '2026-12-01'],
        ];

        foreach ($daftarJadwal as $data) {
            jadwal::updateOrCreate(['sesi' => $data['sesi']], $data);
        }
    }
}
