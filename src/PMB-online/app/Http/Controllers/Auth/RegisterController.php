<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/dashboard';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function validator(array $data): \Illuminate\Contracts\Validation\Validator
    {
        $data['no_hp'] = $this->normalisasiNoHp($data['no_hp'] ?? null);

        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'no_hp' => ['required', 'regex:/^\+628[0-9]{7,11}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'required' => 'Kolom ini wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Masuk dengan email tersebut atau pakai email lain.',
            'no_hp.regex' => 'Masukkan nomor HP yang valid, contoh 81234567890.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function create(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'no_hp' => $this->normalisasiNoHp($data['no_hp']),
            'password' => Hash::make($data['password']),
            'role' => 'pendaftar',
        ]);
    }

    /**
     * Ubah "0812-3456", "62812..." atau "812..." menjadi format +62812...
     */
    private function normalisasiNoHp(?string $noHp): ?string
    {
        $angka = preg_replace('/\D/', '', (string) $noHp);
        $angka = preg_replace('/^(62|0)/', '', $angka);

        return $angka === '' ? null : '+62'.$angka;
    }
}
