<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi pembayaran</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    {{-- Kalau pindah ke public/assets/css, cukup ganti path di bawah ini --}}
    <link rel="stylesheet" href="{{ asset('build/assets/css/style.css') }}">
</head>
<body class="pmb-body">

@include('partials.topbar')

@php
    // menunggu = bukti sudah diunggah, belum diverifikasi | belum = belum upload | selesai = verified
    $statusBayar = function ($p) {
        $b = $p->dataPembayaran;
        if (! $b || ! $b->path) return 'belum';
        return $b->confirmed ? 'selesai' : 'menunggu';
    };

    $jumlah = $pendaftar->groupBy($statusBayar)->map->count();
    $menunggu = $jumlah['menunggu'] ?? 0;
    $belum    = $jumlah['belum'] ?? 0;
    $selesai  = $jumlah['selesai'] ?? 0;
@endphp

<div class="pmb-layout pmb-layout--penuh">
    <main class="pmb-main">

        <header class="pmb-hero">
            <div>
                <h1 class="pmb-hero__judul">Verifikasi pembayaran</h1>
                <p class="pmb-hero__sub">
                    Periksa bukti pembayaran peserta. Setelah diverifikasi, peserta otomatis mendapat ruang ujian sesuai gelombangnya.
                </p>
            </div>
        </header>

        @if (session('success'))
            <div class="pmb-alert pmb-alert--sukses">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="pmb-alert pmb-alert--error">{{ session('error') }}</div>
        @endif

        <section class="pmb-info">
            <div class="pmb-info__item">
                <span class="pmb-info__label">Total pendaftar</span>
                <span class="pmb-info__nilai pmb-info__nilai--nomor">{{ $pendaftar->count() }}</span>
            </div>
            <div class="pmb-info__item">
                <span class="pmb-info__label">Menunggu verifikasi</span>
                <span class="pmb-info__nilai pmb-info__nilai--nomor">{{ $menunggu }}</span>
            </div>
            <div class="pmb-info__item">
                <span class="pmb-info__label">Belum upload bukti</span>
                <span class="pmb-info__nilai pmb-info__nilai--nomor">{{ $belum }}</span>
            </div>
            <div class="pmb-info__item">
                <span class="pmb-info__label">Terverifikasi</span>
                <span class="pmb-info__nilai pmb-info__nilai--nomor">{{ $selesai }}</span>
            </div>
            @if ($menunggu > 0)
                <span class="pmb-badge pmb-badge--aktif pmb-info__status">{{ $menunggu }} perlu diverifikasi</span>
            @elseif ($pendaftar->count() > 0)
                <span class="pmb-badge pmb-badge--selesai pmb-info__status">Tidak ada antrean</span>
            @endif
        </section>

        <section class="pmb-progres">
            <h2 class="pmb-progres__judul">Daftar pembayaran</h2>

            <div class="pmb-tabel-wrap">
                <table class="pmb-tabel">
                    <thead>
                        <tr>
                            <th class="is-angka">ID</th>
                            <th>Peserta</th>
                            <th>Gelombang</th>
                            <th>Bukti</th>
                            <th>Status</th>
                            <th>Ruangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendaftar as $p)
                            @php
                                $bayar  = $p->dataPembayaran;
                                $status = $statusBayar($p);
                            @endphp
                            <tr>
                                <td class="is-angka">{{ $p->id }}</td>
                                <td>
                                    {{ $nama[$p->email] ?? '-' }}
                                    <span class="pmb-tabel__sub">{{ $p->email }}</span>
                                </td>
                                <td>{{ $p->gelombang ?? '-' }}</td>
                                <td>
                                    @if ($bayar && $bayar->path)
                                        <a href="{{ asset('storage/' . $bayar->path) }}" target="_blank" rel="noopener"
                                           title="Buka bukti (ID pembayaran {{ $bayar->id }})">
                                            <img src="{{ asset('storage/' . $bayar->path) }}" alt="Bukti pembayaran"
                                                 style="width:56px;height:56px;object-fit:cover;border-radius:6px;border:1px solid #e4e1ea;cursor:zoom-in;">
                                        </a>
                                    @else
                                        <span class="pmb-tabel__sub">Tidak ada</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($status === 'selesai')
                                        <span class="pmb-badge pmb-badge--selesai">Terverifikasi</span>
                                    @elseif ($status === 'menunggu')
                                        <span class="pmb-badge pmb-badge--aktif">Menunggu verifikasi</span>
                                    @else
                                        <span class="pmb-badge pmb-badge--terkunci">Belum upload</span>
                                    @endif
                                </td>
                                <td>{{ $status === 'selesai' && $p->ruangan ? $p->ruangan : '-' }}</td>
                                <td>
                                    @if ($status === 'menunggu')
                                        <form action="{{ route('admin.verifikasi.verify', $p->id) }}" method="POST"
                                              onsubmit="return confirm('Verifikasi pembayaran peserta ini?');">
                                            @csrf
                                            <button class="pmb-tombol pmb-tombol--kecil" type="submit">Verifikasi</button>
                                        </form>
                                    @else
                                        <span class="pmb-tabel__sub">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="pmb-kosong">Belum ada pendaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </main>
</div>

</body>
</html>
