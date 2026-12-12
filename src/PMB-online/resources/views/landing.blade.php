<!DOCTYPE html>
<html lang="id" style="scroll-behavior: smooth;">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Penerimaan Mahasiswa Baru - Universitas Nurdin Hamzah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('build/assets/css/style.css') }}">
</head>
<body class="pmb-body">

@php
    /*
     * Variabel dari controller: $prodi (kode_prodi, nama_prodi)
     * dan $seleksi (gelombang, tanggal_mulai, tanggal_selesai). Keduanya opsional.
     */
    $prodi   = collect($prodi ?? []);
    $seleksi = collect($seleksi ?? [])->sortBy('gelombang');

    // Konten yang gampang diganti
    $tahunAjaran = '2027/2028';
    $logoUrl     = 'https://thumb.wikimedia.org/wikipedia/commons/thumb/7/78/UNH_Jmb.jpg/250px-UNH_Jmb.jpg?utm_source=id.wikipedia.org&utm_campaign=parser&utm_content=thumbnail';
    $gambarHero  = 'https://i.pinimg.com/736x/0c/a6/f5/0ca6f5c33c74a5f799279a96a9c1fefe.jpg';
    $kontak      = ['alamat' => null, 'telepon' => null, 'email' => null]; // isi kalau ada, kosong = disembunyikan

    // Tombol daftar: tamu ke register, user login ke dashboard sesuai role
    $user       = auth()->user();
    $urlDaftar  = $user
        ? ($user->role === 'admin' ? route('dashboard.admin') : route('dashboard'))
        : url('register');
    $labelDaftar = $user ? 'Buka dashboard' : 'Daftar sekarang';

    // Status gelombang dari kolom status: 1 = dibuka, 0 = ditutup
    $statusGelombang = fn ($s) => (int) $s->status === 1
        ? ['Dibuka', 'selesai']
        : ['Ditutup', 'terkunci'];
    $tanggal = fn ($d) => \Carbon\Carbon::parse($d)->locale('id')->translatedFormat('j F Y');
@endphp

{{-- ===== Header (memakai class topbar yang sama) ===== --}}
<header class="pmb-topbar">
    <div class="pmb-topbar__inner">
        <a class="pmb-topbar__brand" href="/">
            <img class="pmb-topbar__logo" src="{{ $logoUrl }}" alt="Logo Universitas Nurdin Hamzah">
            <span class="pmb-topbar__brand-text">
                <span class="pmb-topbar__nama">Universitas Nurdin Hamzah</span>
                <span class="pmb-topbar__sub">Penerimaan mahasiswa baru</span>
            </span>
        </a>

        <nav class="pmb-topbar__nav">
            <a class="pmb-topbar__link" href="#jalur">Jalur</a>
            <a class="pmb-topbar__link" href="#jadwal">Jadwal</a>
            <a class="pmb-topbar__link" href="#prodi">Program studi</a>

            @auth
                <a class="pmb-topbar__btn" href="{{ $urlDaftar }}">Dashboard</a>
            @else
                <a class="pmb-topbar__link" href="{{ route('login') }}">Masuk</a>
                <a class="pmb-topbar__btn" href="{{ $urlDaftar }}">Daftar</a>
            @endauth
        </nav>
    </div>
</header>

