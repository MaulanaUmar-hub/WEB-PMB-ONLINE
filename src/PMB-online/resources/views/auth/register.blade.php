@extends('layouts.auth')

@section('title', 'Daftar')

@section('header-action')
    <a class="auth-header__btn" href="{{ route('login') }}">Masuk</a>
@endsection

@section('content')
    <h1>Daftar sekarang</h1>
    <p class="auth-switch">Sudah punya akun? Silakan <a href="{{ route('login') }}">masuk</a></p>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="auth-field">
            <label for="name">Nama lengkap <span class="auth-required">*</span></label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Nama sesuai ijazah"
                   autocomplete="name" required autofocus @class(['is-invalid' => $errors->has('name')])>
            @error('name')
                <p class="auth-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="email">Email <span class="auth-required">*</span></label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="andi@gmail.com"
                   autocomplete="email" required @class(['is-invalid' => $errors->has('email')])>
            @error('email')
                <p class="auth-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="no_hp">No. HP (WhatsApp) <span class="auth-required">*</span></label>
            <div class="auth-phone">
                <span>+62</span>
                <input id="no_hp" type="tel" name="no_hp" value="{{ old('no_hp') }}" placeholder="Masukkan No. HP"
                       autocomplete="tel-national" inputmode="numeric" required @class(['is-invalid' => $errors->has('no_hp')])>
            </div>
            @error('no_hp')
                <p class="auth-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        @include('partials.auth-password', ['id' => 'password', 'name' => 'password', 'label' => 'Kata sandi', 'placeholder' => 'Minimal 8 karakter', 'autocomplete' => 'new-password'])

        @include('partials.auth-password', ['id' => 'password-confirm', 'name' => 'password_confirmation', 'label' => 'Konfirmasi kata sandi', 'placeholder' => 'Ulangi kata sandi', 'autocomplete' => 'new-password'])

        <button type="submit" class="auth-submit">Daftar</button>
    </form>

@endsection
