<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KepalaUnitRangkap;
use App\Models\NotaDinas;
use App\Models\SuratDistribusi;
use App\Models\SuratKeluarInstansi;
use App\Models\SuratMasuk;
use App\Models\SuratUnggahan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DashboardController extends Controller
{
    /** IT, Karumkit, Waka, Kasi TUUD melihat semua surat. Akun lain hanya surat unitnya dan buatannya. */
    private const SEMUA_SURAT = [2, 3, 4, 16];

    private $breadcrumbs;

    public function __construct()
    {
        $this->breadcrumbs = [['text' => 'Dashboard', 'route' => route('admin.dashboard.index')]];
    }

    public function index()
    {
        $user = Auth::user();
        $role = (int) $user->jabatan_id;
        $akses = optional($user->jabatan)->hak_akses ?: [];
        $unit = $this->unitSaya($user);

        $lingkup = fn () => SuratMasuk::query()->where(fn ($q) => $q->where('status', '!=', '99')->orWhereNull('status'))
            ->when(! in_array($role, self::SEMUA_SURAT, true), function ($q) use ($user, $unit) {
                $q->where(function ($w) use ($user, $unit) {
                    $w->where('user_id', $user->id)->orWhereIn('ruangan_val', $unit);
                });
            });

        $siapDistribusi = fn ($q) => $q->where('status', '2')->where('paraf', 1)->whereNotNull('waka')->whereDoesntHave('distribusi');
        $alur = [
            'kasi' => $lingkup()->where(fn ($q) => $q->where('status', '0')->orWhereNull('status'))->count(),
            'waka' => $lingkup()->where('status', '1')->where('posisi_surat', 'Waka')->count(),
            'karumkit' => $lingkup()->where('status', '1')->where('posisi_surat', '!=', 'Waka')->count(),
            'distribusi' => $siapDistribusi($lingkup())->count(),
            'selesai' => $lingkup()->where('status', '2')->count(),
        ];
        $alur['selesai'] -= $alur['distribusi'];

        return Inertia::render('Admin/Dashboard', [
            'breadcrumbs' => $this->breadcrumbs,
            'tindakan' => $this->tindakan($user, $role, $akses, $unit, $siapDistribusi),
            'alur' => $alur,
            'total' => array_sum($alur),
            'terbaru' => $lingkup()->latest()->take(6)->get()->map(fn (SuratMasuk $s) => [
                'id' => $s->id,
                'no_surat' => $s->no_surat,
                'perihal' => str_replace('*', '', (string) $s->perihal_surat),
                'jenis' => $s->jenis_surat,
                'unit' => $s->ruangan_val,
                'tahap' => $this->tahap($s),
                'pada' => optional($s->created_at)->toIso8601String(),
            ]),
            'tren' => $this->tren($lingkup),
            'jenis' => $lingkup()->whereYear('created_at', Carbon::now()->year)
                ->selectRaw("COALESCE(NULLIF(jenis_surat, ''), 'Lainnya') AS nama, COUNT(*) AS jumlah")
                ->groupBy('nama')->orderByDesc('jumlah')->take(5)->get(),
            'tautan' => [
                'semua' => in_array('module.surat.disposisi.index', $akses, true) ? route('admin.surat.disposisi.index') : null,
                'ajukan' => in_array('module.surat.pengajuan.create', $akses, true) ? route('admin.surat.pengajuan.create') : null,
            ],
        ]);
    }

    /** Hal yang menunggu akun ini, sesuai perannya. Kelompok tanpa surat tidak ditampilkan. */
    private function tindakan($user, $role, array $akses, array $unit, $siapDistribusi)
    {
        $boleh = fn ($modul) => in_array($modul, $akses, true);
        $kelompok = [];
        $tambah = function ($judul, $keterangan, $query, $rute, $kolom = 'surat_masuk') use (&$kelompok) {
            $jumlah = (clone $query)->count();
            if (! $jumlah || ! $rute) {
                return;
            }
            $daftar = (clone $query)->latest()->take(3)->get()->map(function ($s) use ($kolom) {
                $surat = $kolom === 'distribusi' ? $s->surat : $s;

                return [
                    'no_surat' => optional($surat)->no_surat,
                    'perihal' => str_replace('*', '', (string) (optional($surat)->perihal_surat ?? optional($surat)->perihal)),
                    'pada' => optional($s->created_at)->toIso8601String(),
                ];
            });
            $kelompok[] = compact('judul', 'keterangan', 'jumlah', 'daftar') + ['href' => $rute];
        };
        $masuk = $boleh('module.surat.masuk.index') ? route('admin.surat.masuk.index') : null;

        if (in_array($role, [2, 16], true)) {
            $tambah('Surat baru', 'Menunggu ditanggapi Kasi TUUD', SuratMasuk::where(fn ($q) => $q->where('status', '0')->orWhereNull('status')), $masuk);
            $tambah('Siap didistribusikan', 'Sudah didisposisi Karumkit', $siapDistribusi(SuratMasuk::query()), $masuk);
        }
        if ($role === 4) {
            $tambah('Menunggu saran Anda', 'Surat dari Kasi TUUD', SuratMasuk::where('status', '1')->where('posisi_surat', 'Waka'), $masuk);
        }
        if ($role === 3) {
            $tambah('Menunggu disposisi Anda', 'Sudah diberi saran Waka', SuratMasuk::where('status', '1')->where('posisi_surat', 'Kepala')->whereNotNull('waka'), $masuk);
        }

        // Kepala unit
        $dipimpin = $this->unitDipimpin($user);
        $tulis = $boleh('module.surat.pengajuan.index');
        if ($dipimpin && $tulis) {
            $tambah('Nota dinas menunggu TTE', 'Surat dari unit Anda', NotaDinas::where('status', 'menunggu')->whereIn('ruangan', $dipimpin), route('admin.surat.nota-dinas.index'), 'templat');
            $tambah('Surat B menunggu persetujuan', 'Surat Keluar Instansi dari unit Anda', SuratKeluarInstansi::where('status', 'menunggu')->whereIn('ruangan', $dipimpin), route('admin.surat.surat-keluar-instansi.index'), 'templat');
            $tambah('Menunggu paraf Anda', 'Sprin dan surat lainnya dari unit Anda', SuratUnggahan::where('status', 'menunggu')->whereIn('ruangan', $dipimpin), route('admin.surat.unggahan.index'), 'templat');
        }

        // Surat buatan sendiri yang dikembalikan kepala unit
        if ($tulis) {
            $tambah('Nota dinas perlu diperbaiki', 'Dikembalikan kepala unit', NotaDinas::where('status', 'dikembalikan')->where('dibuat_oleh', $user->id), route('admin.surat.nota-dinas.index'), 'templat');
            $tambah('Surat B perlu diperbaiki', 'Dikembalikan kepala unit', SuratKeluarInstansi::where('status', 'dikembalikan')->where('dibuat_oleh', $user->id), route('admin.surat.surat-keluar-instansi.index'), 'templat');
            $tambah('Surat unggahan perlu diperbaiki', 'Dikembalikan kepala unit', SuratUnggahan::where('status', 'dikembalikan')->where('dibuat_oleh', $user->id), route('admin.surat.unggahan.index'), 'templat');
            if ($unit) {
                $tambah('Surat diterima belum dibaca', 'Didistribusikan TUUD ke unit Anda', SuratDistribusi::with('surat')->whereIn('ruangan', $unit)->whereNull('dibaca_pada')->whereHas('surat'), route('admin.surat.diterima.index'), 'distribusi');
            }
        }

        return $kelompok;
    }

    private function tahap(SuratMasuk $s)
    {
        switch ((string) $s->status) {
            case '1':
                return $s->posisi_surat === 'Waka' ? ['label' => 'Di Waka', 'warna' => 'blue'] : ['label' => 'Di Karumkit', 'warna' => 'blue'];
            case '2':
                return $s->siapDistribusi() && ! $s->distribusi()->exists()
                    ? ['label' => 'Menunggu distribusi', 'warna' => 'gold']
                    : ['label' => 'Selesai', 'warna' => 'green'];
            default:
                return ['label' => 'Di Kasi TUUD', 'warna' => 'gold'];
        }
    }

    /** Jumlah surat per bulan, 6 bulan terakhir. */
    private function tren($lingkup)
    {
        $awal = Carbon::now()->startOfMonth()->subMonths(5);
        $hitung = $lingkup()->where('created_at', '>=', $awal)->get(['created_at'])
            ->countBy(fn ($s) => $s->created_at->format('Y-m'));
        $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return collect(range(0, 5))->map(function ($i) use ($awal, $hitung, $bulan) {
            $b = $awal->copy()->addMonths($i);

            return ['label' => $bulan[$b->month - 1], 'jumlah' => (int) ($hitung[$b->format('Y-m')] ?? 0)];
        });
    }

    private function unitSaya($user)
    {
        $rangkap = KepalaUnitRangkap::where('user_id', $user->id)->pluck('ruangan')->all();

        return array_values(array_unique(array_filter([$user->ruangan, ...$rangkap])));
    }

    private function unitDipimpin($user)
    {
        $unit = $user->is_kepala_unit && $user->ruangan ? [$user->ruangan] : [];

        return array_values(array_unique(array_merge($unit, KepalaUnitRangkap::where('user_id', $user->id)->pluck('ruangan')->all())));
    }
}
