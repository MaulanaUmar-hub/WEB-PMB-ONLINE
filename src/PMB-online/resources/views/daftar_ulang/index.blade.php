<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar ulang</title>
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
     * Halaman ini hanya terbuka kalau semua tahap pendaftaran sudah selesai.
     */
    $tahap = [
        ['no' => '01', 'judul' => 'Biodata',        'route' => 'biodata.input',  'selesai' => $biodataLengkap],
        ['no' => '02', 'judul' => 'Daftar seleksi', 'route' => 'daftar.seleksi', 'selesai' => $sudahDaftar],
        ['no' => '03', 'judul' => 'Konfirmasi',     'route' => 'konfirmasi',     'selesai' => $sudahKonfirmasi],
        ['no' => '04', 'judul' => 'Pembayaran',     'route' => 'pembayaran',     'selesai' => $sudahBayar],
    ];
    $tahap = collect($tahap)->map(fn ($t) => $t + ['status' => $t['selesai'] ? 'selesai' : 'terkunci'])->all();

    // Langkah daftar ulang: [label di penanda langkah, judul halaman, keterangan, file view]
    $daftarLangkah = [
        1 => ['Konfirmasi', 'Daftar ulang', 'Selamat, Anda lulus seleksi. Selesaikan 6 langkah berikut paling lambat 12-12-2026.', 'konfirmasi'],
        2 => ['Data pribadi', 'Data pribadi', 'Isi sesuai KTP dan Kartu Keluarga (KK).', 'data_pribadi'],
        3 => ['Orang tua / wali', 'Orang tua / wali', 'Isi data orang tua sesuai Kartu Keluarga (KK).', 'orang_tua'],
        4 => ['Pendidikan dan dokumen', 'Pendidikan dan dokumen', 'Lengkapi riwayat sekolah dan unggah dokumen. Format JPG, PNG, atau PDF, maksimal 1 MB per berkas.', 'pendidikan'],
        5 => ['Pembayaran', 'Unggah bukti pembayaran daftar ulang', 'Unggah bukti transfer biaya daftar ulang untuk diperiksa panitia.', 'pembayaran'],
        6 => ['Tinjau dan kirim', 'Tinjau dan kirim', 'Periksa ringkasan data. Setelah dikirim, data dikunci dan diperiksa panitia.', 'tinjau'],
    ];
    [, $judul, $keterangan, $isiLangkah] = $daftarLangkah[$langkah];

    $terkirim = $daftarUlang->terkirim == 1;
    $mundur   = $terkirim && $daftarUlang->ambil_kursi === 'tidak';
    $persen   = $terkirim ? 100 : round(collect($selesai)->filter()->count() / 6 * 100);
@endphp

