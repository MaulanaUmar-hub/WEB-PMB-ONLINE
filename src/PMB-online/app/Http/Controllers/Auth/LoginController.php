<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    /**
     * Batas gagal masuk sebelum akun dikunci sementara.
     */
    protected int $maxAttempts = 5;

    protected int $decayMinutes = 15;

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    protected function redirectTo(): string
    {
        return Auth::user()->role === 'admin'
            ? route('dashboard.admin')
            : route('dashboard');
    }

    protected function sendFailedLoginResponse(Request $request): never
    {
        throw ValidationException::withMessages([
            $this->username() => 'Email atau kata sandi salah.',
        ]);
    }

    protected function sendLockoutResponse(Request $request): never
    {
        $menit = (int) ceil($this->limiter()->availableIn($this->throttleKey($request)) / 60);

        throw ValidationException::withMessages([
            'lockout' => "Akun dikunci sementara setelah {$this->maxAttempts} kali gagal masuk. Coba lagi dalam {$menit} menit.",
        ]);
    }
}
