@extends('layouts.auth')

@section('title', 'Masuk')

@section('header-action')
    <a class="auth-header__btn auth-header__btn--kuning" href="{{ route('register') }}">Daftar</a>
@endsection

@section('content')
    <h1>Masuk</h1>
    <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="auth-field">
            <label for="email">Email <span class="auth-required">*</span></label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="andi@gmail.com"
                   autocomplete="email" required autofocus @class(['is-invalid' => $errors->has('email')])>
            @error('email')
                <p class="auth-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        @include('partials.auth-password', ['id' => 'password', 'name' => 'password', 'label' => 'Kata sandi', 'placeholder' => 'Minimal 8 karakter', 'autocomplete' => 'current-password'])

        @error('lockout')
            <p class="auth-alert auth-alert--warning" role="alert"><span aria-hidden="true">⚠</span> {{ $message }}</p>
        @enderror

        <button type="submit" class="auth-submit">Masuk</button>
    </form>

    <p class="auth-alert auth-alert--info"><span aria-hidden="true">ℹ</span> Panitia, Keuangan, BAAK, dan pimpinan masuk dengan akun UNH.</p>
@endsection
