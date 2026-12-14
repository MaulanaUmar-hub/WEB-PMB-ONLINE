<?php

namespace Tests\Feature;

use App\Models\biodata;
use App\Models\daftar_ulang;
use App\Models\data_pendaftar;
use App\Models\data_pmb;
use App\Models\pembayaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KirimSiakadTest extends TestCase
{
    use RefreshDatabase;

    /** Database siakad ikut di-rollback setelah tiap tes. */
    protected $connectionsToTransact = [null, 'siakad'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['pmb.tanggal_kirim_siakad' => '2026-12-12', 'pmb.kirim_siakad_bebas' => false]);
    }

    public function test_tidak_bisa_kirim_di_luar_tanggal(): void
    {
        $this->travelTo('2026-12-13 10:00:00');
        $this->pesertaDaftarUlang(confirmed: 1);

        $this->actingAs($this->admin())->get(route('admin.siakad'))
            ->assertOk()->assertSee('Data hanya boleh dikirim pada tanggal 12-12-2026.');

        $this->post(route('admin.siakad.kirim'))->assertSessionHas('error');

        $this->assertSame(0, data_pmb::count());
    }

    public function test_hanya_peserta_terverifikasi_yang_dikirim_dan_tidak_dobel(): void
    {
        // 11 Desember 18.00 UTC = 12 Desember 01.00 WIB
        $this->travelTo('2026-12-11 18:00:00');
        $diterima = $this->pesertaDaftarUlang(confirmed: 1);
        $this->pesertaDaftarUlang(confirmed: 0, email: 'belum@example.com');

        $this->actingAs($this->admin())->post(route('admin.siakad.kirim'))->assertSessionHas('success');
        $this->post(route('admin.siakad.kirim'));

        $this->assertSame([$diterima->id], data_pmb::pluck('nomor_pendaftaran')->all());
        $this->assertSame('TI01', data_pmb::first()->kode_prodi);
        $this->get(route('admin.siakad'))->assertSee('Sudah dikirim');
    }

    public function test_mode_bebas_bisa_kirim_di_luar_tanggal(): void
    {
        config(['pmb.kirim_siakad_bebas' => true]);
        $this->travelTo('2026-12-14 10:00:00');
        $this->pesertaDaftarUlang(confirmed: 1);

        $this->actingAs($this->admin())->post(route('admin.siakad.kirim'))->assertSessionHas('success');

        $this->assertSame(1, data_pmb::count());
    }

    public function test_tidak_diterima_di_prodi_mana_pun_menjadi_tidak_lulus(): void
    {
        $pendaftar = $this->pesertaDaftarUlang(confirmed: 0);
        $pendaftar->update(['kelulusan' => '0', 'status' => 1]);
        pembayaran::create(['id_daftar' => $pendaftar->id, 'email' => $pendaftar->email, 'path' => 'bukti.jpg', 'confirmed' => 1]);
        DB::table('prodi')->insert(['nama_prodi' => 'Teknik', 'kode_prodi' => 'TI01', 'nilai' => 400, 'kuota' => 30]);

        $this->actingAs($this->admin())->post(route('store.prodi'))->assertSessionHas('success');

        $this->assertSame('Tidak Lulus', $pendaftar->fresh()->kelulusan);
        $this->get(route('konfirmasi.prodi'))->assertOk()->assertSee('Tidak Lulus');

        $this->actingAs(User::factory()->create(['email' => 'andi@example.com', 'role' => 'pendaftar']));
        $this->get(route('kelulusan'))->assertOk()->assertSee('Anda tidak lulus seleksi');
        $this->get(route('dashboard'))->assertOk()->assertSee('Anda tidak lulus seleksi')
            ->assertDontSee('href="'.route('daftar.ulang').'"', false);
        $this->get(route('daftar.ulang'))->assertRedirect()->assertSessionHas('error');
    }

    public function test_pendaftar_tidak_bisa_membuka_halaman(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pendaftar']))
            ->get(route('admin.siakad'))->assertRedirect('/');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function pesertaDaftarUlang(int $confirmed, string $email = 'andi@example.com'): data_pendaftar
    {
        $pendaftar = data_pendaftar::create([
            'email' => $email, 'gelombang' => 1, 'jadwal' => 1, 'status' => 0, 'jalur' => 'reguler',
            'Pilihan1' => 'TI01', 'Pilihan2' => 'TI01', 'Pilihan3' => 'TI01',
            'confirmed' => 1, 'pembayaran' => 1, 'nilai' => 80, 'kelulusan' => 'TI01',
        ]);

        biodata::create([
            'email' => $email, 'nama' => 'Andi', 'nik' => '1234567890123456', 'tanggal_lahir' => '2008-01-01',
            'gender' => 'laki-laki', 'alamat' => 'Jalan Contoh', 'rt' => '1', 'rw' => '1',
            'kelurahan' => 'A', 'kecamatan' => 'B', 'nomor_hp' => '0800000000', 'confirmed' => 1,
        ]);

        daftar_ulang::create([
            'email' => $email, 'id_daftar' => $pendaftar->id, 'ambil_kursi' => 'ya',
            'terkirim' => 1, 'confirmed' => $confirmed,
        ]);

        return $pendaftar;
    }
}
