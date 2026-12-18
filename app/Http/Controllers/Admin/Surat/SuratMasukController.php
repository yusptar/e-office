<?php

namespace App\Http\Controllers\Admin\Surat;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Inertia;
use App\Models\SuratMasuk;
use App\Support\NotaDinasSurat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Exception;

class SuratMasukController extends Controller
{
    private const PARAF_MAKS_PERCOBAAN = 5;
    private const PARAF_KUNCI_DETIK = 300;
    private const PARAF_BERLAKU_MENIT = 10;

    /** Posisi surat => ID role yang boleh memaraf. */
    private const PEJABAT_PARAF = ['Kepala' => 3, 'Waka' => 4];

    private $breadcrumbs;
    /**
     *
     * Initiate controller instance
     *
     */    
    function __construct()
    {
        $this->breadcrumbs = [
            [
                // 'text' => 'Surat Masuk',
                'text' => 'Disposisi',
                'route' => route('admin.surat.masuk.index')
            ]
        ];
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $pengajuan = SuratMasuk::all();  
        return Inertia::render('Admin/Surat/SuratMasuk/Index', [
            'breadcrumbs' => $this->breadcrumbs,
            'agendaBerikutnya' => $this->agendaBerikutnya(),
            'pengajuan' => $pengajuan,
        ]);
    }

    public function sertifikasi(SuratMasuk $pengajuan)
    {
        $this->breadcrumbs[] = [
            'text' => 'Sertifikat TTD Surat',
            'route' => route('sertifikasi', [$pengajuan->slug])
        ];

        return Inertia::render('Admin/Surat/SuratMasuk/Sertifikat', [
            'breadcrumbs' => $this->breadcrumbs,
            'pengajuan' => $pengajuan,
        ]);
    }

