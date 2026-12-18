<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Cviebrock\EloquentSluggable\Sluggable;
use EloquentFilter\Filterable;

class SuratMasuk extends Model
{
    use HasFactory, SoftDeletes, Sluggable, Filterable;
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'surat_masuk';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'slug',
        'tanggal_surat',
        'no_surat',
        'asal_surat',
        'tujuan_surat',
        'no_agenda',
        'perihal_surat',
        'sifat_surat',
        'jenis_surat',
        'kategori_surat',
        'posisi_surat',
        'file_surat',
        'catatan_ka',
        'catatan_kasi_tuud',
        'rencana_aksi',
        'status',
        'roles',
        'ruangan_val',
        'paraf',
        
    ];

    // Kolom paraf_* sengaja tidak masuk $fillable, hanya diisi lewat proses paraf
    protected $casts = [
        'paraf_pada' => 'datetime',
        'tuud_pada' => 'datetime',
        // Saran, usulan, dan identitas Waka
        'waka' => 'array',
    ];

    /** Setelah Waka memberi saran atau Karumkit memaraf, isi lembar disposisi tidak boleh berubah lagi. */
    public function kolomTerkunci()
    {
        return (string) $this->paraf === '1' || $this->waka
            ? ['no_surat', 'perihal_surat', 'no_agenda', 'asal_surat', 'posisi_surat', 'sifat_surat', 'catatan_kasi_tuud']
            : [];
    }

    // Terisi kalau surat ini dibuat dari template nota dinas dan sudah di-TTE
    public function notaDinas()
    {
        return $this->hasOne(NotaDinas::class, 'surat_masuk_id');
    }

    public function suratKeluarInstansi()
    {
        return $this->hasOne(SuratKeluarInstansi::class, 'surat_masuk_id');
    }

    public function suratUnggahan()
    {
        return $this->hasOne(SuratUnggahan::class, 'surat_masuk_id');
    }

    /** Surat yang sudah disetujui kepala unit lewat e-office, jadi filenya tidak boleh diganti lagi. */
    public function fileTerkunci()
    {
        return $this->templat() !== null || $this->suratUnggahan !== null;
    }

    /**
     * Cap "Telah diteliti oleh" untuk surat yang ditandatangani Karumkit (Surat B, Sprin, dan surat
     * lainnya): kepala unit, Kasi TUUD, dan Waka sudah mengetahui. Null untuk surat lain.
     */
    public function getDitelitiAttribute()
    {
        $suratB = $this->suratKeluarInstansi;
        $unggahan = $suratB ? null : $this->suratUnggahan;
        if (! $suratB && ! $unggahan) {
            return null;
        }
        $waktu = fn ($pada) => $pada ? \Illuminate\Support\Carbon::parse($pada)->toIso8601String() : null;
        $waka = $this->waka ?: [];

        return [
            ['pejabat' => 'Ka Unit', 'nama' => $suratB ? $suratB->ttd_nama : $unggahan->paraf_nama, 'pada' => $waktu($suratB ? $suratB->ditandatangani_pada : $unggahan->paraf_pada), 'paraf' => true],
            ['pejabat' => 'Kasi TUUD', 'nama' => $this->tuud_nama ?: optional($suratB)->kasi_tuud_nama, 'pada' => $waktu($this->tuud_pada ?: optional($suratB)->kasi_tuud_pada), 'paraf' => true],
            // Saran Waka bisa disimpan tanpa paraf
            ['pejabat' => 'Waka', 'nama' => $waka['nama'] ?? null, 'pada' => $waktu($waka['pada'] ?? null), 'paraf' => (bool) $this->waka_kode],
        ];
    }

    /** Untuk tabel: tambahkan cap diteliti tanpa query per baris. */
    public static function sertakanDiteliti($baris)
    {
        $baris->loadMissing(['suratKeluarInstansi', 'suratUnggahan']);

        return $baris->each->append('diteliti');
    }

    /** Surat asalnya kalau ditulis dari template, apa pun jenisnya. Null untuk surat unggahan. */
    public function templat()
    {
        return $this->notaDinas ?: $this->suratKeluarInstansi;
    }

    public function distribusi()
    {
        return $this->hasMany(SuratDistribusi::class, 'surat_masuk_id');
    }

    public function siapDistribusi()
    {
        return (string) $this->status === '2' && (string) $this->paraf === '1' && $this->waka;
    }

    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => ['no_surat', 'tujuan_surat']
            ]
        ];
    }

}
