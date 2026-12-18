<?php

namespace App\Http\Controllers\Admin\Surat;

use App\Http\Controllers\Controller;
use App\Models\KepalaUnitRangkap;
use App\Models\SuratDistribusi;
use App\Models\SuratMasuk;
use App\Models\SuratTemplat;
use App\Support\LembarDisposisi;
use App\Support\NotaDinasSurat;
use App\Support\UsulanDistribusi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Setelah diparaf Karumkit, surat didistribusikan TUUD ke unit tujuan dan tembusan.
 * Unit penerima membacanya di menu Surat Diterima.
 */
class DistribusiController extends Controller
{
    /** Isi formulir distribusi: yang sudah dikirim, atau usulan dari disposisi. */
    public function formulir(SuratMasuk $pengajuan)
    {
        $this->pastikanBisa($pengajuan);
        $usulan = UsulanDistribusi::dari($pengajuan);
        $terkirim = $pengajuan->distribusi;
        $ambil = fn ($jenis) => $terkirim->where('jenis', $jenis)->pluck('ruangan')->values()->all();

        return response()->json([
            'tujuan' => $terkirim->count() ? $ambil(SuratDistribusi::TUJUAN) : $usulan['tujuan'],
            'tembusan' => $terkirim->count() ? $ambil(SuratDistribusi::TEMBUSAN) : $usulan['tembusan'],
            'tanpa_unit' => $usulan['tanpa_unit'],
            'dibaca' => $terkirim->whereNotNull('dibaca_pada')->pluck('ruangan')->values()->all(),
            'sudah_dikirim' => $terkirim->count() > 0,
            'daftar_unit' => NotaDinasSurat::daftarUnit(),
        ]);
    }

    public function simpan(Request $request, SuratMasuk $pengajuan)
    {
        $this->pastikanBisa($pengajuan);
        // Unit yang sudah menerima tetap sah walaupun namanya kelak hilang dari daftar
        $unit = Rule::in(NotaDinasSurat::daftarUnit(...$pengajuan->distribusi->pluck('ruangan')->all()));
        $isi = $request->validate([
            'tujuan' => 'required|array|min:1|max:100',
            'tujuan.*' => ['required', 'string', $unit],
            'tembusan' => 'nullable|array|max:100',
            'tembusan.*' => ['required', 'string', $unit],
        ], ['tujuan.required' => 'Pilih minimal satu unit tujuan.']);

        $kirim = [];
        foreach ($isi['tembusan'] ?? [] as $ruangan) {
            $kirim[$ruangan] = SuratDistribusi::TEMBUSAN;
        }
        foreach ($isi['tujuan'] as $ruangan) {
            $kirim[$ruangan] = SuratDistribusi::TUJUAN;
        }

        DB::transaction(function () use ($pengajuan, $kirim) {
            SuratMasuk::whereKey($pengajuan->id)->lockForUpdate()->first();
            foreach (SuratDistribusi::where('surat_masuk_id', $pengajuan->id)->get() as $lama) {
                // Surat yang sudah dibaca unit tidak bisa ditarik lagi
                if (! isset($kirim[$lama->ruangan]) && ! $lama->dibaca_pada) {
                    $lama->delete();
                }
            }
            foreach ($kirim as $ruangan => $jenis) {
                SuratDistribusi::updateOrCreate(
                    ['surat_masuk_id' => $pengajuan->id, 'ruangan' => $ruangan],
                    ['jenis' => $jenis, 'dikirim_oleh' => Auth::id()]
                );
            }
        });

        return redirect()->back()->with('alertState', 'success')
            ->with('alertMessage', 'Surat didistribusikan ke ' . count($kirim) . ' unit.');
    }

    public function diterima()
    {
        return Inertia::render('Admin/Surat/Diterima/Index', [
            'breadcrumbs' => [['text' => 'Surat Diterima', 'route' => route('admin.surat.diterima.index')]],
            'unit' => $this->unitSaya(),
        ]);
    }

