<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\biodata;
use App\Models\seleksi;
use App\Models\prodi;
use App\Models\data_pendaftar;
use App\Models\pembayaran;
use App\Models\ruang;
use App\Models\jadwal;
use App\Models\daftar_ulang;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;


class crud_pendaftaran extends Controller
{
    /**
     * Status pendaftar yang dipakai semua halaman (sidebar, topbar, dashboard).
     * Satu sumber supaya sidebar dan menu Kelulusan selalu konsisten.
     */
    private function flagPendaftar(): array
    {
        $email      = Auth::user()->email;
        $biodata    = biodata::where('email', $email)->first();
        $pendaftar  = data_pendaftar::where('email', $email)->first();
        $pembayaran = $pendaftar
            ? pembayaran::where('id_daftar', $pendaftar->id)->first()
            : null;

        $biodataLengkap  = (bool) ($biodata && $biodata->is_complete);
        $sudahDaftar     = (bool) $pendaftar;
        $sudahKonfirmasi = (bool) ($biodata && $pendaftar
                        && $biodata->confirmed == 1
                        && $pendaftar->confirmed == 1);
        $sudahUpload     = (bool) $pembayaran;                                // bukti bayar diunggah
        $sudahBayar      = (bool) ($pembayaran && $pembayaran->confirmed == 1); // dikonfirmasi panitia
        $semuaSelesai    = $biodataLengkap && $sudahDaftar && $sudahKonfirmasi && $sudahBayar;

        // Daftar ulang: hanya untuk yang sudah diterima (kelulusan berisi kode_prodi, bukan 0)
        $bisaDaftarUlang = $semuaSelesai
                        && $pendaftar->kelulusan
                        && (string) $pendaftar->kelulusan !== '0';
        $daftarUlang     = $bisaDaftarUlang
            ? daftar_ulang::where('email', $email)->first()
            : null;

        return compact(
            'biodata', 'pendaftar', 'pembayaran',
            'biodataLengkap', 'sudahDaftar', 'sudahKonfirmasi',
            'sudahUpload', 'sudahBayar', 'semuaSelesai',
            'bisaDaftarUlang', 'daftarUlang'
        );
    }

    public function dashboard()
    {
        $f         = $this->flagPendaftar();
        $pendaftar = $f['pendaftar'];
        $jadwal    = ($pendaftar && $pendaftar->jadwal)
            ? jadwal::where('id', $pendaftar->jadwal)->first()
            : null;

        return view('dashboard', $f + compact('jadwal'));
    }

    public function input_biodata()
    {
        $f = $this->flagPendaftar();

        // Sudah dikonfirmasi: data tidak boleh diubah lagi
        if ($f['biodata'] && $f['biodata']->confirmed == 1) {
            return redirect()->route('dashboard')
                ->with('error', 'Biodata sudah dikonfirmasi dan tidak dapat diubah.');
        }

        return view('biodata', $f);
    }

    public function store_biodata(Request $request)
    {
        $email   = Auth::user()->email;
        $biodata = biodata::where('email', $email)->first();

        if ($biodata && $biodata->confirmed == 1) {
            return redirect()->route('dashboard')
                ->with('error', 'Biodata sudah dikonfirmasi dan tidak dapat diubah.');
        }

        // Prototype: cukup terisi, format (jumlah digit dll.) sengaja tidak dicek
        $validated = $request->validate([
            'nama'            => 'required|string|max:255',
            'nik'             => 'required|string|max:255',
            'tempat_lahir'    => 'required|string|max:255',
            'tanggal_lahir'   => 'required|date',
            'gender'          => 'required|in:laki-laki,perempuan',
            'nisn'            => 'required|string|max:255',
            'agama'           => 'required|string|max:255',
            'nama_ibu'        => 'required|string|max:255',
            'kewarganegaraan' => 'required|string|max:255',
            'npwp'            => 'nullable|string|max:255',
            'alamat'          => 'required|string',
            'rt'              => 'required|string|max:255',
            'rw'              => 'required|string|max:255',
            'kelurahan'       => 'required|string|max:255',
            'kecamatan'       => 'required|string|max:255',
            'kabupaten'       => 'required|string|max:255',
            'provinsi'        => 'required|string|max:255',
            'kode_pos'        => 'required|string|max:255',
            'nomor_hp'        => 'required|string|max:255',
        ], [
            'required' => 'Kolom ini wajib diisi.',
            'date'     => 'Tanggal tidak valid.',
            'in'       => 'Pilihan tidak valid.',
            'max'      => 'Isian terlalu panjang.',
        ]);

        // confirmed hanya diubah jadi 1 lewat halaman konfirmasi
        biodata::updateOrCreate(
            ['email' => $email],
            $validated + ['confirmed' => 0]
        );

        return redirect()->route('daftar.seleksi')
            ->with('success', 'Biodata berhasil disimpan!');
    }

