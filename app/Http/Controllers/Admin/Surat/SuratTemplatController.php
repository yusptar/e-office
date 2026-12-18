<?php

namespace App\Http\Controllers\Admin\Surat;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\KepalaUnitRangkap;
use App\Models\SuratKeluarInstansi;
use App\Models\SuratTemplat;
use App\Models\SuratMasuk;
use App\Support\BsreDitolak;
use App\Support\NotaDinasSurat;
use App\Support\SertifikatBsre;
use Barryvdh\DomPDF\Facade\Pdf;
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
use Throwable;

/**
 * Alur bersama semua surat yang ditulis dari template. Setiap jenis surat punya controller, model,
 * tabel, alamat, dan menu sendiri (lihat NotaDinasController dan SuratKeluarInstansiController).
 * Alur: staf mengisi -> kepala unit memeriksa dan membubuhkan TTE (atau menyetujui) -> PDF dibuat dan
 * masuk ke surat masuk (Kasi TUUD). Sebelum itu, surat belum masuk ke alur mana pun.
 */
abstract class SuratTemplatController extends Controller
{
    /** Kelas model, awalan nama route, nama surat, dan tindakan kepala unit. */
    protected const MODEL = '';
    protected const RUTE = '';
    protected const NAMA = '';
    protected const AKSI = 'TTE';

    private const MAKS_PERCOBAAN = 5;
    private const KUNCI_DETIK = 300;

    /** Unit yang dipimpin, per ID user. */
    private $unitDipimpin = [];

    /** Pilihan kop, isi, dan penanda tangan surat untuk pratinjau dan PDF. */
    abstract protected function dataSurat(SuratTemplat $nota);

    abstract protected static function nomorBerikutnya($ruangan);

    abstract protected function nomorSurat(array $isi, \DateTimeInterface $tanggal, $ruangan);

    /** Akun yang dikunci sebentar supaya dua staf tidak mendapat nomor yang sama. */
    abstract protected function kunciNomor($ruangan);

    /** Batasi pencarian nomor kembar, misalnya per unit. */
    protected function cakupanNomor($query, $ruangan)
    {
        return $query;
    }

    /** Aturan validasi dan kolom tambahan milik jenis surat tertentu. */
    protected function aturanKhusus()
    {
        return [];
    }

    protected function kolomKhusus(array $isi)
    {
        return [];
    }

    /** Tanpa BSrE, konfirmasinya memakai password akun. */
    protected function pakaiBsre()
    {
        return false;
    }

    /** Controller yang mengelola surat ini. */
    public static function untuk(SuratTemplat $surat)
    {
        return app($surat instanceof SuratKeluarInstansi ? SuratKeluarInstansiController::class : NotaDinasController::class);
    }

    protected static function query()
    {
        return (static::MODEL)::query();
    }

    private function cari($slug)
    {
        return static::query()->where('slug', $slug)->firstOrFail();
    }

    private static function rute($nama, array $isi = [])
    {
        return route(static::RUTE . '.' . $nama, $isi);
    }

    /** Dipakai halaman Vue untuk judul dan alamat. */
    private static function jenis()
    {
        return ['kunci' => (static::MODEL)::JENIS, 'nama' => static::NAMA, 'rute' => static::RUTE];
    }

