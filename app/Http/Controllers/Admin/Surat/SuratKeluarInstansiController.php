<?php

namespace App\Http\Controllers\Admin\Surat;

use App\Models\Karyawan;
use App\Models\SuratKeluarInstansi;
use App\Models\SuratTemplat;
use App\Support\NotaDinasSurat;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Surat Keluar Instansi (Surat B): nomor satu urutan untuk seluruh RS. Kepala unit menyetujui, lalu paraf
 * Karumkit di akhir alur sekaligus menjadi TTE suratnya. Alurnya di SuratTemplatController.
 */
class SuratKeluarInstansiController extends SuratTemplatController
{
    protected const MODEL = SuratKeluarInstansi::class;
    protected const RUTE = 'admin.surat.surat-keluar-instansi';
    protected const NAMA = 'Surat Keluar Instansi';
    protected const AKSI = 'persetujuan';

    private const ROLE_KARUMKIT = 3;
    private const JABATAN_KARUMKIT = 'Kepala Rumah Sakit Tk. II dr. Soepraoen';

    /** Kalau akun role Karumkit lebih dari satu, yang ditandai kepala unit (dari nominatif) didahulukan. */
    private static function karumkit()
    {
        return Karyawan::where('jabatan_id', self::ROLE_KARUMKIT)->where('status', true)
            ->orderByDesc('is_kepala_unit')->orderByDesc('id')->first();
    }

    protected static function dataPenandaTangan()
    {
        $karumkit = self::karumkit();

        return ['karumkit' => [
            'nama' => optional($karumkit)->nama_lengkap,
            'pangkat_nrp' => optional($karumkit)->pangkat_nrp,
        ]];
    }

    /** Null kalau belum pernah ada Surat B, supaya nomor pertama diisi dari buku agenda. */
    protected static function nomorBerikutnya($ruangan)
    {
        $urut = SuratKeluarInstansi::query()->whereYear('tanggal_surat', Carbon::now()->year)->max('nomor_urut');

        return $urut || SuratKeluarInstansi::query()->exists() ? 1 + (int) $urut : null;
    }

    protected function nomorSurat(array $isi, \DateTimeInterface $tanggal, $ruangan)
    {
        return NotaDinasSurat::nomorSuratB($isi['nomor_urut'], $tanggal);
    }

    protected function kunciNomor($ruangan)
    {
        Karyawan::where('jabatan_id', self::ROLE_KARUMKIT)->lockForUpdate()->get();
    }

    protected function aturanKhusus()
    {
        return [
            'klasifikasi' => ['required', Rule::in(['Biasa', 'Terbatas', 'Rahasia'])],
            'lampiran' => 'nullable|string|max:100',
            'tempat' => 'nullable|string|max:100',
        ];
    }

    protected function kolomKhusus(array $isi)
    {
        return [
            'klasifikasi' => $isi['klasifikasi'],
            'lampiran' => trim((string) ($isi['lampiran'] ?? '')) ?: '-',
            'tempat' => trim((string) ($isi['tempat'] ?? '')) ?: 'tempat',
        ];
    }

    protected function penandaTangan(SuratTemplat $nota)
    {
        // Surat yang sudah dihapus tetap dibaca supaya halaman verifikasi bisa menyebutnya dibatalkan
        $surat = $nota->suratMasuk()->withTrashed()->first();

        return $surat && (int) $surat->paraf === 1
            ? ['nama' => $surat->paraf_nama, 'jabatan' => self::JABATAN_KARUMKIT, 'pada' => $surat->paraf_pada]
            : null;
    }

    protected function dataSurat(SuratTemplat $nota)
    {
        $masuk = $nota->sudahTte() ? $nota->suratMasuk : null;
        $ttd = $nota->sah() ? $masuk : null;
        $karumkit = $ttd ? null : self::karumkit();
        $tanggal = fn ($pada) => $pada ? Carbon::parse($pada)->format('d-m-Y') : null;

        return [
            'jenis' => SuratKeluarInstansi::JENIS,
            'no_surat' => $nota->no_surat,
            'klasifikasi' => $nota->klasifikasi,
            'lampiran' => $nota->lampiran,
            'perihal' => $nota->perihal,
            'kepada' => $nota->kepada,
            'tempat' => $nota->tempat,
            'tanggal' => NotaDinasSurat::tanggal($nota->tanggal_surat),
            'poin' => $nota->poin,
            'dari' => self::JABATAN_KARUMKIT,
            'ttd_nama' => $ttd ? $ttd->paraf_nama : optional($karumkit)->nama_lengkap,
            'ttd_pangkat_nrp' => $ttd ? $ttd->paraf_pangkat : optional($karumkit)->pangkat_nrp,
            'tembusan' => $nota->tembusan ?: [],
            'keterangan_tte' => $this->keteranganTte($nota),
            // Cap "Telah diteliti oleh". Kaurpers tidak ada di alur aplikasi, jadi dibiarkan kosong untuk paraf basah.
            'diteliti' => [
                ['Kaurpers', null],
                ['Kasituud', $masuk ? $tanggal($nota->kasi_tuud_pada) : null],
                ['Waka', $masuk ? $tanggal($masuk->waka['pada'] ?? null) : null],
            ],
        ];
    }
}
