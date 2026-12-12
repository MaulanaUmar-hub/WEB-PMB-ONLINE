<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Biodata pendaftar</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('build/assets/css/style.css') }}">
</head>
<body class="pmb-body">

@include('partials.topbar')

@php
    /*
     * Data sidebar. Sama dengan di dashboard.blade.php, supaya sidebar bisa
     * dipakai tanpa controller tambahan. Kalau nanti halaman makin banyak,
     * pindahkan ke satu tempat (view composer atau controller).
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
                <h1 class="pmb-hero__judul">Biodata</h1>
                <p class="pmb-hero__sub">Isi sesuai dokumen resmi. Biodata masih bisa diubah sebelum Anda konfirmasi.</p>
            </div>
        </header>

        @if (session('error'))
            <div class="pmb-alert pmb-alert--error">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="pmb-alert pmb-alert--error">Biodata belum tersimpan. Periksa kembali kolom yang ditandai.</div>
        @endif

        {{-- Isian memakai partial yang sama dengan daftar ulang; nilai awalnya dari $biodata --}}
        @php $sumber = $biodata ?? new \App\Models\biodata(); @endphp

        <form class="pmb-form pmb-form--lebar" method="POST" action="{{ route('biodata.store') }}">
            @csrf

            <section class="card">
                <h2>Identitas</h2>
                <div class="row row--3">
                    @include('partials.field', ['kolom' => 'nik', 'label' => 'NIK', 'wajib' => true])
                    @include('partials.field', ['kolom' => 'nama', 'label' => 'Nama lengkap', 'wajib' => true])
                    @include('partials.field', ['kolom' => 'tempat_lahir', 'label' => 'Tempat lahir', 'wajib' => true, 'contoh' => 'Kota Jambi'])
                    @include('partials.field', ['kolom' => 'tanggal_lahir', 'label' => 'Tanggal lahir', 'tipe' => 'date', 'wajib' => true])
                    @include('partials.field', ['kolom' => 'nisn', 'label' => 'NISN', 'wajib' => true])
                    @include('partials.field', ['kolom' => 'agama', 'label' => 'Agama', 'tipe' => 'select', 'wajib' => true,
                        'opsi' => ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya']])
                </div>
                @include('partials.radio', ['kolom' => 'gender', 'label' => 'Jenis kelamin',
                    'opsi' => ['laki-laki' => 'Laki-laki', 'perempuan' => 'Perempuan']])
                <div class="row">
                    @include('partials.field', ['kolom' => 'nama_ibu', 'label' => 'Nama ibu kandung', 'wajib' => true, 'contoh' => 'Sesuai Kartu Keluarga (KK)'])
                    @include('partials.field', ['kolom' => 'kewarganegaraan', 'label' => 'Kewarganegaraan', 'tipe' => 'select', 'wajib' => true,
                        'opsi' => ['Indonesia (WNI)', 'Asing (WNA)']])
                </div>
                @include('partials.field', ['kolom' => 'npwp', 'label' => 'NPWP (opsional)'])
            </section>

            <section class="card">
                <h2>Alamat sesuai KTP</h2>
                @include('partials.field', ['kolom' => 'alamat', 'label' => 'Jalan dan nomor rumah', 'tipe' => 'textarea', 'wajib' => true])
                <div class="row row--3">
                    @include('partials.field', ['kolom' => 'rt', 'label' => 'RT', 'wajib' => true, 'contoh' => '01'])
                    @include('partials.field', ['kolom' => 'rw', 'label' => 'RW', 'wajib' => true, 'contoh' => '02'])
                    @include('partials.field', ['kolom' => 'kelurahan', 'label' => 'Kelurahan / desa', 'wajib' => true])
                    @include('partials.field', ['kolom' => 'kecamatan', 'label' => 'Kecamatan', 'wajib' => true])
                    @include('partials.field', ['kolom' => 'kabupaten', 'label' => 'Kabupaten / kota', 'wajib' => true, 'contoh' => 'Kota Jambi'])
                    @include('partials.field', ['kolom' => 'provinsi', 'label' => 'Provinsi', 'wajib' => true, 'contoh' => 'Jambi'])
                    @include('partials.field', ['kolom' => 'kode_pos', 'label' => 'Kode pos', 'wajib' => true])
                </div>
            </section>

            <section class="card">
                <h2>Kontak</h2>
                @include('partials.field', ['kolom' => 'nomor_hp', 'label' => 'Nomor HP / WhatsApp', 'wajib' => true, 'contoh' => '08xxxxxxxxxx'])
            </section>

            <div class="actions">
                <a href="{{ route('dashboard') }}" class="btn btn-ghost">Kembali</a>
                <button type="submit" class="btn btn-dark">Simpan</button>
            </div>
        </form>

    </main>
</div>

</body>
</html>