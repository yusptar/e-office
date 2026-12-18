<?php

namespace App\Http\Controllers\Admin\Surat;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\KepalaUnitRangkap;
use App\Models\SuratMasuk;
use App\Models\SuratUnggahan;
use App\Support\NotaDinasSurat;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Sprin dan surat lainnya yang sudah jadi, diunggah sebagai file.
 * Alur: staf mengunggah -> kepala unit memeriksa dan memberi paraf dengan password akunnya
 * -> masuk ke surat masuk (Kasi TUUD) -> Waka -> Karumkit -> distribusi.
 */
class SuratUnggahanController extends Controller
{
    private const NAMA = 'Sprin dan Surat Lainnya';
    private const RUTE = 'admin.surat.unggahan';
    private const MAKS_PERCOBAAN = 5;
    private const KUNCI_DETIK = 300;

    private $unitDipimpin = [];

    private static function jenis()
    {
        return ['kunci' => 'unggahan', 'nama' => self::NAMA, 'rute' => self::RUTE];
    }

    private function breadcrumbs($teks = null)
    {
        $daftar = [['text' => self::NAMA, 'route' => route(self::RUTE . '.index')]];
        if ($teks) {
            $daftar[] = ['text' => $teks, 'route' => '#'];
        }

        return $daftar;
    }

    public function index()
    {
        return Inertia::render('Admin/Surat/NotaDinas/Index', [
            'breadcrumbs' => $this->breadcrumbs(),
            'jenis' => self::jenis(),
            'kepalaUnit' => count($this->unitDipimpin()) > 0,
        ]);
    }

