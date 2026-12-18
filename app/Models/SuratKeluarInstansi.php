<?php

namespace App\Models;

/**
 * Surat Keluar Instansi (Surat B). Kolom ttd_* mencatat kepala unit yang menyetujui.
 * TTE Karumkit tercatat sebagai paraf di surat masuknya (paraf_nama, paraf_pada, dan seterusnya).
 */
class SuratKeluarInstansi extends SuratTemplat
{
    public const JENIS = 'surat_b';
    public const RUTE_VERIFIKASI = 'surat-keluar-instansi.verifikasi';
    public const QR_KECIL = true;

    protected $table = 'surat_keluar_instansi';

    protected $casts = [
        'poin' => 'array',
        'tembusan' => 'array',
        'tanggal_surat' => 'date',
        'ditandatangani_pada' => 'datetime',
        'kasi_tuud_pada' => 'datetime',
    ];

    public function sah()
    {
        $surat = $this->sudahTte() ? $this->suratMasuk : null;

        return $surat && (string) $surat->status === '2' && (int) $surat->paraf === 1;
    }
}
