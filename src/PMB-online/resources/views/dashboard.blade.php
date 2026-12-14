<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Beranda pendaftar</title>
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
    $sudahUpload     = $sudahUpload     ?? false; // bukti bayar sudah diunggah
    $sudahBayar      = $sudahBayar      ?? false; // bukti bayar sudah dikonfirmasi panitia
    $semuaSelesai    = $semuaSelesai    ?? ($biodataLengkap && $sudahDaftar && $sudahKonfirmasi && $sudahBayar);

    $tahap = [
        ['no' => '01', 'judul' => 'Biodata',        'deskripsi' => 'Lengkapi data diri Anda.',            'route' => 'biodata.input',  'tombol' => 'Isi biodata',     'selesai' => $biodataLengkap],
        ['no' => '02', 'judul' => 'Daftar seleksi', 'deskripsi' => 'Pilih jalur dan program studi.',      'route' => 'daftar.seleksi', 'tombol' => 'Daftar seleksi',  'selesai' => $sudahDaftar],
        ['no' => '03', 'judul' => 'Konfirmasi',     'deskripsi' => 'Periksa dan konfirmasi pendaftaran.', 'route' => 'konfirmasi',     'tombol' => 'Konfirmasi',      'selesai' => $sudahKonfirmasi],
        ['no' => '04', 'judul' => 'Pembayaran',     'deskripsi' => 'Bayar biaya formulir.',               'route' => 'pembayaran',     'tombol' => 'Bayar sekarang',  'selesai' => $sudahBayar],
    ];

    // Tahap aktif = tahap pertama yang belum selesai. Sebelumnya "selesai", sesudahnya "terkunci".
    // Khusus pembayaran: kalau bukti sudah diunggah tapi belum dikonfirmasi -> "menunggu".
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

    $tahapAktif = $indeksAktif === false ? null : $tahap[$indeksAktif];
    $menunggu   = $tahapAktif && $tahapAktif['status'] === 'menunggu';

    // Tahap lanjutan di luar alur pendaftaran. Hanya untuk kartu; sidebar merender 05 dan 06 sendiri.
    // 05 Kelulusan dibuka setelah semua tahap dikonfirmasi, 06 Daftar ulang setelah diterima.
    $bisaDaftarUlang = $bisaDaftarUlang ?? false;
    $daftarUlang     = $daftarUlang     ?? null;

    // Sudah dikirim (kursi diambil atau ditolak): kartu ditutup dan menampilkan pesannya.
    $ulangTerkirim  = $bisaDaftarUlang && $daftarUlang && $daftarUlang->terkirim == 1;
    $ulangDisahkan  = $ulangTerkirim && $daftarUlang->confirmed == 1;
    $mundur         = $ulangTerkirim && $daftarUlang->ambil_kursi === 'tidak';
    $deskripsiUlang = 'Daftar ulang bila Anda diterima.';

    $tidakLulus = $tidakLulus ?? false;

    if ($tidakLulus) {
        [$statusUlang, $labelUlang] = ['terkunci', 'Ditutup'];
    } elseif (! $bisaDaftarUlang) {
        [$statusUlang, $labelUlang] = ['terkunci', 'Belum dibuka'];
    } elseif ($mundur) {
        [$statusUlang, $labelUlang] = ['terkunci', 'Mengundurkan diri'];
        $deskripsiUlang = 'Anda tidak mengambil kursi ini. '
            . ($ulangDisahkan ? 'Pengunduran diri sudah dikonfirmasi panitia.' : 'Pengunduran diri sedang diperiksa panitia.');
    } elseif ($ulangDisahkan) {
        [$statusUlang, $labelUlang] = ['selesai', 'Selesai'];
        $deskripsiUlang = 'Daftar ulang Anda sudah diverifikasi.';
    } elseif ($ulangTerkirim) {
        [$statusUlang, $labelUlang] = ['menunggu', 'Menunggu verifikasi'];
        $deskripsiUlang = 'Daftar ulang sudah dikirim dan sedang diperiksa panitia.';
    } else {
        [$statusUlang, $labelUlang] = ['aktif', 'Sudah dibuka'];
    }

    $tahapLanjut = [
        ['no' => '05', 'judul' => 'Kelulusan',    'deskripsi' => 'Lihat hasil seleksi Anda.',          'route' => 'kelulusan', 'tombol' => 'Lihat kelulusan',
         'status' => $semuaSelesai ? 'aktif' : 'terkunci', 'label' => $semuaSelesai ? 'Sudah dibuka' : 'Belum dibuka'],
        ['no' => '06', 'judul' => 'Daftar ulang', 'deskripsi' => $deskripsiUlang, 'route' => 'daftar.ulang', 'tombol' => 'Daftar ulang',
         'status' => $statusUlang, 'label' => $labelUlang, 'tutup' => $ulangTerkirim],
    ];
    $semuaKartu = array_merge($tahap, $tahapLanjut);
    $tahapDitutup = ['biodata.input', 'daftar.seleksi', 'konfirmasi', 'pembayaran'];

    // Jadwal ujian: hari (tanggal ditulis dalam bahasa Indonesia, teks biasa ditampilkan apa adanya)
    $tampilHari = fn ($h) => preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $h)
        ? \Carbon\Carbon::parse($h)->locale('id')->translatedFormat('l, j F Y')
        : $h;

    // Badge di kartu info
    if ($tidakLulus) {
        [$badgeLabel, $badgeVarian] = ['Tidak lulus', 'gagal'];
    } elseif ($semuaSelesai) {
        [$badgeLabel, $badgeVarian] = ['Siap mengikuti ujian', 'selesai'];
    } elseif ($menunggu) {
        [$badgeLabel, $badgeVarian] = ['Menunggu verifikasi pembayaran', 'menunggu'];
    } elseif ($tahapAktif) {
        [$badgeLabel, $badgeVarian] = ['Menunggu ' . strtolower($tahapAktif['judul']), 'aktif'];
    } else {
        [$badgeLabel, $badgeVarian] = ['Pendaftaran selesai', 'selesai'];
    }
