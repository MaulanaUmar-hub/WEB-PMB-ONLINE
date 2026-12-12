{{-- Langkah 6: ringkasan. Dipakai juga sebagai tampilan baca saja setelah dikirim. --}}
@php
    $berkasWajib = ['file_ijazah', 'file_foto', 'file_ktp', 'file_kk', 'file_pernyataan'];

    $ringkasan = [
        1 => ['Konfirmasi', [
            'Kursi'      => 'Diambil',
            'Prodi'      => $pendaftar->kelulusan . ' - ' . ($prodiLulus->nama_prodi ?? '-'),
            'Kelas'      => $daftarUlang->kelas,
            'Ukuran jas' => $daftarUlang->ukuran_jas,
        ]],
        2 => ['Data pribadi', [
            'NIK'              => $biodata->nik,
            'NISN'             => $daftarUlang->nisn,
            'Nama ibu kandung' => $daftarUlang->nama_ibu,
            'Alamat'           => $daftarUlang->kabupaten . ', ' . $daftarUlang->provinsi,
            'KIP / KPS'        => $daftarUlang->penerima_kip === 'ya' ? $daftarUlang->nomor_kip : 'Tidak',
        ]],
        3 => ['Orang tua / wali', [
            'Ayah' => $daftarUlang->nama_ayah,
            'Ibu'  => $daftarUlang->nama_ibu,
            'Wali' => $daftarUlang->ada_wali === 'ya' ? $daftarUlang->nama_wali : 'Tidak ada',
        ]],
        4 => ['Pendidikan dan dokumen', [
            'Sekolah asal'  => $daftarUlang->asal_sekolah,
            'Tahun lulus'   => $daftarUlang->tahun_lulus,
            'Dokumen wajib' => collect($berkasWajib)->filter(fn ($b) => $daftarUlang->$b)->count() . ' dari ' . count($berkasWajib),
        ]],
        5 => ['Pembayaran', [
            'Bank'             => $daftarUlang->bank_pengirim,
            'Nama rekening'    => $daftarUlang->nama_rekening,
            'Nominal'          => 'Rp' . number_format((int) $daftarUlang->nominal, 0, ',', '.'),
            'Tanggal transfer' => $daftarUlang->tanggal_transfer,
        ]],
    ];
@endphp

@foreach ($ringkasan as $i => [$judulBagian, $data])
    <section class="card">
        <div class="card-head">
            <h2>0{{ $i }} {{ $judulBagian }} <span class="pmb-badge pmb-badge--selesai">LENGKAP</span></h2>
            @unless ($terkirim)
                <a href="{{ route('daftar.ulang', $i) }}" class="link-small">Ubah</a>
            @endunless
        </div>
        <div class="pmb-ringkas">
            @foreach ($data as $nama => $isiData)
                <div><span>{{ $nama }}</span>{{ $isiData ?: '-' }}</div>
            @endforeach
        </div>
    </section>
@endforeach

@unless ($terkirim)
    <section class="card">
        <h2>Pernyataan kebenaran data</h2>
        @include('partials.centang', ['kolom' => 'pernyataan', 'wajib' => true,
            'label' => 'Saya menyatakan data dan dokumen yang saya isi benar. Saya bersedia menerima sanksi bila di kemudian hari terbukti tidak benar.'])
    </section>
@endunless
