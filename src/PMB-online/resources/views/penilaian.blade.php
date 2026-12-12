<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Penilaian peserta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    {{-- Kalau pindah ke public/assets/css, cukup ganti path di bawah ini --}}
    <link rel="stylesheet" href="{{ asset('build/assets/css/style.css') }}">
</head>
<body class="pmb-body">

@include('partials.topbar')

@php
    // nilai 0 = belum dinilai
    $sudahDinilai = $pendaftar->filter(fn ($p) => (float) $p->nilai > 0)->count();
    $belumDinilai = $pendaftar->count() - $sudahDinilai;
@endphp

<div class="pmb-layout pmb-layout--penuh">
    <main class="pmb-main">

        <header class="pmb-hero">
            <div>
                <h1 class="pmb-hero__judul">Penilaian peserta</h1>
                <p class="pmb-hero__sub">
                    Isi nilai peserta yang pembayarannya sudah terverifikasi. Kolom yang dikosongkan tidak mengubah nilai yang sudah ada.
                </p>
            </div>

            @if ($pendaftar->isNotEmpty())
                <button class="pmb-tombol" type="submit" form="form-nilai">Simpan semua nilai</button>
            @endif
        </header>

        @if (session('success'))
            <div class="pmb-alert pmb-alert--sukses">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="pmb-alert pmb-alert--error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="pmb-alert pmb-alert--error">
                <span class="pmb-alert__judul">Nilai belum disimpan</span>
                {{ $errors->first() }}
            </div>
        @endif

        <section class="pmb-info">
            <div class="pmb-info__item">
                <span class="pmb-info__label">Peserta</span>
                <span class="pmb-info__nilai pmb-info__nilai--nomor">{{ $pendaftar->count() }}</span>
            </div>
            <div class="pmb-info__item">
                <span class="pmb-info__label">Sudah dinilai</span>
                <span class="pmb-info__nilai pmb-info__nilai--nomor">{{ $sudahDinilai }}</span>
            </div>
            <div class="pmb-info__item">
                <span class="pmb-info__label">Belum dinilai</span>
                <span class="pmb-info__nilai pmb-info__nilai--nomor">{{ $belumDinilai }}</span>
            </div>
            @if ($pendaftar->isNotEmpty())
                @if ($belumDinilai === 0)
                    <span class="pmb-badge pmb-badge--selesai pmb-info__status">Semua sudah dinilai</span>
                @else
                    <span class="pmb-badge pmb-badge--aktif pmb-info__status">{{ $belumDinilai }} belum dinilai</span>
                @endif
            @endif
        </section>

        <section class="pmb-progres">
            <h2 class="pmb-progres__judul">Daftar nilai</h2>

            <form id="form-nilai" method="POST" action="{{ route('store.nilai') }}">
                @csrf

                <div class="pmb-tabel-wrap">
                    <table class="pmb-tabel">
                        <thead>
                            <tr>
                                <th class="is-angka">ID</th>
                                <th>Peserta</th>
                                <th>Gelombang</th>
                                <th>Ruangan</th>
                                <th>Status</th>
                                <th class="is-angka">Nilai (0-100)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pendaftar as $p)
                                @php
                                    $dinilai = (float) $p->nilai > 0;
                                    // old() mengembalikan isian terakhir kalau validasi gagal
                                    $isi = old('nilai.' . $p->id, $dinilai ? $p->nilai : '');
                                @endphp
                                <tr>
                                    <td class="is-angka">{{ $p->id }}</td>
                                    <td>
                                        {{ $nama[$p->email] ?? '-' }}
                                        <span class="pmb-tabel__sub">{{ $p->email }}</span>
                                    </td>
                                    <td>{{ $p->gelombang ?? '-' }}</td>
                                    <td>{{ $p->ruangan ?: '-' }}</td>
                                    <td>
                                        @if ($dinilai)
                                            <span class="pmb-badge pmb-badge--selesai">Sudah dinilai</span>
                                        @else
                                            <span class="pmb-badge pmb-badge--terkunci">Belum dinilai</span>
                                        @endif
                                    </td>
                                    <td class="is-angka">
                                        <input class="pmb-input-nilai {{ $errors->has('nilai.' . $p->id) ? 'is-error' : '' }}"
                                               type="number" name="nilai[{{ $p->id }}]" value="{{ $isi }}"
                                               min="0" max="100" step="any" placeholder="nilai"
                                               aria-label="Nilai peserta {{ $p->id }}">
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="pmb-kosong">Belum ada peserta yang pembayarannya terverifikasi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($pendaftar->isNotEmpty())
                    <div class="pmb-hasil-aksi">
                        <button class="pmb-tombol" type="submit">Simpan semua nilai</button>
                    </div>
                @endif
            </form>
        </section>

    </main>
</div>

</body>
</html>