@endphp

<div class="pmb-layout">

    @include('partials.sidebar', ['tahap' => $tahap])

    <main class="pmb-main">

        <header class="pmb-hero">
            <div>
                <h1 class="pmb-hero__judul">Halo, {{ auth()->user()->name ?? 'Calon mahasiswa' }}</h1>
                <p class="pmb-hero__sub">
                    @if ($semuaSelesai)
                        Semua tahap pendaftaran sudah selesai dan dikonfirmasi.
                    @elseif ($menunggu)
                        Bukti pembayaran Anda sedang diverifikasi panitia.
                    @elseif ($tahapAktif)
                        Langkah Anda berikutnya: {{ strtolower($tahapAktif['judul']) }}.
                    @endif
                </p>
            </div>

            {{-- Tombol utama hanya muncul kalau ada langkah yang bisa dikerjakan --}}
            @if ($tahapAktif && $tahapAktif['status'] === 'aktif')
                <a class="pmb-tombol" href="{{ route($tahapAktif['route']) }}">{{ $tahapAktif['tombol'] }}</a>
            @elseif ($semuaSelesai)
                <a class="pmb-tombol" href="{{ route('kelulusan') }}">Lihat kelulusan</a>
            @endif
        </header>

        {{-- Pesan dari controller --}}
        @if (session('success'))
            <div class="pmb-alert pmb-alert--sukses">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="pmb-alert pmb-alert--error">{{ session('error') }}</div>
        @endif

        {{-- Daftar ulang sudah diverifikasi admin: resmi diterima --}}
        @if ($daftarUlang && $daftarUlang->confirmed == 1)
            <div class="pmb-alert pmb-alert--sukses">
                <span class="pmb-alert__judul">Anda sudah diterima sebagai mahasiswa UNH</span>
                <p>Identitas yang dapat Anda gunakan untuk login pada
                    <a href="https://siakad.unh.ac.id" target="_blank" rel="noopener">siakad.unh.ac.id</a>:</p>
                <p>
                    Nama : NIM (diberikan oleh UNH)<br>
                    Password : ABCDEFGH
                </p>
                <p>Segera masuk ke siakad dan perbarui identitas Anda!</p>
                <p>Selamat belajar dan meraih pendidikan tinggi.</p>
            </div>
        @elseif ($tidakLulus)
            <div class="pmb-alert pmb-alert--error">
                <span class="pmb-alert__judul">Anda tidak lulus seleksi</span>
                Anda belum diterima di program studi mana pun, sehingga daftar ulang ditutup.
            </div>
        @elseif ($semuaSelesai)
            <div class="pmb-alert pmb-alert--sukses">
                <span class="pmb-alert__judul">Selamat mengikuti ujian</span>
                Seluruh data dan pembayaran Anda sudah dikonfirmasi. Semua tahap pendaftaran kini ditutup.
            </div>
        @endif

        <section class="pmb-info">
            <div class="pmb-info__item">
                <span class="pmb-info__label">Nomor pendaftaran</span>
                <span class="pmb-info__nilai pmb-info__nilai--nomor">{{ $pendaftar->id ?? '-' }}</span>
            </div>
            <div class="pmb-info__item">
                <span class="pmb-info__label">Jalur dan kelas</span>
                <span class="pmb-info__nilai">{{ $pendaftar->ruangan ?? 'belum ditentukan' }}</span>
            </div>
            <div class="pmb-info__item">
                <span class="pmb-info__label">Gelombang</span>
                <span class="pmb-info__nilai">{{ $pendaftar->gelombang ?? '-' }}</span>
            </div>
            <div class="pmb-info__item">
                <span class="pmb-info__label">Jadwal ujian</span>
                <span class="pmb-info__nilai">
                    @if (! empty($jadwal))
                        {{ $tampilHari($jadwal->hari) }}, {{ substr($jadwal->jam_mulai, 0, 5) }} - {{ substr($jadwal->jam_selesai, 0, 5) }}
                    @else
                        belum dipilih
                    @endif
                </span>
            </div>
            <span class="pmb-badge pmb-badge--{{ $badgeVarian }} pmb-info__status">{{ $badgeLabel }}</span>
        </section>

        @if ($menunggu)
            <div class="pmb-notice">
                Bukti pembayaran sudah diterima. Anda dapat mengikuti ujian setelah pembayaran dikonfirmasi panitia.
            </div>
        @elseif ($tahapAktif)
            <div class="pmb-notice">
                Selesaikan tahap {{ strtolower($tahapAktif['judul']) }} untuk membuka tahap berikutnya.
            </div>
        @endif

        <section class="pmb-progres">
            <h2 class="pmb-progres__judul">Progres pendaftaran</h2>

            <div class="pmb-progres__grid">
                @foreach ($semuaKartu as $t)
                    {{-- tutup: tombol tampil tapi disabled (tahap 01-04 setelah semua selesai, 06 setelah dikirim) --}}
                    @include('partials.stage-card', $t + ['tutup' => $semuaSelesai && in_array($t['route'], $tahapDitutup)])
                @endforeach
            </div>
        </section>

    </main>
</div>

</body>
</html>