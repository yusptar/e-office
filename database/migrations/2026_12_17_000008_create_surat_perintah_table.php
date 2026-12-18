<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Surat Perintah (Sprin) punya tabel sendiri, terpisah dari nota dinas. */
return new class extends Migration
{
    private const KOLOM = 'slug, ruangan, nomor_urut, no_surat, tanggal_surat, kepada, perihal, poin, tembusan, status, catatan_kembali, dibuat_oleh, penandatangan_id, ttd_nama, ttd_pangkat_nrp, ttd_jabatan, ttd_nama_unit, ditandatangani_pada, kode_verifikasi, surat_masuk_id, created_at, updated_at, deleted_at';

    public function up(): void
    {
        if (! Schema::hasTable('surat_perintah')) {
            Schema::create('surat_perintah', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 40)->unique();
                $table->string('ruangan')->index();
                $table->unsignedInteger('nomor_urut');
                $table->string('no_surat');
                $table->date('tanggal_surat');
                $table->string('klasifikasi', 30)->default('Biasa');
                $table->string('lampiran', 100)->default('-');
                $table->string('kepada');
                $table->string('tempat', 100)->default('tempat');
                $table->string('perihal');
                $table->json('poin');
                $table->json('tembusan')->nullable();
                // menunggu | dikembalikan | ditandatangani (disetujui kepala unit)
                $table->string('status', 20)->default('menunggu')->index();
                $table->text('catatan_kembali')->nullable();
                $table->unsignedBigInteger('dibuat_oleh')->index();

                // Kepala unit yang menyetujui. TTE Karumkit tercatat di surat_masuk.paraf_*
                $table->unsignedBigInteger('penandatangan_id')->nullable();
                $table->string('ttd_nama')->nullable();
                $table->string('ttd_pangkat_nrp')->nullable();
                $table->string('ttd_jabatan')->nullable();
                $table->string('ttd_nama_unit')->nullable();
                $table->timestamp('ditandatangani_pada')->nullable();
                $table->string('kasi_tuud_nama')->nullable();
                $table->timestamp('kasi_tuud_pada')->nullable();
                $table->string('kode_verifikasi', 64)->nullable()->unique();
                $table->unsignedBigInteger('surat_masuk_id')->nullable()->index();

                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Sprin yang sempat tersimpan di tabel nota_dinas dipindahkan
        if (Schema::hasColumn('nota_dinas', 'jenis')) {
            DB::statement('INSERT INTO surat_perintah (' . self::KOLOM . ') SELECT ' . self::KOLOM . " FROM nota_dinas WHERE jenis = 'sprin'");
            DB::table('nota_dinas')->where('jenis', 'sprin')->delete();
            Schema::table('nota_dinas', function (Blueprint $table) {
                $table->dropIndex(['jenis']);
            });
            Schema::table('nota_dinas', function (Blueprint $table) {
                $table->dropColumn(['jenis', 'rincian']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_perintah');
    }
};
