<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi daftar ulang</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="pmb-body">

@include('partials.topbar')

@php
    $berkas = [
        'file_ijazah'     => 'Ijazah',
        'file_foto'       => 'Foto',
        'file_ktp'        => 'KTP',
        'file_kk'         => 'KK',
        'file_pernyataan' => 'Pernyataan',
        'file_sehat'      => 'Surat sehat',
        'file_bukti'      => 'Bukti bayar',
    ];
@endphp

<div class="pmb-layout pmb-layout--penuh">
    <main class="pmb-main">

        <header class="pmb-hero">
            <div>
                <h1 class="pmb-hero__judul">Verifikasi daftar ulang</h1>
                <p class="pmb-hero__sub">
                    Periksa dokumen peserta. Setelah diverifikasi, peserta resmi diterima sebagai mahasiswa.
                </p>
            </div>
        </header>

        @if (session('success'))
            <div class="pmb-alert pmb-alert--sukses">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="pmb-alert pmb-alert--error">{{ session('error') }}</div>
        @endif

        <section class="pmb-progres">
            <h2 class="pmb-progres__judul">Daftar ulang masuk</h2>

            <div class="pmb-tabel-wrap">
                <table class="pmb-tabel">
                    <thead>
                        <tr>
                            <th class="is-angka">ID</th>
                            <th>Peserta</th>
                            <th>Prodi</th>
                            <th>Pembayaran</th>
                            <th>Dokumen</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftarUlang as $d)
                            <tr>
                                <td class="is-angka">{{ $d->id }}</td>
                                <td>
                                    {{ $nama[$d->email] ?? '-' }}
                                    <span class="pmb-tabel__sub">{{ $d->email }}</span>
                                </td>
                                <td>{{ $d->pendaftar->kelulusan ?? '-' }}</td>
                                <td>
                                    Rp{{ number_format((int) $d->nominal, 0, ',', '.') }}
                                    <span class="pmb-tabel__sub">{{ $d->bank_pengirim }} a.n. {{ $d->nama_rekening }}</span>
                                </td>
                                <td>
                                    @foreach ($berkas as $kolom => $label)
                                        @if ($d->$kolom)
                                            <a href="{{ asset('storage/' . $d->$kolom) }}" target="_blank" rel="noopener">{{ $label }}</a><br>
                                        @endif
                                    @endforeach
                                </td>
                                <td>
                                    @if ($d->confirmed == 1)
                                        <span class="pmb-badge pmb-badge--selesai">Terverifikasi</span>
                                    @else
                                        <span class="pmb-badge pmb-badge--aktif">Menunggu verifikasi</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($d->confirmed == 1)
                                        <span class="pmb-tabel__sub">-</span>
                                    @else
                                        <form action="{{ route('admin.daftar.ulang.verify', $d->id) }}" method="POST"
                                              onsubmit="return confirm('Verifikasi daftar ulang peserta ini?');">
                                            @csrf
                                            <button class="pmb-tombol pmb-tombol--kecil" type="submit">Verifikasi</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="pmb-kosong">Belum ada daftar ulang yang dikirim.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </main>
</div>

</body>
</html>