    public function daftar_seleksi()
    {
        $prodi   = Prodi::orderBy('nama_prodi')->get();
        $seleksi = Seleksi::where('status', 1)->get();
        $jadwal  = jadwal::all();

        return view('daftar', $this->flagPendaftar() + compact('prodi', 'seleksi', 'jadwal'));
    }

    public function simpan_pendaftaran(Request $request)
{
    $validated = $request->validate([
        'jalur'    => 'required|string',
        'Pilihan1' => 'required|string',
        'Pilihan2' => 'nullable|string',
        'Pilihan3' => 'nullable|string',
        'jadwal'   => 'required',
    ]);

    // Jadwal yang dipilih harus benar-benar ada di tabel jadwal
    $jadwalDipilih = jadwal::find($validated['jadwal']);

    if (! $jadwalDipilih) {
        return back()
            ->withErrors(['jadwal' => 'Jadwal yang dipilih tidak ditemukan.'])
            ->withInput();
    }

    // Ambil data lama kalau ada, kalau belum ada siapkan yang baru (belum disimpan)
    $pendaftar = data_pendaftar::firstOrNew(['email' => Auth::user()->email]);

    // Sudah dikonfirmasi: data tidak boleh diubah lagi
    if ($pendaftar->exists && $pendaftar->confirmed == 1) {
        return redirect()->route('dashboard')
            ->with('error', 'Pendaftaran sudah dikonfirmasi dan tidak dapat diubah.');
    }

    // Nilai awal HANYA diisi saat pertama kali mendaftar,
    // supaya menyimpan ulang tidak mereset confirmed, nilai, dan kelulusan.
    if (! $pendaftar->exists) {
        $pendaftar->forceFill([
            'status'     => 1,
            'ruangan'    => 0,
            'confirmed'  => 0,
            'pembayaran' => 0,
            'kelulusan'  => 0,
            'nilai'      => 0,
        ]);
    }

    // Field dari form + gelombang yang diambil dari jadwal terpilih
    $pendaftar->forceFill($validated + [
        'gelombang' => $jadwalDipilih->gelombang,
    ])->save();

    return redirect()->route('konfirmasi')
        ->with('success', 'Pilihan pendaftaran berhasil disimpan!');
}

    public function askconfirmation()
    {
        $prodi   = Prodi::orderBy('nama_prodi')->get();
        $seleksi = Seleksi::where('status', 1)->get();

        return view('konfirmasi', $this->flagPendaftar() + compact('prodi', 'seleksi'));
    }

    public function confirmation(Request $request)
{
    $email = Auth::user()->email;

    $biodata   = biodata::where('email', $email)->first();
    $pendaftar = data_pendaftar::where('email', $email)->where('status', 1)->first();  
    if (!$biodata || !$pendaftar) {
        return redirect()->route('dashboard')
            ->with('error', 'Data biodata / pendaftaran belum lengkap.');
    }

    $biodata->update(['confirmed' => 1]);
    $pendaftar->update(['confirmed' => 1]);

    return redirect()->route('dashboard')
        ->with('success', 'Konfirmasi berhasil!');
}

    public function pembayaran()
    {
        return view('pembayaran', $this->flagPendaftar());
    }

    public function store_pembayaran(Request $request)
{
    $validated = $request->validate([
        'bukti' => 'required|image|mimes:jpg,jpeg,png|max:2048',
    ]);

    $pendaftar = data_pendaftar::where('email', Auth::user()->email)->first();

    if (!$pendaftar) {
        return redirect()->back()->with('error', 'Daftar seleksi dulu!');
    }

    $path = $request->file('bukti')->store('pembayaran', 'public');

    pembayaran::updateOrCreate(
        ['email' => Auth::user()->email],
        [
            'email'     => Auth::user()->email,
            'id_daftar' => $pendaftar->id,
            'path'      => $path,
            'confirmed' => 0
        ]
    );
    $pembayaran = pembayaran::where('email',Auth::user()->email)->where('id_daftar',$pendaftar->id)->first();

    $pendaftar->update(['pembayaran' => $pembayaran->id]);


    return redirect()->route('dashboard')
        ->with('success', 'Bukti pembayaran berhasil diupload!');
}

