<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The existing model and CRUD use kode/nama_mata_kuliah.
        // Rename legacy migration columns without dropping existing records.
        if (Schema::hasColumn('mata_kuliah', 'kode_mk') && !Schema::hasColumn('mata_kuliah', 'kode')) {
            Schema::table('mata_kuliah', function (Blueprint $table): void {
                $table->renameColumn('kode_mk', 'kode');
            });
        }

        if (Schema::hasColumn('mata_kuliah', 'nama_mk') && !Schema::hasColumn('mata_kuliah', 'nama_mata_kuliah')) {
            Schema::table('mata_kuliah', function (Blueprint $table): void {
                $table->renameColumn('nama_mk', 'nama_mata_kuliah');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('mata_kuliah', 'kode') && !Schema::hasColumn('mata_kuliah', 'kode_mk')) {
            Schema::table('mata_kuliah', function (Blueprint $table): void {
                $table->renameColumn('kode', 'kode_mk');
            });
        }

        if (Schema::hasColumn('mata_kuliah', 'nama_mata_kuliah') && !Schema::hasColumn('mata_kuliah', 'nama_mk')) {
            Schema::table('mata_kuliah', function (Blueprint $table): void {
                $table->renameColumn('nama_mata_kuliah', 'nama_mk');
            });
        }
    }
};
