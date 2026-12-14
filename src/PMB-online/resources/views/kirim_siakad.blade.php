<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kirim ke Siakad</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="pmb-body">

@include('partials.topbar')

<div class="pmb-layout pmb-layout--penuh">
    <main class="pmb-main">

        <header class="pmb-hero">
            <div>
                <h1 class="pmb-hero__judul">Kirim ke Siakad</h1>
                <p class="pmb-hero__sub">
                    Data peserta yang daftar ulangnya sudah diverifikasi dikirim ke database SiakadUNH.
                </p>
            </div>

            <form action="{{ route('admin.siakad.kirim') }}" method="POST"
                  onsubmit="return confirm('Kirim data peserta ke SiakadUNH?');">
                @csrf
                <button class="pmb-tombol" type="submit" @disabled(! $bisaKirim || $peserta->isEmpty())>Kirim ke SiakadUNH</button>
            </form>
        </header>

        @if (session('success'))
            <div class="pmb-alert pmb-alert--sukses">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="pmb-alert pmb-alert--error">{{ session('error') }}</div>
        @endif

        <div class="pmb-notice">Data hanya boleh dikirim pada tanggal {{ $tanggalKirim->format('d-m-Y') }}.</div>

        <section class="pmb-progres">
            <h2 class="pmb-progres__judul">Data PMB</h2>

            <div class="pmb-tabel-wrap">
                <table class="pmb-tabel">
                    <thead>
                        <tr>
                            <th class="is-angka">No. pendaftaran</th>
                            <th>Peserta</th>
                            <th>Prodi</th>
                            <th>Kelas</th>
                            <th>Status kirim</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($peserta as $p)
                            <tr>
                                <td class="is-angka">{{ $p->pendaftar->id }}</td>
                                <td>
                                    {{ $nama[$p->email] ?? '-' }}
                                    <span class="pmb-tabel__sub">{{ $p->email }}</span>
                                </td>
                                <td>{{ $p->pendaftar->kelulusan }}</td>
                                <td>{{ $p->kelas ?? '-' }}</td>
                                <td>
                                    @if ($terkirim->has($p->pendaftar->id))
                                        <span class="pmb-badge pmb-badge--selesai">Sudah dikirim</span>
                                        <span class="pmb-tabel__sub">{{ $terkirim[$p->pendaftar->id]->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</span>
                                    @else
                                        <span class="pmb-badge pmb-badge--aktif">Belum dikirim</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="pmb-kosong">Belum ada daftar ulang yang terverifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </main>
</div>

</body>
</html>
