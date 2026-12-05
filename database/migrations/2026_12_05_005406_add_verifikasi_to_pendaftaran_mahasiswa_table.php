<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pendaftaran_mahasiswa', function (Blueprint $table) {
            $table->text('catatan_verifikasi')->nullable()->after('status');
            $table->foreignId('diverifikasi_oleh')->nullable()->after('catatan_verifikasi')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable()->after('diverifikasi_oleh');
        });

        Schema::table('kelas', function (Blueprint $table) {
            $table->string('kode_nim', 2)->nullable()->after('nama_kelas');
        });
    }

    public function down(): void
    {
        Schema::table('pendaftaran_mahasiswa', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diverifikasi_oleh');
            $table->dropColumn(['catatan_verifikasi', 'diverifikasi_pada']);
        });
        Schema::table('kelas', function (Blueprint $table) {
            $table->dropColumn('kode_nim');
        });
    }
};
