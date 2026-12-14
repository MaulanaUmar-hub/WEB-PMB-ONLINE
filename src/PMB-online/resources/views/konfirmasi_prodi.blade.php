<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Penentuan prodi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    {{-- CSS manual, di luar public/build supaya ikut ter-commit --}}
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="pmb-body">

@include('partials.topbar')

@php
    // 0 = belum ditentukan, 'Tidak Lulus', atau kode_prodi tempat diterima
    $sudahDiterima = fn ($p) => $p->isDiterima();
    $sudahGagal    = fn ($p) => $p->kelulusan === \App\Models\data_pendaftar::TIDAK_LULUS;

    $totalPeserta    = $pendaftar->count();
    $totalDiterima   = $pendaftar->filter($sudahDiterima)->count();
    $belumDitentukan = $totalPeserta - $totalDiterima - $pendaftar->filter($sudahGagal)->count();
    $belumDinilai    = $pendaftar->reject($sudahDiterima)->filter(fn ($p) => (float) $p->nilai <= 0)->count();

    $totalKuota = (int) $prodi->sum('kuota');
    $sisaKuota  = max($totalKuota - (int) collect($terisi)->sum(), 0);
@endphp

<div class="pmb-layout pmb-layout--penuh">
    <main class="pmb-main">

        <header class="pmb-hero">
            <div>
                <h1 class="pmb-hero__judul">Penentuan prodi</h1>
                <p class="pmb-hero__sub">
                    Peserta diurutkan dari nilai tertinggi per program studi. Baris merah berarti nilai di bawah passing grade.
                </p>
            </div>

            <form action="{{ route('store.prodi') }}" method="POST"
                  onsubmit="return confirm('Jalankan seleksi kelulusan sekarang? Peserta yang sudah dinilai tetapi tidak diterima akan ditetapkan Tidak Lulus. Hasil tidak bisa diulang.');">
                @csrf
                <button class="pmb-tombol" type="submit" @disabled($belumDitentukan === 0)>Jalankan seleksi</button>
            </form>
        </header>

        @if (session('success'))
            <div class="pmb-alert pmb-alert--sukses">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="pmb-alert pmb-alert--error">{{ session('error') }}</div>
        @endif

        <section class="pmb-info">
            <div class="pmb-info__item">
                <span class="pmb-info__label">Peserta terverifikasi</span>
                <span class="pmb-info__nilai pmb-info__nilai--nomor">{{ $totalPeserta }}</span>
            </div>
            <div class="pmb-info__item">
                <span class="pmb-info__label">Sudah diterima</span>
                <span class="pmb-info__nilai pmb-info__nilai--nomor">{{ $totalDiterima }}</span>
            </div>
            <div class="pmb-info__item">
                <span class="pmb-info__label">Belum ditentukan</span>
                <span class="pmb-info__nilai pmb-info__nilai--nomor">{{ $belumDitentukan }}</span>
            </div>
            <div class="pmb-info__item">
                <span class="pmb-info__label">Sisa kuota</span>
                <span class="pmb-info__nilai pmb-info__nilai--nomor">{{ $sisaKuota }} / {{ $totalKuota }}</span>
            </div>
            @if ($belumDitentukan === 0 && $totalPeserta > 0)
                <span class="pmb-badge pmb-badge--selesai pmb-info__status">Semua sudah ditentukan</span>
            @elseif ($totalPeserta > 0)
                <span class="pmb-badge pmb-badge--aktif pmb-info__status">Menunggu seleksi</span>
            @endif
        </section>

        <div class="pmb-notice">
            Konfirmasi hanya boleh dilakukan setelah jadwal tes selesai dan semua nilai sudah diisi.
        </div>
        @if ($belumDinilai > 0)
            <div class="pmb-notice">
                {{ $belumDinilai }} peserta belum dinilai (nilai 0) dan tidak akan ikut diterima.
            </div>
        @endif

        {{-- Tab pilihan --}}
        <nav class="pmb-tabs" aria-label="Pilihan program studi">
            @foreach ([1, 2, 3] as $n)
                <a class="pmb-tab {{ $pilihan === $n ? 'is-active' : '' }}"
                   href="{{ route('konfirmasi.prodi', ['pilihan' => $n]) }}"
                   @if ($pilihan === $n) aria-current="page" @endif>Pilihan {{ $n }}</a>
            @endforeach
        </nav>

        @forelse ($prodi as $pr)
            @php
                $calon = $perProdi[$pr->kode_prodi] ?? collect();
                $isi   = (int) ($terisi[$pr->kode_prodi] ?? 0);
            @endphp

            <section class="pmb-progres">
                <div class="pmb-prodi-head">
                    <h2 class="pmb-progres__judul">Calon {{ $pr->nama_prodi }}</h2>
                    <span class="pmb-badge pmb-badge--menunggu">Passing grade {{ $pr->nilai }}</span>
                    <span class="pmb-badge {{ $isi >= $pr->kuota ? 'pmb-badge--selesai' : 'pmb-badge--aktif' }}">
                        Kuota {{ $isi }} / {{ $pr->kuota }}
                    </span>
                </div>

                <div class="pmb-tabel-wrap">
                    <table class="pmb-tabel">
                        <thead>
                            <tr>
                                <th class="is-angka">No</th>
                                <th>Peserta</th>
                                <th class="is-angka">Nilai tes</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($calon as $i => $p)
                                @php
                                    $dinilai = (float) $p->nilai > 0;
                                    $gagal   = $dinilai && ! $sudahDiterima($p) && $p->nilai < $pr->nilai;
                                @endphp
                                <tr class="{{ $gagal ? 'is-gagal' : '' }}">
                                    <td class="is-angka">{{ $i + 1 }}</td>
                                    <td>
                                        {{ $nama[$p->email] ?? '-' }}
                                        <span class="pmb-tabel__sub">ID {{ $p->id }}</span>
                                    </td>
                                    <td class="is-angka">{{ $dinilai ? $p->nilai : '-' }}</td>
                                    <td>
                                        @if ($sudahDiterima($p) && (string) $p->kelulusan === (string) $pr->kode_prodi)
                                            <span class="pmb-badge pmb-badge--selesai">Diterima</span>
                                        @elseif ($sudahDiterima($p))
                                            <span class="pmb-badge pmb-badge--terkunci">Diterima di {{ $p->kelulusan }}</span>
                                        @elseif ($sudahGagal($p))
                                            <span class="pmb-badge pmb-badge--gagal">Tidak Lulus</span>
                                        @elseif (! $dinilai)
                                            <span class="pmb-badge pmb-badge--terkunci">Belum dinilai</span>
                                        @elseif ($gagal)
                                            <span class="pmb-badge pmb-badge--gagal">Di bawah passing grade</span>
                                        @else
                                            <span class="pmb-badge pmb-badge--menunggu">Memenuhi passing grade</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="pmb-kosong">Belum ada peserta yang memilih prodi ini sebagai pilihan {{ $pilihan }}.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <div class="pmb-notice">Belum ada program studi.</div>
        @endforelse

    </main>
</div>

</body>
</html>
