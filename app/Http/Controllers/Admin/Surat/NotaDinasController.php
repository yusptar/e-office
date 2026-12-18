<?php

namespace App\Http\Controllers\Admin\Surat;

use App\Models\Karyawan;
use App\Models\NotaDinas;
use App\Models\SuratTemplat;
use App\Support\NotaDinasSurat;
use App\Support\SertifikatBsre;
use Illuminate\Support\Carbon;

/** Nota dinas: nomor urut per unit, ditandatangani kepala unit. Alurnya di SuratTemplatController. */
class NotaDinasController extends SuratTemplatController
{
    protected const MODEL = NotaDinas::class;
    protected const RUTE = 'admin.surat.nota-dinas';
    protected const NAMA = 'Nota Dinas';

    protected function pakaiBsre()
    {
        return SertifikatBsre::aktif();
    }

    protected static function nomorBerikutnya($ruangan)
    {
        return 1 + (int) NotaDinas::where('ruangan', $ruangan)->whereYear('tanggal_surat', Carbon::now()->year)->max('nomor_urut');
    }

    protected function nomorSurat(array $isi, \DateTimeInterface $tanggal, $ruangan)
    {
        return NotaDinasSurat::nomor($isi['nomor_urut'], $tanggal, $ruangan);
    }

    protected function cakupanNomor($query, $ruangan)
    {
        return $query->where('ruangan', $ruangan);
    }

    protected function kunciNomor($ruangan)
    {
        Karyawan::where('ruangan', $ruangan)->lockForUpdate()->get();
    }

    protected function keteranganTte(SuratTemplat $nota)
    {
        $bsre = $nota->sudahTte() ? $nota->jenis_tte === SuratTemplat::BSRE : SertifikatBsre::aktif();

        return $bsre ? NotaDinasSurat::KETERANGAN_BSRE : NotaDinasSurat::KETERANGAN_INTERNAL;
    }

    protected function dataSurat(SuratTemplat $nota)
    {
        $kepala = $nota->sudahTte() ? null : self::kepalaUnit($nota->ruangan);

        return [
            'nama_unit' => $kepala ? $kepala->nama_unit_kop : ($nota->ttd_nama_unit ?: $nota->ruangan),
            'no_surat' => $nota->no_surat,
            'kepada' => $nota->kepada,
            'dari' => $kepala ? $kepala->jabatan_ttd : ($nota->ttd_jabatan ?: 'Kepala unit'),
            'perihal' => $nota->perihal,
            'poin' => $nota->poin,
            'tanggal' => NotaDinasSurat::tanggal($nota->tanggal_surat),
            'ttd_nama' => $kepala ? $kepala->nama_lengkap : $nota->ttd_nama,
            'ttd_pangkat_nrp' => $kepala ? $kepala->pangkat_nrp : $nota->ttd_pangkat_nrp,
            'tembusan' => $nota->tembusan ?: [],
            'keterangan_tte' => $this->keteranganTte($nota),
        ];
    }
}
