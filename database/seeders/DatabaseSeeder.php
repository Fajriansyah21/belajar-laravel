<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Membuat role, permission, dan akun demo.
        $this->call(RolePermissionSeeder::class);

        // Membuat 13 mata kuliah contoh untuk fitur KRS.
        $this->call(MataKuliahSeeder::class);

        // Membuat kelas dan 50 data mahasiswa.
        $this->call(MahasiswaPerKelasSeeder::class);
    }
}
