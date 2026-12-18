<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Dasar surat yang ditulis dari template. Setiap jenis surat punya model dan tabel sendiri. */
abstract class SuratTemplat extends Model
{
    use SoftDeletes;

    public const MENUNGGU = 'menunggu';
    public const DIKEMBALIKAN = 'dikembalikan';
    public const DITANDATANGANI = 'ditandatangani';

    /** Nilai jenis_tte untuk surat bersertifikat elektronik BSrE */
    public const BSRE = 'bsre';

    /** Kunci jenis surat untuk halaman Vue, route halaman QR, dan ukuran QR di suratnya. */
    public const JENIS = '';
    public const RUTE_VERIFIKASI = '';
    public const QR_KECIL = false;

    protected $guarded = ['id'];

    protected $casts = [
        'poin' => 'array',
        'tembusan' => 'array',
        'tanggal_surat' => 'date',
        'ditandatangani_pada' => 'datetime',
    ];

    public function pembuat()
    {
        return $this->belongsTo(Karyawan::class, 'dibuat_oleh');
    }

    public function suratMasuk()
    {
        return $this->belongsTo(SuratMasuk::class, 'surat_masuk_id');
    }

    /** Kepala unit sudah membubuhkan TTE atau menyetujui, dan surat sudah terkirim. */
    public function sudahTte()
    {
        return $this->status === self::DITANDATANGANI;
    }

    /** Surat sudah ditandatangani pejabat yang namanya tercantum di surat. */
    public function sah()
    {
        return $this->sudahTte();
    }
}
