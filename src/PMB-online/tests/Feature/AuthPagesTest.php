<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_masuk_dan_daftar_tampil(): void
    {
        $this->get('/login')->assertOk()->assertSee('Belum punya akun?')->assertDontSee('Masuk dengan Google');
        $this->get('/register')->assertOk()->assertSee('No. HP (WhatsApp)')->assertDontSee('Daftar dengan Google');
    }

    public function test_daftar_menyimpan_no_hp_dalam_format_62(): void
    {
        $this->post('/register', $this->dataDaftar(['no_hp' => '0812-3456-7890']))
            ->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', ['email' => 'andi@example.com', 'no_hp' => '+6281234567890', 'role' => 'pendaftar']);
    }

    public function test_daftar_menolak_email_terpakai_dan_no_hp_salah(): void
    {
        User::factory()->create(['email' => 'andi@example.com', 'role' => 'pendaftar']);

        $this->post('/register', $this->dataDaftar(['no_hp' => '123']))
            ->assertSessionHasErrors(['email', 'no_hp']);
    }

    public function test_admin_masuk_ke_dashboard_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard.admin'));
    }

    public function test_akun_dikunci_setelah_lima_kali_gagal(): void
    {
        $user = User::factory()->create(['role' => 'pendaftar']);

        for ($percobaan = 1; $percobaan <= 5; $percobaan++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['lockout' => 'Akun dikunci sementara setelah 5 kali gagal masuk. Coba lagi dalam 15 menit.']);
        $this->assertGuest();
    }

    /**
     * @param  array<string, string>  $ubah
     * @return array<string, string>
     */
    private function dataDaftar(array $ubah = []): array
    {
        return [
            'name' => 'Andi',
            'email' => 'andi@example.com',
            'no_hp' => '81234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            ...$ubah,
        ];
    }
}
