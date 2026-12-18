<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprin dan surat lainnya yang diunggah sebagai file, menunggu paraf kepala unit. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_unggahan', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            // Surat Perintah | Surat Lainnya
            $table->string('jenis_surat', 30);
            $table->string('jenis_lainnya', 50)->nullable();
            $table->string('ruangan')->index();
            $table->string('no_surat');
            $table->string('perihal');
            $table->string('file_surat');
            // menunggu | dikembalikan | diparaf
            $table->string('status', 20)->default('menunggu')->index();
            $table->text('catatan_kembali')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->index();
            $table->unsignedBigInteger('paraf_oleh')->nullable();
            $table->string('paraf_nama')->nullable();
            $table->string('paraf_jabatan')->nullable();
            $table->timestamp('paraf_pada')->nullable();
            $table->unsignedBigInteger('surat_masuk_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_unggahan');
    }
};
