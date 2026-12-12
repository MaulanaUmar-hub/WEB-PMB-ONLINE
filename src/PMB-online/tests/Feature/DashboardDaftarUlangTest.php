<?php

namespace Tests\Feature;

use App\Models\biodata;
use App\Models\daftar_ulang;
use App\Models\data_pendaftar;
use App\Models\pembayaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardDaftarUlangTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, int, string}>
     */
    public static function daftarUlangTerkirim(): array
    {
        return [
            'kursi ditolak, diperiksa' => ['tidak', 0, 'Pengunduran diri sedang diperiksa panitia.'],
            'kursi ditolak, disahkan' => ['tidak', 1, 'Pengunduran diri sudah dikonfirmasi panitia.'],
            'kursi diambil, diperiksa' => ['ya', 0, 'Daftar ulang sudah dikirim dan sedang diperiksa panitia.'],
            'kursi diambil, disahkan' => ['ya', 1, 'Daftar ulang Anda sudah diverifikasi.'],
        ];
    }

    #[DataProvider('daftarUlangTerkirim')]
    public function test_kartu_daftar_ulang_ditutup_dengan_pesan_setelah_dikirim(string $ambilKursi, int $confirmed, string $pesan): void
    {
        $user = $this->pesertaDiterima();
        daftar_ulang::forceCreate([
            'email' => $user->email,
            'id_daftar' => data_pendaftar::first()->id,
            'ambil_kursi' => $ambilKursi,
            'terkirim' => 1,
            'confirmed' => $confirmed,
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee($pesan)
            ->assertSee('disabled>Daftar ulang</button>', false);
    }

    public function test_kartu_daftar_ulang_terbuka_sebelum_dikirim(): void
    {
        $this->actingAs($this->pesertaDiterima())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Daftar ulang bila Anda diterima.')
            ->assertDontSee('disabled>Daftar ulang</button>', false);
    }

    private function pesertaDiterima(): User
    {
        $user = User::factory()->create(['role' => 'pendaftar']);

        biodata::forceCreate([
            'email' => $user->email, 'nama' => 'Andi', 'nik' => '1', 'tanggal_lahir' => '2007-01-01',
            'gender' => 'laki-laki', 'alamat' => 'Jambi', 'rt' => '1', 'rw' => '1', 'kelurahan' => 'A',
            'kecamatan' => 'B', 'nomor_hp' => '0812', 'confirmed' => 1,
        ]);
        $pendaftar = data_pendaftar::forceCreate([
            'email' => $user->email, 'gelombang' => '1', 'jadwal' => '2026-12-01', 'status' => 0,
            'jalur' => 'Reguler', 'Pilihan1' => 'TI01', 'Pilihan2' => '0', 'Pilihan3' => '0',
            'confirmed' => 1, 'pembayaran' => 1, 'nilai' => 90, 'kelulusan' => 'TI01',
        ]);
        pembayaran::forceCreate([
            'email' => $user->email, 'id_daftar' => $pendaftar->id, 'path' => 'x.jpg', 'confirmed' => 1,
        ]);

        return $user;
    }
}
