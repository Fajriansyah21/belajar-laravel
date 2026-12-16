<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('krs', function (Blueprint $table): void {
            $table->string('status', 20)->default('menunggu')->after('semester');
            $table->text('catatan_verifikasi')->nullable()->after('status');
            $table->foreignId('diverifikasi_oleh')->nullable()->after('catatan_verifikasi')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable()->after('diverifikasi_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('krs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('diverifikasi_oleh');
            $table->dropColumn(['status', 'catatan_verifikasi', 'diverifikasi_pada']);
        });
    }
};