    private function breadcrumbs($teks = null)
    {
        $daftar = [['text' => static::NAMA, 'route' => self::rute('index')]];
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

        $data->getCollection()->transform(function (SuratTemplat $nota) {
            return [
                'slug' => $nota->slug,
                'no_surat' => $nota->no_surat,
                'perihal' => $nota->perihal,
                'tanggal' => NotaDinasSurat::tanggal($nota->tanggal_surat),
                'pembuat' => optional($nota->pembuat)->nama_lengkap,
                'status' => $nota->status,
                'posisi' => $this->posisi($nota)['keterangan'],
                'bisa_tte' => $this->bolehTte($nota),
                'bisa_ubah' => $this->bolehUbah($nota),
            ];
        });

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $isi = $this->validasi($request, Auth::user()->ruangan);
        $ruangan = $isi['ruangan'];

        $nota = DB::transaction(function () use ($isi, $ruangan) {
            $this->kunciNomor($ruangan);
            $this->pastikanNomorKosong($isi, $ruangan);

            return (static::MODEL)::create($this->kolom($isi, $ruangan) + [
                'slug' => Str::lower(Str::random(24)),
                'ruangan' => $ruangan,
                'dibuat_oleh' => Auth::id(),
                'status' => SuratTemplat::MENUNGGU,
            ]);
        });

        return redirect(self::rute('show', [$nota->slug]))
            ->with('alertState', 'success')
            ->with('alertMessage', static::NAMA . ' tersimpan' . ($this->bolehTte($nota)
                ? '. Silakan periksa, lalu beri ' . static::AKSI . '.'
                : (self::kepalaUnit($ruangan)
                    ? ' dan menunggu ' . static::AKSI . ' kepala unit.'
                    : '. Surat bisa dilanjutkan setelah admin mengatur kepala unitnya.')));
    }

    public function show($nota)
    {
        $nota = $this->cari($nota);
        $this->pastikanTerlihat($nota);
        $kepala = $nota->sudahTte() ? null : self::kepalaUnit($nota->ruangan);

        return Inertia::render('Admin/Surat/NotaDinas/Show', [
            'breadcrumbs' => $this->breadcrumbs($nota->no_surat),
            'jenis' => self::jenis(),
            'surat' => $this->dataSurat($nota),
            'nota' => [
                'slug' => $nota->slug,
                'status' => $nota->status,
                'kepala_unit' => $kepala ? $kepala->nama_lengkap : $nota->ttd_nama,
                'posisi' => $this->posisi($nota),
                'catatan_kembali' => $nota->catatan_kembali,
                'pembuat' => optional($nota->pembuat)->nama_lengkap,
                'kepala_diatur' => $nota->sudahTte() || $kepala !== null,
                'versi' => $this->versi($nota),
                'sertifikat' => $this->pakaiBsre(),
                'bisa_tte' => $this->bolehTte($nota),
                'bisa_ubah' => $this->bolehUbah($nota),
                'file' => $nota->sudahTte() ? optional($nota->suratMasuk)->file_surat : null,
                'ttd_pada' => $nota->sudahTte() ? NotaDinasSurat::tanggal($nota->ditandatangani_pada) . ' pukul ' . $nota->ditandatangani_pada->format('H.i') : null,
                'url_verifikasi' => $this->urlVerifikasi($nota),
                'diteliti' => $nota instanceof SuratKeluarInstansi ? (optional($nota->suratMasuk)->diteliti ?: [['pejabat' => 'Ka Unit'], ['pejabat' => 'Kasi TUUD'], ['pejabat' => 'Waka']]) : null,
            ],
        ]);
    }

    public function edit($nota)
    {
        $nota = $this->cari($nota);
        abort_unless($this->bolehUbah($nota), 403);

        return Inertia::render('Admin/Surat/NotaDinas/Edit', [
            'breadcrumbs' => $this->breadcrumbs('Ubah'),
            'jenis' => self::jenis(),
            'unit' => self::dataUnit($nota->ruangan),
            'daftarUnit' => NotaDinasSurat::daftarUnit(Auth::user()->ruangan, $nota->ruangan),
            'nota' => $nota->only(array_keys($this->aturanKhusus())) + [
                'slug' => $nota->slug,
                'nomor_urut' => $nota->nomor_urut,
                'tanggal_surat' => $nota->tanggal_surat->format('Y-m-d'),
                'kepada' => $nota->kepada,
                'perihal' => $nota->perihal,
                'poin' => $nota->poin,
                'tembusan' => $nota->tembusan ?: [],
                'catatan_kembali' => $nota->catatan_kembali,
            ],
        ]);
    }