<main>

    {{-- ===== Hero ===== --}}
    <section class="pmb-lp-hero">
        <div class="pmb-lp-wrap pmb-lp-hero__grid">
            <div>
                <span class="pmb-lp-badge">Tahun akademik {{ $tahunAjaran }}</span>
                <h1 class="pmb-lp-hero__judul">Penerimaan Mahasiswa Baru {{ $tahunAjaran }}</h1>
                <p class="pmb-lp-hero__teks">
                    Universitas Nurdin Hamzah membuka pendaftaran mahasiswa baru untuk program studi S1.
                    Pilih jalur, pilih gelombang, lalu daftar secara online.
                </p>
                <div class="pmb-lp-hero__aksi">
                    <a class="pmb-tombol" href="{{ $urlDaftar }}">{{ $labelDaftar }}</a>
                    <a class="pmb-tombol pmb-tombol--garis" href="#jadwal">Lihat jadwal</a>
                </div>
            </div>

            <img class="pmb-lp-hero__gambar" src="{{ $gambarHero }}" alt="Suasana kampus Universitas Nurdin Hamzah">
        </div>
    </section>

    {{-- ===== Jalur pendaftaran ===== --}}
    <section class="pmb-lp-section" id="jalur">
        <div class="pmb-lp-wrap pmb-lp-jalur">
            <div>
                <h2 class="pmb-lp-judul">Pilih Jalur Pendaftaran</h2>
                <p class="pmb-lp-teks">
                    Berikut informasi jalur yang dibuka untuk Penerimaan Mahasiswa Baru
                    Universitas Nurdin Hamzah tahun akademik {{ $tahunAjaran }}.
                </p>
                <a class="pmb-tombol pmb-tombol--kecil" href="{{ $urlDaftar }}">Mulai mendaftar</a>
            </div>

            <div class="pmb-lp-grid pmb-lp-grid--2">
                <article class="pmb-lp-kartu">
                    <span class="pmb-lp-kartu__no">01</span>
                    <h3 class="pmb-lp-kartu__judul">Reguler</h3>
                    <p class="pmb-lp-kartu__teks">Seleksi masuk melalui tes seleksi, terbuka untuk lulusan SMA/SMK atau sederajat.</p>
                </article>

                <article class="pmb-lp-kartu">
                    <span class="pmb-lp-kartu__no">02</span>
                    <h3 class="pmb-lp-kartu__judul">Beasiswa</h3>
                    <p class="pmb-lp-kartu__teks">Jalur dengan bantuan biaya pendidikan bagi pendaftar yang memenuhi persyaratan.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- ===== Jadwal gelombang ===== --}}
    <section class="pmb-lp-section pmb-lp-section--abu" id="jadwal">
        <div class="pmb-lp-wrap">
            <h2 class="pmb-lp-judul">Jadwal Pendaftaran {{ $tahunAjaran }}</h2>

            @forelse ($seleksi->chunk(3) as $baris)
                <div class="pmb-lp-grid pmb-lp-grid--3" style="{{ $loop->first ? '' : 'margin-top: 14px;' }}">
                    @foreach ($baris as $s)
                        @php [$label, $varian] = $statusGelombang($s); @endphp
                        <article class="pmb-lp-kartu">
                            <div class="pmb-lp-kartu__baris">
                                <h3 class="pmb-lp-kartu__judul">Gelombang {{ $s->gelombang }}</h3>
                                <span class="pmb-badge pmb-badge--{{ $varian }}">{{ $label }}</span>
                            </div>
                            <p class="pmb-lp-kartu__teks">{{ $tanggal($s->tanggal_mulai) }} - {{ $tanggal($s->tanggal_selesai) }}</p>
                        </article>
                    @endforeach
                </div>
            @empty
                <p class="pmb-lp-teks">Jadwal gelombang belum diumumkan.</p>
            @endforelse
        </div>
    </section>

    {{-- ===== Program studi ===== --}}
    <section class="pmb-lp-section" id="prodi">
        <div class="pmb-lp-wrap">
            <h2 class="pmb-lp-judul">Program Studi S1</h2>

            @if ($prodi->isEmpty())
                <p class="pmb-lp-teks">Daftar program studi belum tersedia.</p>
            @else
                <div class="pmb-lp-grid pmb-lp-grid--prodi">
                    @foreach ($prodi as $p)
                        <article class="pmb-lp-kartu pmb-lp-kartu--prodi">
                            <span class="pmb-lp-kartu__no">S1</span>
                            <h3 class="pmb-lp-kartu__judul">{{ $p->nama_prodi }}</h3>
                            <p class="pmb-lp-kartu__teks">Kode {{ $p->kode_prodi }}</p>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

</main>

{{-- ===== Footer ===== --}}
<footer class="pmb-lp-footer">
    <div class="pmb-lp-wrap">
        <div class="pmb-lp-footer__grid">
            <div>
                <h2 class="pmb-lp-footer__judul">Universitas Nurdin Hamzah</h2>
                <p>Penerimaan mahasiswa baru tahun akademik {{ $tahunAjaran }}.</p>
            </div>

            <div>
                <h2 class="pmb-lp-footer__judul">Kontak kami</h2>
                @if ($kontak['alamat'])  <p>{{ $kontak['alamat'] }}</p> @endif
                @if ($kontak['telepon']) <p>{{ $kontak['telepon'] }}</p> @endif
                @if ($kontak['email'])   <p><a href="mailto:{{ $kontak['email'] }}">{{ $kontak['email'] }}</a></p> @endif
                @if (! $kontak['alamat'] && ! $kontak['telepon'] && ! $kontak['email'])
                    <p>Hubungi panitia penerimaan mahasiswa baru.</p>
                @endif
            </div>
        </div>

        <p class="pmb-lp-footer__salin">&copy; {{ date('Y') }} Universitas Nurdin Hamzah. Hak cipta dilindungi.</p>
    </div>
</footer>

</body>
</html>