    public function create()
    {
        $this->breadcrumbs[] = [
            'text' => 'Buat Pengajuan Surat',
            'route' => route('admin.surat.masuk.create')
        ];

        return Inertia::render('Admin/Surat/SuratMasuk/Create', [
            'breadcrumbs' => $this->breadcrumbs
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->validationRules());
        
        $validated['user_id'] = Auth::user()->id;
        $validated['tanggal_surat'] = Carbon::now()->format('Y-m-d');
        $validated['roles'] = Auth::user()->jabatan_id;
        $validated['ruangan_val'] = Auth::user()->ruangan;
        $validated['posisi_surat'] = 'Kasi TUUD';

        if ($request->hasFile('file_surat')) {
            $file = $request->file('file_surat');
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension(); 
            $timestamp = Carbon::now()->format('Ymd_His'); 
            $newFileName = "{$originalName}_{$timestamp}.{$extension}"; 
            $filePath = $file->storeAs('pengajuan_surat', $newFileName, 'public'); 
    
            $validated['file_surat'] = $filePath;
        }
        
        DB::beginTransaction();
        try {
            SuratMasuk::create($validated);
            DB::commit();
            return redirect()->route('admin.surat.masuk.index')->with('alertState', 'success')->with('alertMessage', 'Pengajuan surat berhasil disimpan.');
        } catch (Exception $e) {
            DB::rollback();
            return redirect()->back()->withInput()->with('alertState', 'error')->with('alertMessage', $e->getMessage());
        }
    }

    public function edit(SuratMasuk $pengajuan)
    {
        $this->breadcrumbs[] = [
            'text' => 'Edit Surat Masuk',
            'route' => route('admin.surat.masuk.edit', [$pengajuan->slug])
        ];

        return Inertia::render('Admin/Surat/SuratMasuk/Edit', [
            'breadcrumbs' => $this->breadcrumbs,
            'pengajuan' => $pengajuan,
        ]);
    }

    public function update(Request $request, SuratMasuk $pengajuan)
    {
        if ($request->hasFile('file_surat') && $pengajuan->fileTerkunci()) {
            return redirect()->back()->with('alertState', 'error')->with('alertMessage', 'Surat ini sudah ditandatangani secara elektronik, jadi filenya tidak bisa diganti.');
        }

        $request->validate($this->validationRules($pengajuan));

        DB::beginTransaction();
        try {
            $pengajuan->fill($request->except([
                'file_surat',
                // Hanya boleh berubah lewat proses tanggapi/disposisi
                'paraf', 'status', 'catatan_ka', 'rencana_aksi', 'posisi_surat',
                ...$pengajuan->kolomTerkunci(),
            ]));
            if ($request->hasFile('file_surat')) {
                if ($pengajuan->file_surat) {
                    Storage::disk('public')->delete($pengajuan->file_surat);
                }
                $file = $request->file('file_surat');
                $filePath = $file->store('pengajuan_surat', 'public');
                $pengajuan->file_surat = $filePath; 
            }

            $pengajuan->save();
            DB::commit();
            return redirect()->route('admin.surat.masuk.index')->with('alertState', 'success')->with('alertMessage', 'Pengajuan surat berhasil diperbarui.');
        } catch (Exception $e) {
            DB::rollback();
            return redirect()->back()->withInput()->with('alertState', 'error')->with('alertMessage', $e->getMessage());
        }
    }

    /**
     * Nomor agenda berikutnya, misalnya Agenda/3091/XII/2026. Urut per tahun.
     * Surat yang sudah dihapus tetap dihitung supaya nomornya tidak terpakai dua kali.
     */
    private function agendaBerikutnya($kunci = false)
    {
        $sekarang = Carbon::now();
        [$tahunMulai, $mulai] = array_pad(explode(':', (string) config('services.agenda.mulai')), 2, 1);
        $urut = (int) $tahunMulai === $sekarang->year ? max(1, (int) $mulai) : 1;

        $dipakai = SuratMasuk::withTrashed()->whereYear('created_at', $sekarang->year)->whereNotNull('no_agenda')
            ->when($kunci, fn ($q) => $q->lockForUpdate())
            ->pluck('no_agenda');
        foreach ($dipakai as $agenda) {
            if (preg_match('~^\s*agenda\s*/\s*(\d{1,6})\s*/~i', $agenda, $cocok)) {
                $urut = max($urut, (int) $cocok[1] + 1);
            }
        }
        $romawi = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

        return sprintf('Agenda/%d/%s/%d', $urut, $romawi[$sekarang->month - 1], $sekarang->year);
    }

    public function tanggapi(Request $request, SuratMasuk $pengajuan)
    {
        $request->validate([
            'sifat_surat' => 'required|in:Biasa,Segera',
            'catatan_kasi_tuud' => 'required|string|max:1000',
        ], [], [
            'sifat_surat' => 'sifat surat',
            'catatan_kasi_tuud' => 'saran Kasi TUUD',
        ]);

        if (! in_array((string) $pengajuan->status, ['', '0'], true)) {
            return redirect()->route('admin.surat.masuk.index')->with('alertState', 'error')->with('alertMessage', 'Surat ini sudah diajukan ke pimpinan.');
        }

        DB::beginTransaction();
        try {
            // Nomor diberikan server. Surat yang sudah punya nomor tetap memakai nomornya.
            $agenda = $pengajuan->no_agenda ?: $this->agendaBerikutnya(true);
            $pengajuan->update([
                'status' => '1',
                // Selalu lewat Waka dulu, baru Karumkit
                'posisi_surat' => 'Waka',
                'catatan_kasi_tuud' => $request->catatan_kasi_tuud,
                'no_agenda' => $agenda,
                'sifat_surat' => $request->sifat_surat,
            ]);

            // Untuk cap "Telah diteliti oleh"
            $pengajuan->forceFill(['tuud_nama' => Auth::user()->nama_lengkap, 'tuud_pada' => Carbon::now()])->save();
            if ($suratB = $pengajuan->suratKeluarInstansi) {
                $suratB->update(['kasi_tuud_nama' => Auth::user()->nama_lengkap, 'kasi_tuud_pada' => Carbon::now()]);
            }

            DB::commit();
            return redirect()->route('admin.surat.masuk.index')->with('alertState', 'success')->with('alertMessage', "Surat berhasil diajukan ke Waka dengan nomor {$agenda}.");
        } catch (Exception $e) {
            DB::rollback();
            return redirect()->back()->withInput()->with('alertState', 'error')->with('alertMessage', 'Terjadi Kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Periksa password akun pejabat yang dituju surat ini. Kalau benar, ia boleh
     * membubuhkan paraf pada surat ini saja selama beberapa menit ke depan.
     */
    public function verifikasiParaf(Request $request, SuratMasuk $pengajuan)
    {
        $request->validate(['password' => 'required|string|max:255']);
        $user = Auth::user();
        if (! $this->bolehParaf($pengajuan)) {
            throw ValidationException::withMessages([
                'password' => 'Hanya ' . $this->namaPejabat($pengajuan) . ' yang bisa memaraf surat ini, lewat akunnya sendiri.',
            ]);
        }

        $kunci = 'paraf:' . $user->id;
        if (RateLimiter::tooManyAttempts($kunci, self::PARAF_MAKS_PERCOBAAN)) {
            $menit = (int) ceil(RateLimiter::availableIn($kunci) / 60);
            throw ValidationException::withMessages([
                'password' => "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit.",
            ]);
        }

        if (! Hash::check($request->input('password'), $user->password)) {
            RateLimiter::hit($kunci, self::PARAF_KUNCI_DETIK);
            Log::warning('Password paraf salah', ['user_id' => $user->id, 'surat_id' => $pengajuan->id, 'ip' => $request->ip()]);
            throw ValidationException::withMessages(['password' => 'Password salah. Gunakan password yang Anda pakai untuk login.']);
        }

        RateLimiter::clear($kunci);
        $request->session()->put(
            $this->kunciIzinParaf($pengajuan),
            Carbon::now()->addMinutes(self::PARAF_BERLAKU_MENIT)->timestamp
        );

        return response()->json(['nama' => $user->nama_lengkap, 'pangkat' => $user->pangkat_nrp]);
    }

    private function bolehParaf(SuratMasuk $pengajuan)
    {
        $role = self::PEJABAT_PARAF[$pengajuan->posisi_surat] ?? null;

        return $role !== null && (int) Auth::user()->jabatan_id === $role;
    }

    private function namaPejabat(SuratMasuk $pengajuan)
    {
        return $pengajuan->posisi_surat === 'Waka' ? 'Wakarumkit' : 'Karumkit';
    }

    /** Halaman publik yang dibuka dari QR paraf. */
    public function verifikasi($kode)
    {
        $surat = SuratMasuk::where('paraf_kode', $kode)->where('paraf', 1)->first();
        $pemaraf = $surat ? ['nama' => $surat->paraf_nama, 'jabatan' => $surat->paraf_jabatan, 'pada' => $surat->paraf_pada] : null;
        if (! $surat && ($surat = SuratMasuk::where('waka_kode', $kode)->first())) {
            $pemaraf = ['pada' => Carbon::parse($surat->waka['pada'])] + $surat->waka;
        }

        return Inertia::render('Admin/Surat/NotaDinas/Verifikasi', [
            'surat' => $surat ? [
                'aksi' => 'Diparaf secara elektronik oleh',
                'no_surat' => $surat->no_surat,
                'tanggal' => $surat->tanggal_surat ? NotaDinasSurat::tanggal(Carbon::parse($surat->tanggal_surat)) : '-',
                'perihal' => str_replace('*', '', (string) $surat->perihal_surat),
                'nama_unit' => $surat->ruangan_val ?: '-',
                'ttd_nama' => $pemaraf['nama'],
                'ttd_jabatan' => $pemaraf['jabatan'],
                'ttd_pada' => NotaDinasSurat::tanggal($pemaraf['pada']) . ' pukul ' . $pemaraf['pada']->format('H.i'),
                'keterangan' => 'Paraf disposisi dibubuhkan melalui E-Office',
                'dibatalkan' => false,
            ] : null,
        ]);
    }

    private function kunciIzinParaf(SuratMasuk $pengajuan)
    {
        return 'izin_paraf_' . $pengajuan->id;
    }

    public function persetujuan(Request $request, SuratMasuk $pengajuan)
    {
        // Waka boleh hanya memberi saran, tanpa memilih tujuan dan tindakan
        $wajib = $pengajuan->posisi_surat === 'Waka' ? 'nullable' : 'required';
        $request->validate([
            'asal_surat' => $wajib . '|string|max:255',
            'rencana_aksi' => $wajib . '|string|max:255',
            'catatan_ka' => 'nullable|string|max:1000',
            'posisi_surat' => 'required|in:Kepala,Waka',
        ], [
            'asal_surat.required' => 'Pilih minimal satu tujuan.',
            'asal_surat.max' => 'Tujuan yang dipilih terlalu banyak. Pilih kepala bagiannya saja.',
            'rencana_aksi.required' => 'Pilih minimal satu tindakan.',
            'rencana_aksi.max' => 'Tindakan yang dipilih terlalu banyak.',
        ], ['catatan_ka' => 'disposisi']);

        // Paraf hanya sah kalau passwordnya sudah diperiksa server (verifikasiParaf).
        $mintaParaf = (string) $request->paraf === '1';
        if (! $mintaParaf) {
            throw ValidationException::withMessages(['paraf' => 'Bubuhkan paraf dulu sebelum menyimpan.']);
        }
        $izinBerlakuSampai = (int) $request->session()->get($this->kunciIzinParaf($pengajuan), 0);

        if ($mintaParaf && (! $this->bolehParaf($pengajuan) || $izinBerlakuSampai < Carbon::now()->timestamp)) {
            throw ValidationException::withMessages([
                'paraf' => 'Paraf belum dikonfirmasi atau sudah kedaluwarsa. Klik Paraf dan masukkan password lagi.',
            ]);
        }

        $berkasBaru = $berkasLama = null;
        DB::beginTransaction();
        try {
            // Dibaca ulang dan dikunci supaya klik dua kali tidak melompati satu tahap
            $surat = SuratMasuk::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();
            if ((string) $surat->status !== '1' || $surat->posisi_surat !== $request->posisi_surat) {
                DB::rollback();

                return redirect()->route('admin.surat.masuk.index')->with('alertState', 'error')->with('alertMessage', 'Surat ini sudah berpindah tahap, jadi tidak bisa disimpan dari sini.');
            }

            if ($surat->posisi_surat === 'Kepala' && ! $surat->waka) {
                DB::rollback();

                return redirect()->route('admin.surat.masuk.index')->with('alertState', 'error')->with('alertMessage', 'Surat ini belum melalui Waka, jadi belum bisa didisposisi Karumkit.');
            }

            $user = Auth::user();
            $kode = $mintaParaf ? Str::random(24) : null;
            if ($surat->posisi_surat === 'Waka') {
                // Waka memberi saran, lalu surat naik ke Karumkit
                $surat->forceFill([
                    'posisi_surat' => 'Kepala',
                    'waka_kode' => $kode,
                    'waka' => [
                        // asal_surat akan ditimpa tujuan disposisi, jadi pengirimnya disimpan di sini
                        'terima_dari' => $surat->asal_surat ?: $surat->ruangan_val,
                        'saran' => $request->catatan_ka,
                        'tujuan' => $request->asal_surat,
                        'tindakan' => $request->rencana_aksi,
                        'oleh' => $user->id,
                        'nama' => $user->nama_lengkap,
                        'pangkat' => $user->pangkat_nrp,
                        'jabatan' => $user->jabatan_ttd ?: 'Wakarumkit',
                        'pada' => Carbon::now()->toIso8601String(),
                    ],
                ]);
                $pesan = 'Saran tersimpan. Surat diteruskan ke Karumkit.';
            } else {
                $surat->forceFill([
                    'status' => '2',
                    'catatan_ka' => $request->catatan_ka,
                    'asal_surat' => $request->asal_surat,
                    'rencana_aksi' => $request->rencana_aksi,
                ]);
                if ($mintaParaf) {
                    $surat->forceFill([
                        'paraf' => 1,
                        'paraf_oleh' => $user->id,
                        'paraf_nama' => $user->nama_lengkap,
                        'paraf_pangkat' => $user->pangkat_nrp,
                        'paraf_jabatan' => $user->jabatan_ttd ?: 'Karumkit',
                        'paraf_pada' => Carbon::now(),
                        'paraf_kode' => $kode,
                    ]);
                }
                $pesan = 'Disposisi tersimpan. Surat diteruskan ke TUUD untuk didistribusikan.';
            }
            $surat->save();

            // Pada Surat B, paraf Karumkit sekaligus TTE suratnya: file diganti dengan yang sudah ber-QR
            $suratB = (string) $surat->status === '2' ? $surat->suratKeluarInstansi : null;
            if ($suratB) {
                $suratB->setRelation('suratMasuk', $surat);
                $pembuat = app(SuratKeluarInstansiController::class);
                $berkasBaru = $pembuat->namaBerkas($suratB);
                if (! Storage::disk('public')->put($berkasBaru, $pembuat->pdf($suratB))) {
                    throw new Exception('File PDF tidak bisa disimpan. Periksa izin folder storage.');
                }
                $berkasLama = $surat->file_surat;
                $surat->forceFill(['file_surat' => $berkasBaru])->save();
                $pesan = 'TTE dan disposisi tersimpan. Surat diteruskan ke TUUD untuk didistribusikan.';
            }

            DB::commit();
            if ($berkasLama) {
                Storage::disk('public')->delete($berkasLama);
            }
            $request->session()->forget($this->kunciIzinParaf($pengajuan));
            return redirect()->route('admin.surat.masuk.index')->with('alertState', 'success')->with('alertMessage', $pesan);
        } catch (Exception $e) {
            DB::rollback();
            if ($berkasBaru) {
                Storage::disk('public')->delete($berkasBaru);
            }
            return redirect()->back()->withInput()->with('alertState', 'error')->with('alertMessage', 'Terjadi Kesalahan: ' . $e->getMessage());
        }
    }

    public function destroy(SuratMasuk $pengajuan)
    {
        DB::beginTransaction();
        try {
            if ($pengajuan->file_surat) {
                Storage::disk('public')->delete($pengajuan->file_surat);
            }

            $pengajuan->update([
                'status' => '99',
            ]);

            $pengajuan->delete();

            DB::commit();
            return redirect()->route('admin.surat.masuk.index')->with('alertState', 'success')->with('alertMessage', 'Pengajuan Surat berhasil dihapus.');
        } catch (Exception $e) {
            DB::rollback();
            return redirect()->back()->withInput()->with('alertState', 'error')->with('alertMessage', $e->getMessage());
        }
    }

    public function table(Request $request)
    {
        $query = SuratMasuk::where('kategori_surat', 'Masuk')
            ->orderBy('created_at', 'DESC')
            ->filter($request->all());
    
            if (auth()->user()->jabatan_id == 3) {
                // Karumkit hanya menerima surat yang sudah diberi saran Waka
                $query->where('status', '1')->where('posisi_surat', 'Kepala')->whereNotNull('waka');
            } elseif (auth()->user()->jabatan_id == 4) {
                $query->where('status', '1')->where('posisi_surat', 'Waka');
            } else {
                // TUUD: surat baru, dan surat yang sudah diparaf Karumkit tetapi belum didistribusikan
                $baru = auth()->user()->jabatan_id == 2 ? ['0', '1'] : ['0'];
                $query->where(function ($q) use ($baru) {
                    $q->whereIn('status', $baru)->orWhere(function ($siap) {
                        $siap->where('status', '2')->where('paraf', 1)->whereNotNull('waka')->whereDoesntHave('distribusi');
                    });
                });
            }

        $data = $query->paginateFilter();
        SuratMasuk::sertakanDiteliti($data->getCollection());

        return response()->json($data);
    }
    

    private function validationRules($pengajuan = null)
    {
        return [
            'no_surat' => 'required|string|max:255',
            'asal_surat' => 'required|string|max:255',
            'tujuan_surat' => 'required|string|max:255',
            'no_agenda' => 'required|string|max:255',
            'perihal_surat' => 'required|string|max:255',
            'sifat_surat' => 'required|string|max:50',
            'jenis_surat' => 'required|string|max:50',
            'kategori_surat' => 'required|string|max:50',
            'posisi_surat' => 'nullable|string|max:255',
            'file_surat' => 'nullable|mimes:pdf,doc,docx|max:2048',
        ];
    }
}
