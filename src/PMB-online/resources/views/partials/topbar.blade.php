{{--
    Topbar portal. Dipakai lewat @include('partials.topbar').
    Style ada di style.css bagian "Topbar" (class pmb-topbar*).
    Halaman yang memanggilnya harus sudah memuat style.css.
--}}
@php
    // Ganti kalau logo sudah diunduh ke public, misal asset('assets/img/logo-unh.png')
    $logoUrl = 'https://thumb.wikimedia.org/wikipedia/commons/thumb/7/78/UNH_Jmb.jpg/250px-UNH_Jmb.jpg?utm_source=id.wikipedia.org&utm_campaign=parser&utm_content=thumbnail';

    $user    = auth()->user();
    $isAdmin = $user && $user->role === 'admin';
@endphp

<header class="pmb-topbar">
    <div class="pmb-topbar__inner">

        {{-- Logo --}}
        <a class="pmb-topbar__brand" href="/" title="Kembali ke landing page">
            <img class="pmb-topbar__logo" src="{{ $logoUrl }}" alt="Logo Universitas Nurdin Hamzah">
            <span class="pmb-topbar__brand-text">
                <span class="pmb-topbar__nama">Universitas Nurdin Hamzah</span>
                <span class="pmb-topbar__sub">{{ $isAdmin ? 'Portal admin' : 'Portal pendaftar' }}</span>
            </span>
        </a>

        <nav class="pmb-topbar__nav">
            @auth
                {{-- Menu sesuai role --}}
                @if ($user->role === 'admin')
                    <a class="pmb-topbar__link {{ request()->routeIs('dashboard.admin') ? 'is-active' : '' }}"
                       href="{{ route('dashboard.admin') }}">Verifikasi Pembayaran</a>
                    <a class="pmb-topbar__link {{ request()->routeIs('dashboard.penilaian') ? 'is-active' : '' }}"
                       href="{{ route('dashboard.penilaian') }}">Penilaian</a>
                    <a class="pmb-topbar__link {{ request()->routeIs('konfirmasi.prodi') ? 'is-active' : '' }}"
                       href="{{ route('konfirmasi.prodi') }}">Penentuan prodi</a>
                    <a class="pmb-topbar__link {{ request()->routeIs('admin.daftar.ulang') ? 'is-active' : '' }}"
                       href="{{ route('admin.daftar.ulang') }}">Daftar Ulang</a>
                    <a class="pmb-topbar__link {{ request()->routeIs('admin.siakad') ? 'is-active' : '' }}"
                       href="{{ route('admin.siakad') }}">Export</a>
                @elseif ($user->role === 'pendaftar')
                    <a class="pmb-topbar__link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
                       href="{{ route('dashboard') }}">Dashboard</a>
                @endif

                {{-- Info user + logout --}}
                <div class="pmb-topbar__user">
                    <span class="pmb-topbar__user-nama">{{ $user->name }}</span>
                    <span class="pmb-topbar__user-role">{{ $user->role }}</span>
                </div>

                <form class="pmb-topbar__form" action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="pmb-topbar__btn" type="submit">Keluar</button>
                </form>
            @else
                <a class="pmb-topbar__link" href="{{ route('login') }}">Masuk</a>
                <a class="pmb-topbar__btn" href="{{ url('register') }}">Daftar</a>
            @endauth
        </nav>

    </div>
</header>