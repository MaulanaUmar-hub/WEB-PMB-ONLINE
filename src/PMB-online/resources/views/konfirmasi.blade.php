<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Konfirmasi pendaftaran</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('build/assets/css/style.css') }}">
</head>
<body class="pmb-body">

@include('partials.topbar')

@php
    // Pilihan prodi kosong disimpan sebagai "0" -> tampilkan "-"
    $nilai = fn ($v) => ($v === null || $v === '' || $v === '0' || $v === 0) ? '-' : $v;

    /*
     * Data sidebar. Sama dengan di dashboard.blade.php, biodata.blade.php,
     * dan daftar-seleksi.blade.php.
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
                <h1 class="pmb-hero__judul">Konfirmasi</h1>
                <p class="pmb-hero__sub">Periksa kembali data Anda sebelum melanjutkan ke pembayaran.</p>
            </div>
        </header>

        <div class="pmb-notice">
            Setelah dikonfirmasi, data tidak dapat diubah lagi.
        </div>

        {{-- ===== Form: markup mengikuti template, class pmb-form hanya untuk scope CSS ===== --}}
        <form class="pmb-form" method="POST" action="{{ route('store.konfirmasi') }}"
              onsubmit="return confirm('Setelah dikonfirmasi, data tidak dapat diubah lagi. Lanjutkan?');">
            @csrf

            <section class="card">
                <div class="card-head">
                    <h2>Biodata</h2>
                    <a href="{{ route('biodata.input') }}" class="link-small">Ubah</a>
                </div>

                <dl class="data">
                    <dt>Nama</dt>
                    <dd>{{ $biodata->nama ?? '-' }}</dd>

                    <dt>NIK</dt>
                    <dd>{{ $biodata->nik ?? '-' }}</dd>

                    <dt>Tempat lahir</dt>
                    <dd>{{ $biodata->tempat_lahir ?? '-' }}</dd>

                    <dt>Tanggal lahir</dt>
                    <dd>{{ $biodata->tanggal_lahir ?? '-' }}</dd>

                    <dt>Gender</dt>
                    <dd>{{ $biodata->gender ?? '-' }}</dd>

                    <dt>NISN</dt>
                    <dd>{{ $biodata->nisn ?? '-' }}</dd>

                    <dt>Nama ibu kandung</dt>
                    <dd>{{ $biodata->nama_ibu ?? '-' }}</dd>

                    <dt>Kewarganegaraan</dt>
                    <dd>{{ $biodata->kewarganegaraan ?? '-' }}</dd>

                    <dt>NPWP</dt>
                    <dd>{{ $biodata->npwp ?? '-' }}</dd>

                    <dt>Alamat</dt>
                    <dd>{{ $biodata->alamat ?? '-' }}</dd>

                    <dt>RT/RW</dt>
                    <dd>{{ $biodata->rt ?? '-' }}/{{ $biodata->rw ?? '-' }}</dd>

                    <dt>Kelurahan</dt>
                    <dd>{{ $biodata->kelurahan ?? '-' }}</dd>

                    <dt>Kecamatan</dt>
                    <dd>{{ $biodata->kecamatan ?? '-' }}</dd>

                    <dt>Kabupaten / kota</dt>
                    <dd>{{ $biodata->kabupaten ?? '-' }}</dd>

                    <dt>Provinsi</dt>
                    <dd>{{ $biodata->provinsi ?? '-' }}</dd>

                    <dt>Kode pos</dt>
                    <dd>{{ $biodata->kode_pos ?? '-' }}</dd>

                    <dt>Agama</dt>
                    <dd>{{ $biodata->agama ?? '-' }}</dd>

                    <dt>Nomor HP</dt>
                    <dd>{{ $biodata->nomor_hp ?? '-' }}</dd>
                </dl>
            </section>

            <section class="card">
                <div class="card-head">
                    <h2>Pendaftaran</h2>
                    <a href="{{ route('daftar.seleksi') }}" class="link-small">Ubah</a>
                </div>

                <dl class="data">
                    <dt>Gelombang</dt>
                    <dd>{{ $pendaftar->gelombang ?? '-' }}</dd>

                    <dt>Status</dt>
                    <dd>{{ $pendaftar->status ?? '-' }}</dd>

                    <dt>Jalur</dt>
                    <dd>{{ $pendaftar->jalur ?? '-' }}</dd>

                    <dt>Pilihan 1</dt>
                    <dd>{{ $nilai($pendaftar->Pilihan1 ?? null) }}</dd>

                    <dt>Pilihan 2</dt>
                    <dd>{{ $nilai($pendaftar->Pilihan2 ?? null) }}</dd>

                    <dt>Pilihan 3</dt>
                    <dd>{{ $nilai($pendaftar->Pilihan3 ?? null) }}</dd>
                </dl>
            </section>

            <div class="actions">
                <a href="{{ route('dashboard') }}" class="btn btn-ghost">Kembali</a>
                <button type="submit" class="btn btn-dark">Konfirmasi</button>
            </div>
        </form>

    </main>
</div>

</body>
</html>