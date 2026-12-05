<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('krs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->string('tahun_akademik', 9);
            $table->string('semester', 10);
            $table->timestamps();

            $table->unique(
                ['user_id', 'mata_kuliah_id', 'tahun_akademik', 'semester'],
                'krs_unik'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('krs');
    }
};