    public function kelulusan()
    {
        $f = $this->flagPendaftar();

        // Hanya bisa dibuka setelah semua tahap dikonfirmasi
        if (! $f['semuaSelesai']) {
            return redirect()->route('dashboard')
                ->with('error', 'Hasil seleksi baru dapat dilihat setelah semua tahap pendaftaran dikonfirmasi.');
        }

        $pendaftar = $f['pendaftar'];

        // belum_dinilai | diterima
        $status     = 'belum_dinilai';
        $prodiLulus = null;

        // kelulusan: 0 = belum dinilai, selain itu = kode_prodi tempat diterima
        if ($pendaftar->kelulusan && (string) $pendaftar->kelulusan !== '0') {
            $prodiLulus = prodi::where('kode_prodi', $pendaftar->kelulusan)->first();
            if ($prodiLulus) {
                $status = 'diterima';
            }
        }

        // Pilihan 1-3 untuk tabel
        $pilihan = collect();
        foreach ([1, 2, 3] as $i) {
            $kode = $pendaftar->{'Pilihan' . $i};
            if (! $kode) continue;
            $pilihan->push([
                'urut'  => $i,
                'kode'  => $kode,
                'prodi' => prodi::where('kode_prodi', $kode)->first(),
            ]);
        }

        return view('kelulusan', $f + compact('status', 'prodiLulus', 'pilihan'));
    }

    /* ===================== Daftar ulang ===================== */

    /** Aturan format tiap kolom per langkah (wajib atau tidaknya diatur di wajibDaftarUlang). */
    private function aturanDaftarUlang($langkah): array
    {
        $teks   = 'string|max:255';
        $berkas = 'file|mimes:jpg,jpeg,png,pdf|max:1024';

        return [
            1 => [
                'ambil_kursi'      => 'in:ya,tidak',
                'kelas'            => $teks,
                'ukuran_jas'       => $teks,
                'setuju_peraturan' => 'boolean',
                'setuju_biaya'     => 'boolean',
            ],
            2 => [
                'tempat_lahir'    => $teks,
                'nisn'            => $teks,
                'nama_ibu'        => $teks,
                'kewarganegaraan' => $teks,
                'npwp'            => $teks,
                'kabupaten'       => $teks,
                'provinsi'        => $teks,
                'kode_pos'        => $teks,
                'alamat_sama'     => 'boolean',
                'alamat_domisili' => 'string',
                'jenis_tinggal'   => $teks,
                'transportasi'    => $teks,
                'penerima_kip'    => 'in:ya,tidak',
                'nomor_kip'       => $teks,
            ],
            3 => [
                'ayah_meninggal'     => 'boolean',
                'nama_ayah'          => $teks,
                'nik_ayah'           => 'digits:16',
                'tanggal_lahir_ayah' => 'date',
                'pendidikan_ayah'    => $teks,
                'pekerjaan_ayah'     => $teks,
                'penghasilan_ayah'   => $teks,
                'hp_ayah'            => $teks,
                'nik_ibu'            => 'digits:16',
                'tanggal_lahir_ibu'  => 'date',
                'pendidikan_ibu'     => $teks,
                'pekerjaan_ibu'      => $teks,
                'penghasilan_ibu'    => $teks,
                'hp_ibu'             => $teks,
                'ada_wali'           => 'in:ya,tidak',
                'nama_wali'          => $teks,
                'hubungan_wali'      => $teks,
                'hp_wali'            => $teks,
            ],
            4 => [
                'asal_sekolah'    => $teks,
                'jurusan'         => $teks,
                'tahun_lulus'     => 'integer|digits:4',
                'nomor_ijazah'    => $teks,
                'file_ijazah'     => $berkas,
                'file_foto'       => 'image|mimes:jpg,jpeg,png|max:1024',
                'file_ktp'        => $berkas,
                'file_kk'         => $berkas,
                'file_pernyataan' => $berkas,
                'file_sehat'      => $berkas,
            ],
            5 => [
                'tanggal_transfer' => 'date',
                'bank_pengirim'    => $teks,
                'nama_rekening'    => $teks,
                'nominal'          => 'integer|min:1|max:2000000000',
                'file_bukti'       => $berkas,
            ],
        ][$langkah];
    }