    public function update(Request $request, $nota)
    {
        $nota = $this->cari($nota);
        abort_unless($this->bolehUbah($nota), 403);
        $isi = $this->validasi($request, Auth::user()->ruangan, $nota->ruangan);

        DB::transaction(function () use ($isi, $nota) {
            $terkunci = static::query()->whereKey($nota->id)->lockForUpdate()->firstOrFail();
            abort_if($terkunci->sudahTte(), 409, 'Surat sudah ditandatangani dan tidak bisa diubah.');
            $this->kunciNomor($isi['ruangan']);
            $this->pastikanNomorKosong($isi, $isi['ruangan'], $nota->id);
            $terkunci->update($this->kolom($isi, $isi['ruangan']) + [
                'ruangan' => $isi['ruangan'],
                'status' => SuratTemplat::MENUNGGU,
                'catatan_kembali' => null,
            ]);
        });

        return redirect(self::rute('show', [$nota->slug]))
            ->with('alertState', 'success')->with('alertMessage', 'Perubahan tersimpan dan menunggu ' . static::AKSI . ' kepala unit.');
    }

    public function destroy($nota)
    {
        $nota = $this->cari($nota);
        abort_unless($this->bolehUbah($nota), 403);
        $nota->delete();

        return redirect(self::rute('index'))
            ->with('alertState', 'success')->with('alertMessage', 'Surat dihapus.');
    }

    public function kembalikan(Request $request, $nota)
    {
        $nota = $this->cari($nota);
        abort_unless($this->bolehTte($nota), 403);
        $isi = $request->validate(['catatan' => 'required|string|max:1000'], [], ['catatan' => 'catatan perbaikan']);

        $nota->update(['status' => SuratTemplat::DIKEMBALIKAN, 'catatan_kembali' => $isi['catatan']]);

        return redirect(self::rute('index'))
            ->with('alertState', 'success')->with('alertMessage', 'Surat dikembalikan untuk diperbaiki.');
    }

