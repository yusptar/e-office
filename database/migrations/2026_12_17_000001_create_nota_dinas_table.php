<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nota dinas berbasis template dengan TTE kepala unit.
 */
return new class extends Migration
{
    private const KOLOM_USER = ['is_kepala_unit', 'nama_unit_kop', 'jabatan_ttd', 'pangkat_nrp'];

    public function up(): void
    {
        Schema::table('users_eoffice', function (Blueprint $table) {
            if (! Schema::hasColumn('users_eoffice', 'is_kepala_unit')) {
                $table->boolean('is_kepala_unit')->default(false);
            }
            foreach (['nama_unit_kop', 'jabatan_ttd', 'pangkat_nrp'] as $kolom) {
                if (! Schema::hasColumn('users_eoffice', $kolom)) {
                    $table->string($kolom)->nullable();
                }
            }
        });

        if (! Schema::hasTable('nota_dinas')) {
            Schema::create('nota_dinas', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 40)->unique();
                $table->string('ruangan')->index();
                $table->unsignedInteger('nomor_urut');
                $table->string('no_surat');
                $table->date('tanggal_surat');
                $table->string('kepada');
                $table->string('perihal');
                $table->json('poin');
                $table->json('tembusan')->nullable();
                // menunggu | dikembalikan | ditandatangani
                $table->string('status', 20)->default('menunggu')->index();
                $table->text('catatan_kembali')->nullable();
                $table->unsignedBigInteger('dibuat_oleh')->index();

                // Salinan data penanda tangan saat TTE dibubuhkan
                $table->unsignedBigInteger('penandatangan_id')->nullable();
                $table->string('ttd_nama')->nullable();
                $table->string('ttd_pangkat_nrp')->nullable();
                $table->string('ttd_jabatan')->nullable();
                $table->string('ttd_nama_unit')->nullable();
                $table->timestamp('ditandatangani_pada')->nullable();
                $table->string('kode_verifikasi', 64)->nullable()->unique();
                $table->unsignedBigInteger('surat_masuk_id')->nullable()->index();

                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nota_dinas');
        Schema::table('users_eoffice', function (Blueprint $table) {
            $table->dropColumn(self::KOLOM_USER);
        });
    }
};
