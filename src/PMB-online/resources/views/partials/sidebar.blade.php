{{--
    Sidebar pendaftar.
    Butuh variabel $tahap (dari array $tahap di tiap halaman).
    Route 'dashboard' dipakai untuk menu Beranda; kalau namanya beda, ganti di bawah.

    Menu yang ditutup (tidak bisa diklik):
    - biodata, daftar seleksi, konfirmasi -> setelah $sudahKonfirmasi true
    - pembayaran                          -> setelah $sudahBayar true (dikonfirmasi panitia)

    Menu lanjutan (dirender di sini, tidak perlu ada di $tahap):
    - 05 Kelulusan   -> dibuka setelah semua tahap dikonfirmasi ($semuaSelesai)
    - 06 Daftar ulang -> dibuka setelah dinyatakan diterima ($bisaDaftarUlang)
--}}
@php
    $terkonfirmasi = $sudahKonfirmasi
        ?? (collect($tahap)->firstWhere('route', 'konfirmasi')['selesai'] ?? false);

    $pembayaranSelesai = $sudahBayar
        ?? (collect($tahap)->firstWhere('route', 'pembayaran')['selesai'] ?? false);

    $ditutup = $terkonfirmasi ? ['biodata.input', 'daftar.seleksi', 'konfirmasi'] : [];

    if ($pembayaranSelesai) {
        $ditutup[] = 'pembayaran';
    }

    $kelulusanBuka = $semuaSelesai ?? ($terkonfirmasi && $pembayaranSelesai);
@endphp

<aside class="pmb-sidebar">
    <nav class="pmb-sidebar__nav">

        <a class="pmb-sidebar__item {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
           href="{{ Route::has('dashboard') ? route('dashboard') : '#' }}">
            <span class="pmb-sidebar__no">00</span>
            <span>Beranda</span>
        </a>

        @foreach ($tahap as $t)
            @if (in_array($t['route'], $ditutup))
                {{-- Sudah dikonfirmasi: tampil sebagai selesai, tapi tidak bisa dibuka lagi --}}
                <span class="pmb-sidebar__item is-closed" aria-disabled="true"
                      title="Sudah dikonfirmasi, data tidak dapat diubah lagi">
                    <span class="pmb-sidebar__no">{{ $t['no'] }}</span>
                    <span>{{ $t['judul'] }}</span>
                </span>
            @elseif ($t['status'] === 'terkunci')
                {{-- Tahap terkunci: tampil tapi tidak bisa diklik --}}
                <span class="pmb-sidebar__item is-locked" aria-disabled="true">
                    <span class="pmb-sidebar__no">{{ $t['no'] }}</span>
                    <span>{{ $t['judul'] }}</span>
                </span>
            @else
                <a class="pmb-sidebar__item {{ request()->routeIs($t['route']) ? 'is-active' : '' }} {{ $t['status'] === 'selesai' ? 'is-done' : '' }}"
                   href="{{ route($t['route']) }}">
                    <span class="pmb-sidebar__no">{{ $t['no'] }}</span>
                    <span>{{ $t['judul'] }}</span>
                </a>
            @endif
        @endforeach

        {{-- 05 Kelulusan: hanya bisa dibuka setelah semua tahap dikonfirmasi --}}
        @if ($kelulusanBuka)
            <a class="pmb-sidebar__item {{ request()->routeIs('kelulusan') ? 'is-active' : '' }}"
               href="{{ route('kelulusan') }}">
                <span class="pmb-sidebar__no">05</span>
                <span>Kelulusan</span>
            </a>
        @else
            <span class="pmb-sidebar__item is-locked" aria-disabled="true"
                  title="Dibuka setelah semua tahap dikonfirmasi">
                <span class="pmb-sidebar__no">05</span>
                <span>Kelulusan</span>
            </span>
        @endif

        {{-- 06 Daftar ulang: hanya bisa dibuka setelah dinyatakan diterima --}}
        @if ($bisaDaftarUlang ?? false)
            <a class="pmb-sidebar__item {{ request()->routeIs('daftar.ulang') ? 'is-active' : '' }}"
               href="{{ route('daftar.ulang') }}">
                <span class="pmb-sidebar__no">06</span>
                <span>Daftar ulang</span>
            </a>
        @else
            <span class="pmb-sidebar__item is-locked" aria-disabled="true"
                  title="Dibuka setelah Anda dinyatakan diterima">
                <span class="pmb-sidebar__no">06</span>
                <span>Daftar ulang</span>
            </span>
        @endif

    </nav>
</aside>