    /**
     * TTE: hanya kepala unit surat ini. Dengan BSrE yang dimasukkan adalah passphrase
     * sertifikatnya, tanpa BSrE password akunnya sendiri.
     */
    public function tandaTangan(Request $request, $nota)
    {
        $nota = $this->cari($nota);
        abort_unless($this->bolehTte($nota), 403);
        $request->validate(['password' => 'required|string|max:255', 'versi' => 'required|string']);

        $kepala = Auth::user();
        $bsre = $this->pakaiBsre();
        $kunci = 'tte-nota-dinas:' . $kepala->id;
        $bsre ? $this->batasiPercobaan($kunci) : $this->periksaPassword($request, $kepala, $kunci);

        $berkas = null;
        try {
            DB::transaction(function () use ($request, $nota, $kepala, $bsre, &$berkas) {
                $surat = static::query()->whereKey($nota->id)->lockForUpdate()->firstOrFail();

                // Yang ditandatangani harus sama dengan yang dilihat kepala unit di layar
                if ($surat->status !== SuratTemplat::MENUNGGU || ! hash_equals($this->versi($surat), (string) $request->input('versi'))) {
                    throw ValidationException::withMessages([
                        'password' => 'Isi surat baru saja berubah. Muat ulang halaman dan periksa lagi sebelum TTE.',
                    ]);
                }

                $pejabat = self::kepalaUnit($surat->ruangan);
                $surat->fill([
                    'status' => SuratTemplat::DITANDATANGANI,
                    'penandatangan_id' => $kepala->id,
                    'ttd_nama' => $pejabat->nama_lengkap,
                    'ttd_pangkat_nrp' => $pejabat->pangkat_nrp,
                    'ttd_jabatan' => $pejabat->jabatan_ttd,
                    'ttd_nama_unit' => $pejabat->nama_unit_kop,
                    'ditandatangani_pada' => Carbon::now(),
                    'kode_verifikasi' => Str::random(24),
                ]);

                if ($bsre) {
                    $surat->jenis_tte = SuratTemplat::BSRE;
                }

                $berkas = $this->namaBerkas($surat);
                $pdf = $this->pdf($surat);
                if ($bsre) {
                    $pdf = SertifikatBsre::tandaTangani($pdf, $kepala->email, $request->input('password'));
                }

                if (! Storage::disk('public')->put($berkas, $pdf)) {
                    throw new \RuntimeException('File PDF tidak bisa disimpan. Periksa izin folder storage.');
                }

                $pembuat = Karyawan::withTrashed()->find($surat->dibuat_oleh);
                $masuk = SuratMasuk::create([
                    'user_id' => $surat->dibuat_oleh,
                    'roles' => optional($pembuat)->jabatan_id,
                    'tanggal_surat' => $surat->tanggal_surat->format('Y-m-d'),
                    'no_surat' => $surat->no_surat,
                    'tujuan_surat' => $surat->kepada,
                    'perihal_surat' => str_replace('*', '', $surat->perihal),
                    'jenis_surat' => static::NAMA,
                    'kategori_surat' => 'Masuk',
                    'posisi_surat' => 'Kasi TUUD',
                    'status' => '0',
                    'ruangan_val' => $surat->ruangan,
                    'file_surat' => $berkas,
                ]);

                $surat->surat_masuk_id = $masuk->id;
                $surat->save();
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (BsreDitolak $e) {
            if ($e->hitungPercobaan) {
                RateLimiter::hit($kunci, self::KUNCI_DETIK);
            }
            throw ValidationException::withMessages(['password' => $e->getMessage()]);
        } catch (Throwable $e) {
            if ($berkas) {
                Storage::disk('public')->delete($berkas);
            }
            report($e);
            throw ValidationException::withMessages([
                'password' => ucfirst(static::AKSI) . ' belum berhasil karena gangguan di server. Surat belum dikirim, silakan coba lagi.',
            ]);
        }

        RateLimiter::clear($kunci);

        return redirect(self::rute('show', [$nota->slug]))
            ->with('alertState', 'success')->with('alertMessage', ucfirst(static::AKSI) . ' berhasil. Surat sudah dikirim ke Kasi TUUD.');
    }

    public function namaBerkas(SuratTemplat $nota)
    {
        return 'pengajuan_surat/' . Str::slug(static::NAMA) . '-' . Str::slug($nota->no_surat) . '-' . Str::lower(Str::random(12)) . '.pdf';
    }

    /** Alamat di balik QR, null selama surat belum ditandatangani. */
    private function urlVerifikasi(SuratTemplat $nota)
    {
        return $nota->sah() ? route((static::MODEL)::RUTE_VERIFIKASI, [$nota->kode_verifikasi]) : null;
    }

    /** PDF dari data yang tersimpan. Dipakai saat TTE, saat Karumkit menandatangani Surat B, dan saat cetak. */
    public function pdf(SuratTemplat $nota)
    {
        $url = $this->urlVerifikasi($nota);

        return Pdf::loadView('pdf.' . Str::slug(static::NAMA), [
            'surat' => $this->dataSurat($nota),
            'qr' => $url ? NotaDinasSurat::qr($url, (static::MODEL)::QR_KECIL) : null,
            'logo' => NotaDinasSurat::logoQr(),
        ])->setPaper('a4')->output();
    }

    /** Halaman publik yang dibuka dari QR pada surat. */
    public function verifikasi($kode)
    {
        $nota = static::query()->where('kode_verifikasi', $kode)->where('status', SuratTemplat::DITANDATANGANI)->first();
        $ttd = $nota ? $this->penandaTangan($nota) : null;

        return Inertia::render('Admin/Surat/NotaDinas/Verifikasi', [
            'surat' => $ttd ? [
                'no_surat' => $nota->no_surat,
                'tanggal' => NotaDinasSurat::tanggal($nota->tanggal_surat),
                'perihal' => str_replace('*', '', $nota->perihal),
                'nama_unit' => $nota->ttd_nama_unit,
                'ttd_nama' => $ttd['nama'],
                'ttd_jabatan' => $ttd['jabatan'],
                'ttd_pada' => NotaDinasSurat::tanggal($ttd['pada']) . ' pukul ' . $ttd['pada']->format('H.i'),
                'keterangan' => $this->keteranganTte($nota),
                'dibatalkan' => $nota->suratMasuk === null,
            ] : null,
        ]);
    }

    /** Penanda tangan untuk halaman verifikasi. Null berarti surat belum sah. */
    protected function penandaTangan(SuratTemplat $nota)
    {
        return ['nama' => $nota->ttd_nama, 'jabatan' => $nota->ttd_jabatan, 'pada' => $nota->ditandatangani_pada];
    }

    /**
     * Posisi surat sekarang. Tahap: 1 TTE kepala unit, 2 Kasi TUUD, 3 Waka, 4 Karumkit, 5 distribusi TUUD, 6 selesai.
     * Setelah TTE, posisinya mengikuti surat masuk (status 0 baru, 1 di Waka atau Karumkit, 2 didisposisi).
     */
    private function posisi(SuratTemplat $nota)
    {
        if (! $nota->sudahTte()) {
            return [
                'tahap' => 1,
                'keterangan' => $nota->status === SuratTemplat::DIKEMBALIKAN ? 'Di pembuat surat, belum dikirim' : 'Belum dikirim ke Kasi TUUD',
            ];
        }

        return self::posisiMasuk($nota->suratMasuk, $nota instanceof SuratKeluarInstansi ? 'TTE' : 'disposisi');
    }

    /** Posisi surat setelah masuk ke Kasi TUUD. Dipakai juga oleh surat unggahan. */
    public static function posisiMasuk($masuk, $tungguKarumkit = 'disposisi')
    {
        if (! $masuk) {
            return ['tahap' => 0, 'keterangan' => 'Dibatalkan setelah dikirim ke Kasi TUUD'];
        }
        // Surat lama ada yang langsung ke Karumkit atau selesai di Waka
        $diWaka = $masuk->posisi_surat === 'Waka';
        $lewatWaka = $diWaka || $masuk->waka || (string) $masuk->status === '0';
        switch ((string) $masuk->status) {
            case '2':
                if ($masuk->siapDistribusi()) {
                    $unit = $masuk->distribusi->pluck('ruangan')->implode(', ');

                    return [
                        'tahap' => $unit ? 6 : 5,
                        'keterangan' => $unit ? 'Sudah didistribusikan ke unit' : 'Sudah didisposisi Karumkit, menunggu distribusi TUUD',
                        'lewat_waka' => true,
                        'distribusi' => $unit,
                    ];
                }

                return ['tahap' => 6, 'keterangan' => 'Sudah didisposisi ' . ($diWaka ? 'Wakarumkit' : 'Karumkit'), 'lewat_waka' => $lewatWaka, 'selesai_di_waka' => $diWaka, 'tanpa_distribusi' => true];
            case '1':
                return $diWaka
                    ? ['tahap' => 3, 'keterangan' => 'Di Wakarumkit, menunggu saran', 'lewat_waka' => true]
                    : ['tahap' => 4, 'keterangan' => 'Di Karumkit, menunggu ' . $tungguKarumkit, 'lewat_waka' => $lewatWaka];
            case '99':
                return ['tahap' => 0, 'keterangan' => 'Dibatalkan setelah dikirim ke Kasi TUUD'];
            default:
                return ['tahap' => 2, 'keterangan' => 'Terkirim ke Kasi TUUD, menunggu diperiksa'];
        }
    }

    /** Data unit untuk form. 'kepala' null berarti kepala unit belum diatur di List Users. */
    public static function dataUnit($ruangan)
    {
        $kepala = self::kepalaUnit($ruangan);

        return static::dataPenandaTangan() + [
            'ruangan' => $ruangan,
            'tanggal' => Carbon::now()->format('Y-m-d'),
            'nomor_berikutnya' => static::nomorBerikutnya($ruangan),
            'kepala' => $kepala ? [
                'nama' => $kepala->nama_lengkap,
                'pangkat_nrp' => $kepala->pangkat_nrp,
                'jabatan' => $kepala->jabatan_ttd,
                'nama_unit' => $kepala->nama_unit_kop,
            ] : null,
        ];
    }

    protected static function dataPenandaTangan()
    {
        return [];
    }

    /** Data unit yang dipilih di form: kepala unit dan usulan nomor. */
    public function unit(Request $request)
    {
        $isi = $request->validate(['ruangan' => 'required|string|max:255']);

        return response()->json(static::dataUnit($isi['ruangan']));
    }

    public static function kepalaUnit($ruangan)
    {
        if (! $ruangan) {
            return null;
        }

        $kepala = Karyawan::where('is_kepala_unit', true)->where('status', true)->where('ruangan', $ruangan)->first();
        if ($kepala) {
            return $kepala;
        }

        // Unit yang dirangkap: kop dan jabatannya mengikuti unit ini. Objek ini hanya untuk dibaca.
        $rangkap = KepalaUnitRangkap::where('ruangan', $ruangan)->first();
        $kepala = $rangkap ? Karyawan::where('id', $rangkap->user_id)->where('status', true)->first() : null;
        if ($kepala) {
            $kepala->nama_unit_kop = $rangkap->nama_unit_kop;
            $kepala->jabatan_ttd = $rangkap->jabatan_ttd;
        }

        return $kepala;
    }

    private function unitDipimpin()
    {
        $user = Auth::user();
        if (! isset($this->unitDipimpin[$user->id])) {
            $unit = $user->is_kepala_unit && $user->ruangan ? [$user->ruangan] : [];
            foreach (KepalaUnitRangkap::where('user_id', $user->id)->get() as $rangkap) {
                $kepala = self::kepalaUnit($rangkap->ruangan);
                if ($kepala && (int) $kepala->id === (int) $user->id) {
                    $unit[] = $rangkap->ruangan;
                }
            }
            $this->unitDipimpin[$user->id] = $unit;
        }

        return $this->unitDipimpin[$user->id];
    }

    private function pastikanNomorKosong(array $isi, $ruangan, $kecualiId = null)
    {
        $dipakai = $this->cakupanNomor(static::query(), $ruangan)
            ->whereYear('tanggal_surat', Carbon::parse($isi['tanggal_surat'])->year)
            ->where('nomor_urut', $isi['nomor_urut'])
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->lockForUpdate()
            ->exists();

        if ($dipakai) {
            throw ValidationException::withMessages(['nomor_urut' => 'Nomor ini sudah dipakai ' . static::NAMA . ' lain tahun ini.']);
        }
    }

    private function terlihat()
    {
        $unit = $this->unitDipimpin();

        return static::query()->where(function ($q) use ($unit) {
            $q->where('dibuat_oleh', Auth::id());
            if ($unit) {
                $q->orWhereIn('ruangan', $unit);
            }
        });
    }

    private function pastikanTerlihat(SuratTemplat $nota)
    {
        abort_unless($this->terlihat()->whereKey($nota->id)->exists(), 403);
    }

    private function bolehTte(SuratTemplat $nota)
    {
        return $nota->status === SuratTemplat::MENUNGGU
            && in_array($nota->ruangan, $this->unitDipimpin(), true);
    }

    private function bolehUbah(SuratTemplat $nota)
    {
        return ! $nota->sudahTte() && (int) $nota->dibuat_oleh === (int) Auth::id();
    }

    private function batasiPercobaan($kunci)
    {
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            $menit = (int) ceil(RateLimiter::availableIn($kunci) / 60);
            throw ValidationException::withMessages(['password' => "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit."]);
        }
    }

    private function periksaPassword(Request $request, $user, $kunci)
    {
        $this->batasiPercobaan($kunci);
        if (! Hash::check($request->input('password'), $user->password)) {
            RateLimiter::hit($kunci, self::KUNCI_DETIK);
            throw ValidationException::withMessages(['password' => 'Password salah.']);
        }
        RateLimiter::clear($kunci);
    }

    protected function keteranganTte(SuratTemplat $nota)
    {
        return NotaDinasSurat::KETERANGAN_INTERNAL;
    }

    /** Sidik isi surat beserta data penanda tangan yang tampil di layar. */
    private function versi(SuratTemplat $nota)
    {
        return hash('sha256', json_encode($this->dataSurat($nota)));
    }

    private function kolom(array $isi, $ruangan)
    {
        $tanggal = Carbon::parse($isi['tanggal_surat']);

        return $this->kolomKhusus($isi) + [
            'nomor_urut' => $isi['nomor_urut'],
            'no_surat' => $this->nomorSurat($isi, $tanggal, $ruangan),
            'tanggal_surat' => $tanggal->format('Y-m-d'),
            'kepada' => $isi['kepada'],
            'perihal' => $isi['perihal'],
            'poin' => array_map(fn ($p) => [
                'judul' => (string) ($p['judul'] ?? ''),
                'teks' => (string) ($p['teks'] ?? ''),
                'sub' => array_values($p['sub'] ?? []),
                'tabel' => $this->tabel($p['tabel'] ?? null),
            ], array_values($isi['poin'])),
            'tembusan' => array_values($isi['tembusan'] ?? []),
        ];
    }

    /** Setiap baris disamakan jumlah selnya dengan jumlah kolom. */
    private function tabel($tabel)
    {
        if (empty($tabel['kolom']) || empty($tabel['baris'])) {
            return null;
        }
        $kolom = array_map('strval', array_values($tabel['kolom']));

        return [
            'kolom' => $kolom,
            'baris' => array_map(
                fn ($baris) => array_map(fn ($k) => (string) ($baris[$k] ?? ''), array_keys($kolom)),
                array_values($tabel['baris'])
            ),
        ];
    }

    private function validasi(Request $request, ...$unitLama)
    {
        return $request->validate($this->aturanKhusus() + [
            'ruangan' => ['required', 'string', Rule::in(NotaDinasSurat::daftarUnit(...$unitLama))],
            'nomor_urut' => 'required|integer|min:1|max:99999',
            'tanggal_surat' => 'required|date_format:Y-m-d',
            'kepada' => 'required|string|max:255',
            'perihal' => 'required|string|max:255',
            'poin' => 'required|array|min:1|max:30',
            'poin.*.judul' => 'nullable|string|max:150',
            'poin.*.teks' => 'required_without_all:poin.*.sub,poin.*.tabel|nullable|string|max:5000',
            'poin.*.sub' => 'nullable|array|max:52',
            'poin.*.sub.*' => 'required|string|max:2000',
            'poin.*.tabel' => 'nullable|array',
            'poin.*.tabel.kolom' => 'required_with:poin.*.tabel|array|max:8',
            'poin.*.tabel.kolom.*' => 'required|string|max:60',
            'poin.*.tabel.baris' => 'required_with:poin.*.tabel|array|max:100',
            'poin.*.tabel.baris.*' => 'array|max:8',
            'poin.*.tabel.baris.*.*' => 'nullable|string|max:500',
            'tembusan' => 'nullable|array|max:20',
            'tembusan.*' => 'required|string|max:255',
        ], [
            'poin.*.teks.required_without_all' => 'Isi poin ini atau hapus poinnya.',
            'poin.*.tabel.kolom.*.required' => 'Isi semua judul kolom atau hapus kolom yang tidak dipakai.',
            'poin.*.tabel.baris.required_with' => 'Isi minimal satu baris tabel, atau pilih Tanpa tabel.',
            'poin.required' => 'Isi surat minimal satu poin.',
        ], [
            'ruangan' => 'unit',
            'nomor_urut' => 'nomor urut',
            'tanggal_surat' => 'tanggal surat',
            'poin.*.teks' => 'isi poin',
            'poin.*.sub.*' => 'sub poin',
            'poin.*.tabel.kolom.*' => 'judul kolom',
            'poin.*.tabel.baris.*.*' => 'isi tabel',
            'tembusan.*' => 'tembusan',
        ]);
    }
}