    public function table(Request $request)
    {
        $cari = trim((string) $request->input('search'));
        $data = SuratDistribusi::whereIn('ruangan', $this->unitSaya())
            ->whereHas('surat', function ($q) use ($cari) {
                $q->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                    $w->where('no_surat', 'LIKE', "%{$cari}%")->orWhere('perihal_surat', 'LIKE', "%{$cari}%");
                }));
            })
            ->with('surat')
            ->orderByRaw('CASE WHEN dibaca_pada IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('id')
            ->paginate(10);
        SuratMasuk::sertakanDiteliti($data->getCollection()->pluck('surat')->filter());

        return response()->json($data);
    }

    public function baca(SuratDistribusi $distribusi)
    {
        abort_unless(in_array($distribusi->ruangan, $this->unitSaya(), true), 403);
        if (! $distribusi->dibaca_pada) {
            $distribusi->update(['dibaca_pada' => Carbon::now(), 'dibaca_oleh' => Auth::user()->nama_lengkap]);
        }

        return response()->json(['dibaca_pada' => $distribusi->dibaca_pada, 'dibaca_oleh' => $distribusi->dibaca_oleh]);
    }

    /** Lembar disposisi sebagai PDF. Digabung dengan file suratnya di browser (resources/js/Components/Surat/CetakSurat.vue). */
    public function lembar(SuratMasuk $pengajuan)
    {
        $this->pastikanBolehCetak($pengajuan);

        return Pdf::loadView('pdf.lembar-disposisi', ['d' => LembarDisposisi::data($pengajuan)])
            ->setPaper('a4')
            ->stream('lembar-disposisi.pdf');
    }

    /**
     * Surat untuk dicetak. Surat dari template dengan TTE internal disusun ulang dari datanya, supaya surat lama ikut
     * tata letak terbaru. Surat ber-TTE BSrE dan surat unggahan selalu memakai file aslinya.
     */
    public function surat(SuratMasuk $pengajuan)
    {
        $this->pastikanBolehCetak($pengajuan);

        $nota = $pengajuan->templat();
        if ($nota && $nota->sudahTte() && $nota->jenis_tte !== SuratTemplat::BSRE) {
            return response(SuratTemplatController::untuk($nota)->pdf($nota), 200, ['Content-Type' => 'application/pdf']);
        }

        $disk = Storage::disk('public');
        abort_unless($pengajuan->file_surat && $disk->exists($pengajuan->file_surat), 404);

        return response()->file($disk->path($pengajuan->file_surat));
    }

    private function pastikanBolehCetak(SuratMasuk $pengajuan)
    {
        $user = Auth::user();
        $akses = optional($user->jabatan)->hak_akses ?: [];
        abort_unless(
            in_array((int) $user->jabatan_id, [2, 3, 4, 16], true)
                || in_array('module.surat.masuk.edit', $akses, true)
                || (int) $pengajuan->user_id === (int) $user->id
                || $pengajuan->distribusi->whereIn('ruangan', $this->unitSaya())->count() > 0,
            403
        );
        abort_unless($pengajuan->siapDistribusi(), 409, 'Surat ini belum diparaf Karumkit.');
    }

    /** Unit akun ini, ditambah unit yang dirangkapnya sebagai kepala. */
    private function unitSaya()
    {
        $user = Auth::user();
        $unit = KepalaUnitRangkap::where('user_id', $user->id)->pluck('ruangan')->all();

        return array_values(array_unique(array_filter([$user->ruangan, ...$unit])));
    }

    private function pastikanBisa(SuratMasuk $surat)
    {
        // Karumkit (3) dan Waka (4) mendisposisi, TUUD yang mendistribusikan
        abort_if(in_array((int) Auth::user()->jabatan_id, [3, 4], true), 403);
        abort_unless($surat->siapDistribusi(), 409, 'Surat ini belum diparaf Karumkit.');
    }
}
