<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * spatie/laravel-activitylog v4 membutuhkan kolom `event` dan `batch_uuid`.
 */
return new class extends Migration
{
    public function up(): void
    {
        $connection = config('activitylog.database_connection');
        $tableName = config('activitylog.table_name');

        Schema::connection($connection)->table($tableName, function (Blueprint $table) use ($connection, $tableName) {
            if (! Schema::connection($connection)->hasColumn($tableName, 'event')) {
                $table->string('event')->nullable()->after('subject_type');
            }
            if (! Schema::connection($connection)->hasColumn($tableName, 'batch_uuid')) {
                $table->uuid('batch_uuid')->nullable()->after('properties');
            }
        });
    }

    public function down(): void
    {
        $connection = config('activitylog.database_connection');
        $tableName = config('activitylog.table_name');

        Schema::connection($connection)->table($tableName, function (Blueprint $table) {
            $table->dropColumn(['event', 'batch_uuid']);
        });
    }
};
