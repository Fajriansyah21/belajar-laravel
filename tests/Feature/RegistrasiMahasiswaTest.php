<?php

namespace Tests\Feature;

use App\Models\Kelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrasiMahasiswaTest extends TestCase
{
    use RefreshDatabase;

    public function test_four_step_registration_creates_pending_application(): void
    {
        Storage::fake('public');
        $kelas = Kelas::create(['nama_kelas' => 'ase11', 'kode_nim' => '1', 'angkatan' => 2026, 'jurusan' => 'Informatika']);

        $this->post(route('registrasi.store', 1), [
            'nama_lengkap' => 'Siti Aminah', 'nik' => '3201010101010002', 'tempat_lahir' => 'Purwakarta',
            'tanggal_lahir' => '2005-03-10', 'jenis_kelamin' => 'Perempuan',
        ])->assertRedirect(route('registrasi.step', 2));

        $this->post(route('registrasi.store', 2), [
            'kewarganegaraan' => 'WNI', 'no_hp' => '081234567890', 'alamat' => 'Purwakarta',
        ])->assertRedirect(route('registrasi.step', 3));

        $this->post(route('registrasi.store', 3), [
            'asal_sekolah' => 'SMAN 1 Purwakarta', 'tahun_lulus' => 2024,
            'program_studi' => 'Application Software Engineering', 'jenjang' => 'D3', 'kelas_id' => $kelas->id,
        ])->assertRedirect(route('registrasi.step', 4));

        $this->post(route('registrasi.store', 4), [
            'email' => 'siti@example.test', 'password' => 'password123', 'password_confirmation' => 'password123',
            'minat' => 'Pemrograman, UI/UX', 'foto' => UploadedFile::fake()->image('foto.jpg'),
        ])->assertRedirect(route('registrasi.sukses'));

        $this->assertDatabaseHas('users', ['email' => 'siti@example.test', 'name' => 'Siti Aminah']);
        $this->assertDatabaseHas('pendaftaran_mahasiswa', [
            'nik' => '3201010101010002', 'status' => 'menunggu', 'kelas_id' => $kelas->id,
        ]);
    }
}
