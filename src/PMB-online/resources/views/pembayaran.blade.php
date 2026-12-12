<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran biaya formulir</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('build/assets/css/style.css') }}">
</head>
<body class="pmb-body">

@include('partials.topbar')

@php
    /*
     * Data sidebar. Sama dengan di halaman pendaftar lainnya.
     */
    $biodataLengkap  = $biodataLengkap  ?? false;
    $sudahDaftar     = $sudahDaftar     ?? false;
    $sudahKonfirmasi = $sudahKonfirmasi ?? false;
    $sudahBayar      = $sudahBayar      ?? false;

    $tahap = [
        ['no' => '01', 'judul' => 'Biodata',        'route' => 'biodata.input',  'selesai' => $biodataLengkap],
        ['no' => '02', 'judul' => 'Daftar seleksi', 'route' => 'daftar.seleksi', 'selesai' => $sudahDaftar],
        ['no' => '03', 'judul' => 'Konfirmasi',     'route' => 'konfirmasi',     'selesai' => $sudahKonfirmasi],
        ['no' => '04', 'judul' => 'Pembayaran',     'route' => 'pembayaran',     'selesai' => $sudahBayar],
    ];

    $indeksAktif = collect($tahap)->search(fn ($t) => ! $t['selesai']);

    $tahap = collect($tahap)->map(fn ($t, $i) => $t + [
        'status' => $t['selesai'] ? 'selesai' : ($i === $indeksAktif ? 'aktif' : 'terkunci'),
    ])->all();
@endphp

<div class="pmb-layout">

    @include('partials.sidebar', ['tahap' => $tahap])

    <main class="pmb-main">

        <header class="pmb-hero">
            <div>
                <h1 class="pmb-hero__judul">Pembayaran</h1>
                <p class="pmb-hero__sub">Unggah bukti pembayaran biaya formulir. Format yang diterima: JPG, JPEG, atau PNG.</p>
            </div>
        </header>

        {{-- Pesan dari controller --}}
        @if (session('success'))
            <div class="pmb-alert pmb-alert--sukses">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="pmb-alert pmb-alert--error">{{ session('error') }}</div>
        @endif

        {{-- ===== Form: markup mengikuti template, class pmb-form hanya untuk scope CSS ===== --}}
        <form class="pmb-form" action="{{ route('store.pembayaran') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <section class="card">
                <h2>Upload bukti pembayaran</h2>

                <div class="field">
                    <label for="bukti">Bukti Pembayaran</label>
                    <input type="file" name="bukti" id="bukti" accept="image/jpg,image/jpeg,image/png">
                    <span class="hint">Pastikan nominal dan tanggal transfer terlihat jelas.</span>
                    @error('bukti')
                        <span class="err">{{ $message }}</span>
                    @enderror
                </div>
            </section>

            <div class="actions">
                <a href="{{ route('dashboard') }}" class="btn btn-ghost">Kembali</a>
                <button type="submit" class="btn btn-dark">Upload</button>
            </div>
        </form>

    </main>
</div>

</body>
</html>