    /**
     * Kolom yang wajib terisi per langkah. $d = isian (array), karena sebagian
     * kolom baru wajib tergantung jawaban lain. Dipakai untuk validasi
     * sekaligus untuk mengecek apakah sebuah langkah sudah lengkap.
     */
    private function wajibDaftarUlang($langkah, array $d): array
    {
        switch ($langkah) {
            case 1:
                // Mengundurkan diri: kelas, jas, dan pernyataan tidak perlu diisi
                return ($d['ambil_kursi'] ?? null) === 'tidak'
                    ? ['ambil_kursi']
                    : ['ambil_kursi', 'kelas', 'ukuran_jas', 'setuju_peraturan', 'setuju_biaya'];
            case 2:
                $wajib = ['tempat_lahir', 'nisn', 'nama_ibu', 'kewarganegaraan', 'kabupaten',
                          'provinsi', 'kode_pos', 'jenis_tinggal', 'transportasi', 'penerima_kip'];
                if (empty($d['alamat_sama'])) {
                    $wajib[] = 'alamat_domisili';
                }
                if (($d['penerima_kip'] ?? null) === 'ya') {
                    $wajib[] = 'nomor_kip';
                }
                return $wajib;
            case 3:
                $wajib = ['nama_ayah', 'pendidikan_ayah', 'pendidikan_ibu',
                          'pekerjaan_ibu', 'penghasilan_ibu', 'ada_wali'];
                if (empty($d['ayah_meninggal'])) {
                    array_push($wajib, 'pekerjaan_ayah', 'penghasilan_ayah');
                }
                if (($d['ada_wali'] ?? null) === 'ya') {
                    array_push($wajib, 'nama_wali', 'hubungan_wali', 'hp_wali');
                }
                return $wajib;
            case 4:
                return ['asal_sekolah', 'jurusan', 'tahun_lulus', 'file_ijazah', 'file_foto',
                        'file_ktp', 'file_kk', 'file_pernyataan'];
            case 5:
                return ['tanggal_transfer', 'bank_pengirim', 'nama_rekening', 'nominal', 'file_bukti'];
        }

        return [];
    }

    /** Kelengkapan langkah 1-5: [1 => true, 2 => false, ...] */
    private function langkahSelesai($daftarUlang): array
    {
        $d = $daftarUlang->getAttributes();

        $selesai = [];
        foreach ([1, 2, 3, 4, 5] as $i) {
            $selesai[$i] = collect($this->wajibDaftarUlang($i, $d))
                ->every(fn ($kolom) => ! empty($d[$kolom]));
        }

        // Yang mengundurkan diri tidak lanjut ke langkah 2
        $selesai[1] = $selesai[1] && $d['ambil_kursi'] === 'ya';

        return $selesai;
    }

    /** Langkah terjauh yang boleh dibuka: langkah pertama yang belum lengkap, atau 6. */
    private function langkahTerbuka(array $selesai): int
    {
        return array_search(false, $selesai, true) ?: 6;
    }

    public function daftar_ulang($langkah = null)
    {
        $f = $this->flagPendaftar();

        if (! $f['bisaDaftarUlang']) {
            return redirect()->route('dashboard')
                ->with('error', 'Daftar ulang hanya untuk peserta yang dinyatakan diterima.');
        }

        $daftarUlang = $f['daftarUlang'] ?? new daftar_ulang();
        $selesai     = $this->langkahSelesai($daftarUlang);
        $terbuka     = $this->langkahTerbuka($selesai);

        if ($daftarUlang->terkirim == 1) {
            $langkah = 6; // sudah dikirim: hanya ringkasan yang bisa dilihat
        } elseif (! $langkah) {
            $langkah = $terbuka;
        } elseif ($langkah > $terbuka) {
            return redirect()->route('daftar.ulang', $terbuka)
                ->with('error', 'Lengkapi langkah ini terlebih dahulu.');
        }

        $langkah    = (int) $langkah;
        $prodiLulus = prodi::where('kode_prodi', $f['pendaftar']->kelulusan)->first();

        return view('daftar_ulang.index', array_merge(
            $f,
            compact('daftarUlang', 'langkah', 'selesai', 'terbuka', 'prodiLulus')
        ));
    }

