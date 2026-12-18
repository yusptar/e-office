<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Unit tambahan untuk kepala unit yang merangkap. Unit utamanya tetap di users_eoffice. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kepala_unit_rangkap')) {
            Schema::create('kepala_unit_rangkap', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('ruangan')->unique();
                $table->string('nama_unit_kop');
                $table->string('jabatan_ttd');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kepala_unit_rangkap');
    }
};
