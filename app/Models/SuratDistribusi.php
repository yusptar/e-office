<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu baris untuk tiap unit yang menerima surat. */
class SuratDistribusi extends Model
{
    public const TUJUAN = 'tujuan';
    public const TEMBUSAN = 'tembusan';

    protected $table = 'surat_distribusi';

    protected $guarded = ['id'];

    protected $casts = [
        'dibaca_pada' => 'datetime',
    ];

    public function surat()
    {
        return $this->belongsTo(SuratMasuk::class, 'surat_masuk_id');
    }
}
