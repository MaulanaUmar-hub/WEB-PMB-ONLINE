<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar seleksi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('build/assets/css/style.css') }}">
</head>
<body class="pmb-body">

@include('partials.topbar')

@php
    /*
     * Data sidebar. Sama dengan di dashboard.blade.php dan biodata.blade.php.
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
                <h1 class="pmb-hero__judul">Daftar seleksi</h1>
                <p class="pmb-hero__sub">Pilih jalur, jadwal, dan program studi. Pilihan 2 dan 3 bersifat opsional.</p>
            </div>
        </header>

        {{-- ===== Form: markup mengikuti template, class pmb-form hanya untuk scope CSS ===== --}}
        <form class="pmb-form" method="POST" action="{{ route('store.seleksi') }}">
            @csrf

            <section class="card">
                <h2>Jalur dan jadwal</h2>

                <div class="field">
                    <label for="jalur">Jalur pendaftaran *</label>
                    <select name="jalur" id="jalur" required>
                        <option value="reguler" {{ old('jalur', $pendaftar->jalur ?? '') == 'reguler' ? 'selected' : '' }}>reguler</option>
                        <option value="beasiswa" {{ old('jalur', $pendaftar->jalur ?? '') == 'beasiswa' ? 'selected' : '' }}>beasiswa</option>
                    </select>
                    @error('jalur')
                        <span class="err">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="jadwal">Jadwal *</label>
                    <select name="jadwal" required id="jadwal">
                        @foreach ($jadwal as $j)
                            <option value="{{ $j->id }}"
                                {{ old('jadwal', $pendaftar->jadwal ?? '') == $j->id ? 'selected' : '' }}>
                                {{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}
                            </option>
                        @endforeach
                    </select>
                    <span class="hint">Pilih jadwal yang tersedia.</span>
                    @error('jadwal')
                        <span class="err">{{ $message }}</span>
                    @enderror
                    <ul class="schedule">
                        @forelse ($jadwal as $j)
                            <li>{{ $j->sesi }}: {{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}</li>
                        @empty
                            <li>Belum ada jadwal yang tersedia.</li>
                        @endforelse
                    </ul>
                </div>
            </section>

            <section class="card">
                <h2>Pilihan program studi</h2>

                <div class="field">
                    <label for="Pilihan1">Pilihan 1 *</label>
                    <select name="Pilihan1" required id="Pilihan1">
                        @foreach ($prodi as $p)
                            <option value="{{ $p->kode_prodi }}"
                                {{ old('Pilihan1', $pendaftar->Pilihan1 ?? '') == $p->kode_prodi ? 'selected' : '' }}>
                                {{ $p->kode_prodi }} - {{ $p->nama_prodi }}
                            </option>
                        @endforeach
                    </select>
                    @error('Pilihan1')
                        <span class="err">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="Pilihan2">Pilihan 2</label>
                    <select name="Pilihan2" id="Pilihan2">
                        <option value="0">Tidak ada</option>
                        @foreach ($prodi as $p)
                            <option value="{{ $p->kode_prodi }}"
                                {{ old('Pilihan2', $pendaftar->Pilihan2 ?? '') == $p->kode_prodi ? 'selected' : '' }}>
                                {{ $p->kode_prodi }} - {{ $p->nama_prodi }}
                            </option>
                        @endforeach
                    </select>
                    @error('Pilihan2')
                        <span class="err">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="Pilihan3">Pilihan 3</label>
                    <select name="Pilihan3" id="Pilihan3">
                        <option value="0">Tidak ada</option>
                        @foreach ($prodi as $p)
                            <option value="{{ $p->kode_prodi }}"
                                {{ old('Pilihan3', $pendaftar->Pilihan3 ?? '') == $p->kode_prodi ? 'selected' : '' }}>
                                {{ $p->kode_prodi }} - {{ $p->nama_prodi }}
                            </option>
                        @endforeach
                    </select>
                    @error('Pilihan3')
                        <span class="err">{{ $message }}</span>
                    @enderror
                </div>
            </section>

            <div class="actions">
                <a href="{{ route('biodata.input') }}" class="btn btn-ghost">Kembali</a>
                <button type="submit" class="btn btn-dark">Daftar</button>
            </div>
        </form>

    </main>
</div>

</body>
</html>