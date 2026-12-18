<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Sprin dan surat lainnya yang diunggah sebagai file. Menunggu paraf kepala unit,
 * lalu masuk ke surat masuk (Kasi TUUD).
 */
class SuratUnggahan extends Model
{
    use SoftDeletes;

    public const MENUNGGU = 'menunggu';
    public const DIKEMBALIKAN = 'dikembalikan';
    public const DIPARAF = 'diparaf';

    /** Pilihan jenis surat di form */
    public const JENIS = ['Surat Perintah', 'Surat Lainnya'];

    protected $table = 'surat_unggahan';

    protected $guarded = ['id'];

    protected $casts = [
        'paraf_pada' => 'datetime',
    ];

    public function pembuat()
    {
        return $this->belongsTo(Karyawan::class, 'dibuat_oleh');
    }

    public function suratMasuk()
    {
        return $this->belongsTo(SuratMasuk::class, 'surat_masuk_id');
    }

    public function sudahDiparaf()
    {
        return $this->status === self::DIPARAF;
    }

    /** Nama jenis yang tampil, misalnya "Surat Lainnya (Surat Keterangan)". */
    public function namaJenis()
    {
        return $this->jenis_surat === 'Surat Lainnya' && $this->jenis_lainnya
            ? $this->jenis_lainnya
            : $this->jenis_surat;
    }
}
