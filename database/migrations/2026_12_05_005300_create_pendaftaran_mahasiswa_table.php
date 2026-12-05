<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pendaftaran_mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->string('nomor_pendaftaran', 30)->unique();
            $table->string('nama_lengkap', 100);
            $table->string('nik', 20)->unique();
            $table->string('tempat_lahir', 100);
            $table->date('tanggal_lahir');
            $table->string('jenis_kelamin', 20);
            $table->string('agama', 30)->nullable();
            $table->string('kewarganegaraan', 30)->default('WNI');
            $table->string('negara_asal', 80)->nullable();
            $table->string('no_hp', 25);
            $table->text('alamat');
            $table->string('kode_pos', 10)->nullable();
            $table->string('asal_sekolah', 150);
            $table->string('jurusan_sekolah', 100)->nullable();
            $table->unsignedSmallInteger('tahun_lulus');
            $table->decimal('nilai_rata_rata', 5, 2)->nullable();
            $table->string('program_studi', 100);
            $table->string('jenjang', 20)->default('D3');
            $table->json('minat')->nullable();
            $table->string('sumber_informasi', 100)->nullable();
            $table->text('prestasi')->nullable();
            $table->text('catatan')->nullable();
            $table->string('foto')->nullable();
            $table->string('berkas')->nullable();
            $table->string('status', 20)->default('menunggu')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_mahasiswa');
    }
};
