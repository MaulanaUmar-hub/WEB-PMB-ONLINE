<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengumuman hasil seleksi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    {{-- CSS manual, di luar public/build supaya ikut ter-commit --}}
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="pmb-body">

@include('partials.topbar')

@php
    $biodataLengkap  = $biodataLengkap  ?? false;
    $sudahDaftar     = $sudahDaftar     ?? false;
    $sudahKonfirmasi = $sudahKonfirmasi ?? false;
    $sudahUpload     = $sudahUpload     ?? false;
    $sudahBayar      = $sudahBayar      ?? false;

    // Tahap untuk sidebar: sama persis dengan dashboard
    $tahap = [
        ['no' => '01', 'judul' => 'Biodata',        'deskripsi' => 'Lengkapi data diri Anda.',            'route' => 'biodata.input',  'tombol' => 'Isi biodata',     'selesai' => $biodataLengkap],
        ['no' => '02', 'judul' => 'Daftar seleksi', 'deskripsi' => 'Pilih jalur dan program studi.',      'route' => 'daftar.seleksi', 'tombol' => 'Daftar seleksi',  'selesai' => $sudahDaftar],
        ['no' => '03', 'judul' => 'Konfirmasi',     'deskripsi' => 'Periksa dan konfirmasi pendaftaran.', 'route' => 'konfirmasi',     'tombol' => 'Konfirmasi',      'selesai' => $sudahKonfirmasi],
        ['no' => '04', 'judul' => 'Pembayaran',     'deskripsi' => 'Bayar biaya formulir.',               'route' => 'pembayaran',     'tombol' => 'Bayar sekarang',  'selesai' => $sudahBayar],
    ];

    $indeksAktif = collect($tahap)->search(fn ($t) => ! $t['selesai']);

    $tahap = collect($tahap)->map(function ($t, $i) use ($indeksAktif, $sudahUpload) {
        if ($t['selesai']) {
            $status = 'selesai';
        } elseif ($i === $indeksAktif) {
            $status = ($t['route'] === 'pembayaran' && $sudahUpload) ? 'menunggu' : 'aktif';
        } else {
            $status = 'terkunci';
        }

        return $t + ['status' => $status];
    })->all();
@endphp

<div class="pmb-layout">

    @include('partials.sidebar', ['tahap' => $tahap])

    <main class="pmb-main">

        <header class="pmb-hero">
            <div>
                <h1 class="pmb-hero__judul">Pengumuman hasil seleksi</h1>
                <p class="pmb-hero__sub">Hasil hanya dapat dilihat oleh pemilik akun.</p>
            </div>
        </header>

        @if ($status === 'belum_dinilai')
            <div class="pmb-hasil pmb-hasil--menunggu">
                <span class="pmb-hasil__badge">MENUNGGU</span>
                <h2 class="pmb-hasil__judul">Hasil seleksi belum tersedia</h2>
                <p class="pmb-hasil__sub">Pendaftaran Anda belum dinilai. Silakan cek kembali nanti.</p>
            </div>

        @elseif ($status === 'tidak_lulus')
            <div class="pmb-hasil pmb-hasil--gagal">
                <span class="pmb-hasil__badge">TIDAK LULUS</span>
                <h2 class="pmb-hasil__judul">Anda tidak lulus seleksi</h2>
                <p class="pmb-hasil__sub">Anda belum diterima di program studi mana pun. Terima kasih sudah mendaftar.</p>
            </div>

        @else
            <div class="pmb-hasil">
                <span class="pmb-hasil__badge">DITERIMA</span>
                <h2 class="pmb-hasil__judul">
                    Selamat, Anda diterima di<br>
                    {{ $prodiLulus->kode_prodi }} - {{ $prodiLulus->nama_prodi }}
                </h2>
                <p class="pmb-hasil__sub">Lakukan daftar ulang sebelum batas waktu agar kursi Anda tidak dialihkan.</p>
            </div>
        @endif

        @if ($pilihan->isNotEmpty())
            <div class="pmb-tabel-wrap">
            <table class="pmb-tabel">
                <thead>
                    <tr>
                        <th>Pilihan</th>
                        <th>Program studi</th>
                        <th>Hasil</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pilihan as $p)
                        @php
                            $lulus = $status === 'diterima'
                                && (string) $p['kode'] === (string) $prodiLulus->kode_prodi;
                        @endphp
                        <tr>
                            <td>Pilihan {{ $p['urut'] }}</td>
                            <td>{{ $p['prodi']->kode_prodi ?? $p['kode'] }} - {{ $p['prodi']->nama_prodi ?? '-' }}</td>
                            <td>
                                @if ($status === 'belum_dinilai')
                                    <span class="pmb-badge pmb-badge--menunggu">Belum dinilai</span>
                                @elseif ($lulus)
                                    <span class="pmb-badge pmb-badge--selesai">Diterima</span>
                                @else
                                    <span class="pmb-badge pmb-badge--terkunci">Tidak diterima</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        @endif

        @if ($status !== 'belum_dinilai' && $pendaftar->nilai)
            <div class="pmb-notice">Nilai Anda: <strong>{{ $pendaftar->nilai }}</strong></div>
        @endif

        <div class="pmb-hasil-aksi">
            <a class="pmb-tombol" href="{{ route('dashboard') }}">Kembali</a>
            @if ($status === 'diterima')
                <a class="pmb-tombol" href="{{ route('daftar.ulang') }}">Daftar ulang</a>
            @endif
        </div>

    </main>
</div>

</body>
</html>