<div class="pmb-layout">

    @include('partials.sidebar', ['tahap' => $tahap])

    <main class="pmb-main">

        <header class="pmb-hero">
            <div>
                <h1 class="pmb-hero__judul">{{ $terkirim ? 'Daftar ulang' : $judul }}</h1>
                @unless ($terkirim)
                    <p class="pmb-hero__sub">{{ $keterangan }}</p>
                @endunless
            </div>
        </header>

        {{-- Pesan dari controller --}}
        @if (session('success'))
            <div class="pmb-alert pmb-alert--sukses">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="pmb-alert pmb-alert--error">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="pmb-alert pmb-alert--error">Data belum tersimpan. Periksa kembali kolom yang ditandai.</div>
        @endif

        @if ($mundur)
            <div class="pmb-hasil pmb-hasil--menunggu">
                <span class="pmb-hasil__badge">Mengundurkan diri</span>
                <h2 class="pmb-hasil__judul">Anda tidak mengambil kursi ini</h2>
                <p class="pmb-hasil__sub">
                    {{ $daftarUlang->confirmed == 1 ? 'Pengunduran diri sudah dikonfirmasi panitia.' : 'Pengunduran diri sedang diperiksa panitia.' }}
                </p>
            </div>
        @else
            @if ($terkirim)
                <div class="pmb-hasil {{ $daftarUlang->confirmed == 1 ? '' : 'pmb-hasil--menunggu' }}">
                    <span class="pmb-hasil__badge">{{ $daftarUlang->confirmed == 1 ? 'Terverifikasi' : 'Menunggu verifikasi' }}</span>
                    <h2 class="pmb-hasil__judul">
                        {{ $daftarUlang->confirmed == 1 ? 'Daftar ulang Anda sudah diverifikasi' : 'Daftar ulang sudah dikirim' }}
                    </h2>
                    <p class="pmb-hasil__sub">
                        {{ $daftarUlang->confirmed == 1 ? 'Seluruh data Anda sudah diperiksa panitia.' : 'Data Anda sedang diperiksa panitia dan tidak dapat diubah.' }}
                    </p>
                </div>
            @else
                <div class="pmb-langkah-info">
                    <span>Langkah {{ $langkah }} dari 6</span>
                    <span>{{ $persen }}% selesai</span>
                </div>

                <nav class="pmb-langkah" aria-label="Langkah daftar ulang">
                    @foreach ($daftarLangkah as $i => $l)
                        @if ($i === $langkah)
                            <span class="pmb-langkah__item is-active" aria-current="step"><b>0{{ $i }}</b> {{ $l[0] }}</span>
                        @elseif ($i <= $terbuka)
                            <a class="pmb-langkah__item" href="{{ route('daftar.ulang', $i) }}"><b>0{{ $i }}</b> {{ $l[0] }}</a>
                        @else
                            <span class="pmb-langkah__item is-locked" aria-disabled="true"><b>0{{ $i }}</b> {{ $l[0] }}</span>
                        @endif
                    @endforeach
                </nav>
            @endif

            <form class="pmb-form pmb-form--lebar" method="POST" enctype="multipart/form-data"
                  action="{{ route('store.daftar.ulang', $langkah) }}">
                @csrf

                @include('daftar_ulang.' . $isiLangkah)

                @unless ($terkirim)
                    <div class="actions">
                        <a class="btn btn-ghost"
                           href="{{ $langkah > 1 ? route('daftar.ulang', $langkah - 1) : route('dashboard') }}">Kembali</a>

                        <div class="pmb-aksi-kanan">
                            @if ($langkah < 6)
                                <button type="submit" class="btn btn-ghost" name="aksi" value="draf" formnovalidate>Simpan draf</button>
                                <button type="submit" class="btn btn-dark" name="aksi" value="lanjut">Simpan dan lanjut</button>
                            @else
                                <button type="submit" class="btn btn-dark"
                                        onclick="return confirm('Setelah dikirim, data tidak dapat diubah lagi. Lanjutkan?');">Kirim daftar ulang</button>
                            @endif
                        </div>
                    </div>
                @endunless
            </form>
        @endif

    </main>
</div>

<script>
    // Bagian dengan data-tampil="kolom=nilai" hanya muncul kalau isian itu bernilai sama.
    // fieldset yang disembunyikan ikut dinonaktifkan supaya required di dalamnya tidak menghalangi.
    document.querySelectorAll('fieldset[data-tampil]').forEach(function (bagian) {
        const [kolom, nilai] = bagian.dataset.tampil.split('=');
        const isian = document.querySelectorAll('[name="' + kolom + '"]');

        function perbarui() {
            const input  = isian[0];
            const sekarang = input.type === 'checkbox'
                ? (input.checked ? '1' : '0')
                : ([...isian].find(i => i.checked) || {}).value;
            bagian.hidden   = sekarang !== nilai;
            bagian.disabled = sekarang !== nilai;
        }

        isian.forEach(i => i.addEventListener('change', perbarui));
        perbarui();
    });
</script>

</body>
</html>
