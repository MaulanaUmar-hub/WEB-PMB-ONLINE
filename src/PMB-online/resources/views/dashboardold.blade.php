@extends('layouts.portal')

@section('title', 'Beranda')
@section('heading', 'Beranda')
@section('crumb', 'Beranda')
@section('lead')
    Halo, {{ auth()->user()->name }}. Ikuti tahapan di bawah sampai pendaftaran Anda selesai.
@endsection

@section('content')
@php
    // Pilihan prodi kosong disimpan sebagai "0" -> tampilkan "-"
    $nilai = fn ($v) => ($v === null || $v === '' || $v === '0' || $v === 0) ? '-' : $v;

    $selesai = collect([$biodataLengkap, $sudahDaftar, $sudahKonfirmasi, $sudahBayar])->filter()->count();
    $persen = (int) round($selesai / 4 * 100);

    $langkah = [
        [
            'no' => '01', 'judul' => 'Biodata',
            'desc' => 'Data diri sesuai dokumen resmi.',
            'selesai' => (bool) $biodataLengkap,
            'tombol' => $sudahKonfirmasi ? null : ($biodataLengkap ? 'Perbarui' : 'Isi biodata'),
            'url' => route('biodata.input'),
            'tunggu' => null,
            'kunci' => 'Terkunci setelah konfirmasi',
        ],
        [
            'no' => '02', 'judul' => 'Pendaftaran',
            'desc' => 'Jalur, gelombang, dan program studi pilihan.',
            'selesai' => (bool) $sudahDaftar,
            'tombol' => $sudahKonfirmasi ? null : ($biodataLengkap ? ($sudahDaftar ? 'Perbarui' : 'Daftar seleksi') : null),
            'url' => route('daftar.seleksi'),
            'tunggu' => 'Lengkapi biodata terlebih dahulu.',
            'kunci' => 'Terkunci setelah konfirmasi',
        ],
        [
            'no' => '03', 'judul' => 'Konfirmasi',
            'desc' => 'Periksa ulang data sebelum dikunci.',
            'selesai' => (bool) $sudahKonfirmasi,
            'tombol' => (!$sudahKonfirmasi && $biodataLengkap && $sudahDaftar) ? 'Konfirmasi' : null,
            'url' => route('konfirmasi'),
            'tunggu' => 'Selesaikan biodata dan pendaftaran terlebih dahulu.',
            'kunci' => 'Sudah dikonfirmasi',
        ],
        [
            'no' => '04', 'judul' => 'Pembayaran',
            'desc' => 'Unggah bukti pembayaran biaya formulir.',
            'selesai' => (bool) $sudahBayar,
            'tombol' => $sudahKonfirmasi ? ($sudahBayar ? 'Ganti bukti' : 'Upload bukti') : null,
            'url' => route('pembayaran'),
            'tunggu' => 'Konfirmasi data terlebih dahulu.',
            'kunci' => null,
        ],
    ];

    // Index tahap pertama yang belum selesai (false jika semua selesai)
    $berikutnya = collect($langkah)->search(fn ($l) => !$l['selesai']);
@endphp

<div class="grid-2">
    <div>
        @if ($semuaSelesai)
            <section class="card success">
                <h2> Selamat mengikuti ujian!</h2>
                <p>Semua tahapan pendaftaran Anda sudah selesai.</p>
                <p><strong>Ruangan Seleksi:</strong> {{ $namaRuang ?? 'Akan diumumkan' }}</p>
            </section>
        @elseif ($berikutnya !== false)
            <section class="card next">
                <span class="tag">Langkah berikutnya</span>
                <h2>{{ $langkah[$berikutnya]['judul'] }}</h2>
                <p>{{ $langkah[$berikutnya]['desc'] }}</p>
                @if ($langkah[$berikutnya]['tombol'])
                    <a href="{{ $langkah[$berikutnya]['url'] }}" class="btn">{{ $langkah[$berikutnya]['tombol'] }}</a>
                @endif
            </section>
        @endif

        <section class="card">
            <div class="card-head">
                <h2>Progres pendaftaran</h2>
                <span class="sub">{{ $selesai }} dari 4 tahap selesai</span>
            </div>
            <div class="progress" role="progressbar" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100">
                <span style="width: {{ $persen }}%"></span>
            </div>
        </section>

        @foreach ($langkah as $i => $l)
            <div class="step-row {{ $l['selesai'] ? 'done' : '' }}">
                <div class="no">{{ $l['no'] }}</div>

                <div>
                    <h3>
                        {{ $l['judul'] }}
                        @if ($l['selesai'])
                            <span class="badge ok">Selesai</span>
                        @elseif ($i === $berikutnya)
                            <span class="badge on">Langkah berikutnya</span>
                        @else
                            <span class="badge">Menunggu</span>
                        @endif
                    </h3>
                    <p>{{ $l['desc'] }}</p>
                </div>

                <div class="aksi">
                    @if ($l['tombol'])
                        <a href="{{ $l['url'] }}" class="btn {{ $l['selesai'] ? 'btn-ghost' : 'btn-dark' }}">{{ $l['tombol'] }}</a>
                    @elseif ($l['selesai'])
                        <span class="sub">{{ $l['kunci'] }}</span>
                    @else
                        <span class="sub">{{ $l['tunggu'] }}</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <aside>
        <section class="card">
            <h2>Ringkasan</h2>

            <dl class="data compact">
                <dt>Nama</dt>
                <dd>{{ $biodata->nama ?? '-' }}</dd>

                <dt>Gelombang</dt>
                <dd>{{ $pendaftar->gelombang ?? '-' }}</dd>

                <dt>Jalur</dt>
                <dd>{{ $pendaftar->jalur ?? '-' }}</dd>

                <dt>Pilihan 1</dt>
                <dd>{{ $nilai($pendaftar->Pilihan1 ?? null) }}</dd>

                <dt>Pilihan 2</dt>
                <dd>{{ $nilai($pendaftar->Pilihan2 ?? null) }}</dd>

                <dt>Pilihan 3</dt>
                <dd>{{ $nilai($pendaftar->Pilihan3 ?? null) }}</dd>

                <dt>Ruangan</dt>
                <dd>{{ $semuaSelesai ? ($namaRuang ?? 'Akan diumumkan') : '-' }}</dd>
            </dl>
        </section>

        <div class="note">
            <span class="tag">Catatan</span>
            <p>Biodata dan pendaftaran tidak dapat diubah lagi setelah dikonfirmasi.</p>
        </div>
    </aside>
</div>
@endsection
