{{--
    Satu kartu tahap. Variabel yang dipakai:
    $no, $judul, $deskripsi, $route, $tombol,
    $status (selesai | aktif | menunggu | terkunci)
    $label  (opsional) teks badge pengganti, misal "Segera hadir"
    $route  boleh null untuk tahap yang belum punya halaman
    $tutup  (opsional) true = tombol tampil nonaktif (tahap 01-04 setelah semua selesai,
              daftar ulang setelah dikirim; pesannya lewat $deskripsi)
--}}
@php
    $label = $label ?? ([
        'selesai'  => 'Selesai',
        'aktif'    => 'Sedang berjalan',
        'menunggu' => 'Menunggu verifikasi',
        'terkunci' => 'Belum dibuka',
    ][$status] ?? ucfirst($status));
@endphp

<article class="pmb-tahap pmb-tahap--{{ $status }}">
    <span class="pmb-tahap__no">{{ $no }}</span>
    <h3 class="pmb-tahap__judul">{{ $judul }}</h3>
    <p class="pmb-tahap__deskripsi">{{ $deskripsi }}</p>

    <div class="pmb-tahap__footer">
        <span class="pmb-badge pmb-badge--{{ $status }}">{{ $label }}</span>

        @if ($tutup ?? false)
            {{-- Semua tahap selesai: tombol tetap terlihat tapi tidak bisa ditekan --}}
            <button class="pmb-tombol pmb-tombol--kecil" type="button" disabled>{{ $tombol }}</button>
        @elseif ($status === 'aktif' && $route)
            <a class="pmb-tombol pmb-tombol--kecil" href="{{ route($route) }}">{{ $tombol }}</a>
        @endif
    </div>
</article>