    public function table(Request $request)
    {
        $cari = trim((string) $request->input('search'));

        $data = $this->terlihat()
            ->with(['pembuat:id,nama_lengkap', 'suratMasuk.distribusi'])
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($w) use ($cari) {
                    $w->where('no_surat', 'LIKE', "%{$cari}%")->orWhere('perihal', 'LIKE', "%{$cari}%");
                });
            })
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 WHEN status = 'dikembalikan' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->paginate(10);

        $data->getCollection()->transform(function (SuratUnggahan $surat) {
            return [
                'slug' => $surat->slug,
                'no_surat' => $surat->no_surat,
                'jenis_surat' => $surat->namaJenis(),
                'perihal' => $surat->perihal,
                'tanggal' => NotaDinasSurat::tanggal($surat->created_at),
                'pembuat' => optional($surat->pembuat)->nama_lengkap,
                'status' => $surat->status,
                'posisi' => $this->posisi($surat)['keterangan'],
                'bisa_tte' => $this->bolehParaf($surat),
                'bisa_ubah' => $this->bolehUbah($surat),
            ];
        });

        return response()->json($data);
    }

    /** Kepala unit yang akan memaraf, untuk keterangan di form. */
    public function unit(Request $request)
    {
        $isi = $request->validate(['ruangan' => 'required|string|max:255']);
        $kepala = SuratTemplatController::kepalaUnit($isi['ruangan']);

        return response()->json(['ruangan' => $isi['ruangan'], 'kepala' => $kepala ? ['nama' => $kepala->nama_lengkap] : null]);
    }

    public function store(Request $request)
    {
        $isi = $this->validasi($request, true, Auth::user()->ruangan);
        $berkas = $this->simpanFile($request);

        try {
            $surat = SuratUnggahan::create($this->kolom($isi) + [
                'slug' => Str::lower(Str::random(24)),
                'file_surat' => $berkas,
                'dibuat_oleh' => Auth::id(),
                'status' => SuratUnggahan::MENUNGGU,
            ]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($berkas);
            throw $e;
        }

        return redirect()->route(self::RUTE . '.show', [$surat->slug])
            ->with('alertState', 'success')
            ->with('alertMessage', $this->bolehParaf($surat)
                ? 'Surat tersimpan. Silakan periksa, lalu beri paraf.'
                : (SuratTemplatController::kepalaUnit($surat->ruangan)
                    ? 'Surat tersimpan dan diajukan ke kepala unit untuk diparaf.'
                    : 'Surat tersimpan. Paraf bisa diberikan setelah admin mengatur kepala unitnya.'));
    }

    public function show($nota)
    {
        $surat = $this->cari($nota);
        abort_unless($this->terlihat()->whereKey($surat->id)->exists(), 403);
        $kepala = $surat->sudahDiparaf() ? null : SuratTemplatController::kepalaUnit($surat->ruangan);

        return Inertia::render('Admin/Surat/Unggahan/Show', [
            'breadcrumbs' => $this->breadcrumbs($surat->no_surat),
            'jenis' => self::jenis(),
            'surat' => [
                'slug' => $surat->slug,
                'jenis_surat' => $surat->namaJenis(),
                'no_surat' => $surat->no_surat,
                'perihal' => $surat->perihal,
                'ruangan' => $surat->ruangan,
                'file' => $surat->file_surat,
                'status' => $surat->status,
                'pembuat' => optional($surat->pembuat)->nama_lengkap,
                'diunggah_pada' => $this->waktu($surat->created_at),
                'kepala_unit' => $surat->sudahDiparaf() ? $surat->paraf_nama : optional($kepala)->nama_lengkap,
                'kepala_diatur' => $surat->sudahDiparaf() || $kepala !== null,
                'paraf_pada' => $surat->sudahDiparaf() ? $this->waktu($surat->paraf_pada) : null,
                'catatan_kembali' => $surat->catatan_kembali,
                'posisi' => $this->posisi($surat),
                'versi' => $this->versi($surat),
                'diteliti' => optional($surat->suratMasuk)->diteliti ?: [['pejabat' => 'Ka Unit'], ['pejabat' => 'Kasi TUUD'], ['pejabat' => 'Waka']],
                'bisa_paraf' => $this->bolehParaf($surat),
                'bisa_ubah' => $this->bolehUbah($surat),
            ],
        ]);
    }

    public function edit($nota)
    {
        $surat = $this->cari($nota);
        abort_unless($this->bolehUbah($surat), 403);

        return Inertia::render('Admin/Surat/Unggahan/Edit', [
            'breadcrumbs' => $this->breadcrumbs('Ubah'),
            'daftarUnit' => NotaDinasSurat::daftarUnit(Auth::user()->ruangan, $surat->ruangan),
            'surat' => $surat->only(['slug', 'jenis_surat', 'jenis_lainnya', 'ruangan', 'no_surat', 'perihal', 'catatan_kembali']) + [
                'file' => $surat->file_surat,
            ],
        ]);
    }

    /** File boleh tidak diganti. Setelah diubah, surat kembali menunggu paraf. */
    public function update(Request $request, $nota)
    {
        $surat = $this->cari($nota);
        abort_unless($this->bolehUbah($surat), 403);
        $isi = $this->validasi($request, false, Auth::user()->ruangan, $surat->ruangan);
        $baru = $request->hasFile('file_surat') ? $this->simpanFile($request) : null;
        $lama = $surat->file_surat;

        try {
            DB::transaction(function () use ($surat, $isi, $baru) {
                $terkunci = SuratUnggahan::whereKey($surat->id)->lockForUpdate()->firstOrFail();
                abort_if($terkunci->sudahDiparaf(), 409, 'Surat sudah diparaf dan tidak bisa diubah.');
                $terkunci->update($this->kolom($isi) + ($baru ? ['file_surat' => $baru] : []) + [
                    'status' => SuratUnggahan::MENUNGGU,
                    'catatan_kembali' => null,
                ]);
            });
        } catch (\Throwable $e) {
            if ($baru) {
                Storage::disk('public')->delete($baru);
            }
            throw $e;
        }
        if ($baru && $lama) {
            Storage::disk('public')->delete($lama);
        }

        return redirect()->route(self::RUTE . '.show', [$surat->slug])
            ->with('alertState', 'success')->with('alertMessage', 'Perubahan tersimpan dan diajukan lagi ke kepala unit untuk diparaf.');
    }

    public function destroy($nota)
    {
        $surat = $this->cari($nota);
        abort_unless($this->bolehUbah($surat), 403);
        $surat->delete();
        Storage::disk('public')->delete($surat->file_surat);

        return redirect()->route(self::RUTE . '.index')->with('alertState', 'success')->with('alertMessage', 'Surat dihapus.');
    }

    public function kembalikan(Request $request, $nota)
    {
        $surat = $this->cari($nota);
        abort_unless($this->bolehParaf($surat), 403);
        $isi = $request->validate(['catatan' => 'required|string|max:1000'], [], ['catatan' => 'catatan perbaikan']);
        $surat->update(['status' => SuratUnggahan::DIKEMBALIKAN, 'catatan_kembali' => $isi['catatan']]);

        return redirect()->route(self::RUTE . '.index')->with('alertState', 'success')->with('alertMessage', 'Surat dikembalikan untuk diperbaiki.');
    }

    /** Paraf kepala unit dengan password akunnya sendiri, lalu surat dikirim ke Kasi TUUD. */
    public function paraf(Request $request, $nota)
    {
        $surat = $this->cari($nota);
        abort_unless($this->bolehParaf($surat), 403);
        $request->validate(['password' => 'required|string|max:255', 'versi' => 'required|string']);

        $kepala = Auth::user();
        $kunci = 'paraf-unggahan:' . $kepala->id;
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            $menit = (int) ceil(RateLimiter::availableIn($kunci) / 60);
            throw ValidationException::withMessages(['password' => "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit."]);
        }
        if (! Hash::check($request->input('password'), $kepala->password)) {
            RateLimiter::hit($kunci, self::KUNCI_DETIK);
            throw ValidationException::withMessages(['password' => 'Password salah.']);
        }
        RateLimiter::clear($kunci);

        DB::transaction(function () use ($request, $surat, $kepala) {
            $terkunci = SuratUnggahan::whereKey($surat->id)->lockForUpdate()->firstOrFail();
            // Yang diparaf harus sama dengan yang dilihat kepala unit di layar
            if ($terkunci->status !== SuratUnggahan::MENUNGGU || ! hash_equals($this->versi($terkunci), (string) $request->input('versi'))) {
                throw ValidationException::withMessages(['password' => 'Surat baru saja berubah. Muat ulang halaman dan periksa lagi sebelum memberi paraf.']);
            }

            $pembuat = Karyawan::withTrashed()->find($terkunci->dibuat_oleh);
            $masuk = SuratMasuk::create([
                'user_id' => $terkunci->dibuat_oleh,
                'roles' => optional($pembuat)->jabatan_id,
                'tanggal_surat' => Carbon::now()->format('Y-m-d'),
                'no_surat' => $terkunci->no_surat,
                'perihal_surat' => $terkunci->perihal,
                'jenis_surat' => $terkunci->namaJenis(),
                'kategori_surat' => 'Masuk',
                'posisi_surat' => 'Kasi TUUD',
                'status' => '0',
                'ruangan_val' => $terkunci->ruangan,
                'file_surat' => $terkunci->file_surat,
            ]);

            $terkunci->update([
                'status' => SuratUnggahan::DIPARAF,
                'paraf_oleh' => $kepala->id,
                'paraf_nama' => $kepala->nama_lengkap,
                'paraf_jabatan' => optional(SuratTemplatController::kepalaUnit($terkunci->ruangan))->jabatan_ttd,
                'paraf_pada' => Carbon::now(),
                'surat_masuk_id' => $masuk->id,
            ]);
        });

        return redirect()->route(self::RUTE . '.show', [$surat->slug])
            ->with('alertState', 'success')->with('alertMessage', 'Paraf tersimpan. Surat sudah dikirim ke Kasi TUUD.');
    }

    private function cari($slug)
    {
        return SuratUnggahan::where('slug', $slug)->firstOrFail();
    }

    private function posisi(SuratUnggahan $surat)
    {
        if (! $surat->sudahDiparaf()) {
            return [
                'tahap' => 1,
                'keterangan' => $surat->status === SuratUnggahan::DIKEMBALIKAN ? 'Di pengunggah, perlu diperbaiki' : 'Menunggu paraf kepala unit',
            ];
        }

        return SuratTemplatController::posisiMasuk($surat->suratMasuk);
    }

    private function unitDipimpin()
    {
        $user = Auth::user();
        if (! isset($this->unitDipimpin[$user->id])) {
            $unit = $user->is_kepala_unit && $user->ruangan ? [$user->ruangan] : [];
            foreach (KepalaUnitRangkap::where('user_id', $user->id)->get() as $rangkap) {
                $kepala = SuratTemplatController::kepalaUnit($rangkap->ruangan);
                if ($kepala && (int) $kepala->id === (int) $user->id) {
                    $unit[] = $rangkap->ruangan;
                }
            }
            $this->unitDipimpin[$user->id] = $unit;
        }

        return $this->unitDipimpin[$user->id];
    }

    /** Pengunggah melihat suratnya sendiri, kepala unit melihat semua surat unitnya. */
    private function terlihat()
    {
        $unit = $this->unitDipimpin();

        return SuratUnggahan::query()->where(function ($q) use ($unit) {
            $q->where('dibuat_oleh', Auth::id());
            if ($unit) {
                $q->orWhereIn('ruangan', $unit);
            }
        });
    }

    private function bolehParaf(SuratUnggahan $surat)
    {
        return $surat->status === SuratUnggahan::MENUNGGU && in_array($surat->ruangan, $this->unitDipimpin(), true);
    }

    private function bolehUbah(SuratUnggahan $surat)
    {
        return ! $surat->sudahDiparaf() && (int) $surat->dibuat_oleh === (int) Auth::id();
    }

    /** Sidik isi dan file surat, supaya yang diparaf sama dengan yang tampil. */
    private function versi(SuratUnggahan $surat)
    {
        return hash('sha256', json_encode([$surat->jenis_surat, $surat->jenis_lainnya, $surat->no_surat, $surat->perihal, $surat->ruangan, $surat->file_surat]));
    }

    private function waktu($pada)
    {
        return $pada ? NotaDinasSurat::tanggal($pada) . ' pukul ' . $pada->format('H.i') : null;
    }

    private function simpanFile(Request $request)
    {
        $file = $request->file('file_surat');
        $nama = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'surat';
        $berkas = $file->storeAs('pengajuan_surat', Str::limit($nama, 80, '') . '_' . Carbon::now()->format('Ymd_His') . '_' . Str::lower(Str::random(6)) . '.' . strtolower($file->getClientOriginalExtension()), 'public');
        if (! $berkas) {
            throw ValidationException::withMessages(['file_surat' => 'File tidak bisa disimpan. Periksa izin folder storage.']);
        }

        return $berkas;
    }

    private function kolom(array $isi)
    {
        return [
            'jenis_surat' => $isi['jenis_surat'],
            'jenis_lainnya' => $isi['jenis_surat'] === 'Surat Lainnya' ? (trim((string) ($isi['jenis_lainnya'] ?? '')) ?: null) : null,
            'ruangan' => $isi['ruangan'],
            'no_surat' => trim($isi['no_surat']),
            'perihal' => trim($isi['perihal']),
        ];
    }

    private function validasi(Request $request, $fileWajib, ...$unit)
    {
        return $request->validate([
            'jenis_surat' => ['required', Rule::in(SuratUnggahan::JENIS)],
            'jenis_lainnya' => 'nullable|string|max:50',
            'ruangan' => ['required', 'string', Rule::in(NotaDinasSurat::daftarUnit(...$unit))],
            'no_surat' => 'required|string|max:255',
            'perihal' => 'required|string|max:255',
            'file_surat' => [$fileWajib ? 'required' : 'nullable', 'file', 'mimes:pdf,doc,docx', 'max:2048'],
        ], [], [
            'jenis_lainnya' => 'nama jenis surat',
            'ruangan' => 'asal surat',
            'no_surat' => 'nomor surat',
            'file_surat' => 'file surat',
        ]);
    }
}