    public function store_daftar_ulang(Request $request, $langkah)
    {
        $f = $this->flagPendaftar();

        if (! $f['bisaDaftarUlang']) {
            return redirect()->route('dashboard')
                ->with('error', 'Daftar ulang hanya untuk peserta yang dinyatakan diterima.');
        }

        $langkah     = (int) $langkah;
        $daftarUlang = $f['daftarUlang'] ?? new daftar_ulang([
            'email'     => Auth::user()->email,
            'id_daftar' => $f['pendaftar']->id,
            'terkirim'  => 0,
            'confirmed' => 0,
        ]);

        if ($daftarUlang->terkirim == 1) {
            return redirect()->route('daftar.ulang')
                ->with('error', 'Daftar ulang sudah dikirim dan tidak dapat diubah.');
        }

        $terbuka = $this->langkahTerbuka($this->langkahSelesai($daftarUlang));
        if ($langkah > $terbuka) {
            return redirect()->route('daftar.ulang', $terbuka)
                ->with('error', 'Lengkapi langkah ini terlebih dahulu.');
        }

        // Langkah 6: kirim. confirmed tetap 0 sampai dicek admin.
        if ($langkah === 6) {
            $request->validate(
                ['pernyataan' => 'accepted'],
                ['pernyataan.accepted' => 'Centang pernyataan kebenaran data terlebih dahulu.']
            );

            $daftarUlang->update(['terkirim' => 1, 'confirmed' => 0]);

            return redirect()->route('daftar.ulang')
                ->with('success', 'Daftar ulang berhasil dikirim. Data Anda akan diperiksa panitia.');
        }

        $aturan = $this->aturanDaftarUlang($langkah);

        // Checkbox yang tidak dicentang tidak ikut terkirim, jadi diisi 0
        foreach ($aturan as $kolom => $rule) {
            if ($rule === 'boolean') {
                $request->merge([$kolom => $request->boolean($kolom) ? 1 : 0]);
            }
        }

        // Kolom yang sudah ada di biodata selalu ikut biodata, bukan isian form
        if ($langkah === 2) {
            foreach (array_keys($aturan) as $kolom) {
                if ($f['biodata']->$kolom) {
                    $request->merge([$kolom => $f['biodata']->$kolom]);
                }
            }
        }

        // Draf: boleh belum lengkap, tapi yang sudah diisi tetap dicek formatnya
        $draf  = $request->input('aksi') === 'draf';
        $wajib = $draf ? [] : $this->wajibDaftarUlang($langkah, $request->all());

        $rules = [];
        foreach ($aturan as $kolom => $rule) {
            // Berkas yang sudah pernah diunggah tidak wajib diunggah ulang
            $perlu = in_array($kolom, $wajib)
                && ! (str_starts_with($kolom, 'file_') && $daftarUlang->$kolom);

            if ($perlu && $rule === 'boolean') {
                $rules[$kolom] = 'accepted';
            } else {
                $rules[$kolom] = ($perlu ? 'required|' : 'nullable|') . $rule;
            }
        }

        $validated = $request->validate($rules, [
            'required' => 'Kolom ini wajib diisi.',
            'accepted' => 'Pernyataan ini harus disetujui.',
            'digits'   => 'Harus berupa :digits digit angka.',
            'date'     => 'Tanggal tidak valid.',
            'integer'  => 'Harus berupa angka.',
            'in'       => 'Pilihan tidak valid.',
            'image'    => 'Berkas harus berupa gambar.',
            'mimes'    => 'Format berkas harus :values.',
            'uploaded' => 'Berkas gagal diunggah, periksa ukurannya.',
            'nominal.min'  => 'Nominal tidak valid.',
            'nominal.max'  => 'Nominal tidak valid.',
            'file_*.max'   => 'Ukuran berkas maksimal 1 MB.',
            'max'          => 'Isian terlalu panjang.',
        ]);

        foreach (array_keys($aturan) as $kolom) {
            if (! str_starts_with($kolom, 'file_')) {
                continue;
            }

            unset($validated[$kolom]); // tanpa berkas baru, path lama dipertahankan

            if ($request->hasFile($kolom)) {
                if ($daftarUlang->$kolom) {
                    Storage::disk('public')->delete($daftarUlang->$kolom);
                }
                $validated[$kolom] = $request->file($kolom)->store('daftar_ulang', 'public');
            }
        }

        $daftarUlang->fill($validated);

        // Mengundurkan diri: langsung dikirim ke admin, langkah lain tidak perlu
        $mundur = ! $draf && $langkah === 1 && $daftarUlang->ambil_kursi === 'tidak';
        if ($mundur) {
            $daftarUlang->terkirim = 1;
        }

        $daftarUlang->save();

        if ($mundur) {
            return redirect()->route('daftar.ulang')
                ->with('success', 'Pengunduran diri Anda sudah dikirim ke panitia.');
        }

        return redirect()->route('daftar.ulang', $draf ? $langkah : $langkah + 1)
            ->with('success', $draf ? 'Draf berhasil disimpan.' : 'Data berhasil disimpan.');
    }
}
