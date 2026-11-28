<?php

namespace Database\Seeders;

use App\Models\MataKuliah;
use Illuminate\Database\Seeder;

class MataKuliahSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['kode' => 'IF101', 'nama_mata_kuliah' => 'Algoritma dan Pemrograman', 'sks' => 3, 'semester' => 1],
            ['kode' => 'IF102', 'nama_mata_kuliah' => 'Dasar Sistem Komputer', 'sks' => 2, 'semester' => 1],
            ['kode' => 'IF103', 'nama_mata_kuliah' => 'Matematika Diskrit', 'sks' => 3, 'semester' => 1],
            ['kode' => 'IF201', 'nama_mata_kuliah' => 'Struktur Data', 'sks' => 3, 'semester' => 2],
            ['kode' => 'IF202', 'nama_mata_kuliah' => 'Pemrograman Web', 'sks' => 3, 'semester' => 2],
            ['kode' => 'IF203', 'nama_mata_kuliah' => 'Basis Data', 'sks' => 3, 'semester' => 2],
            ['kode' => 'IF301', 'nama_mata_kuliah' => 'Pemrograman Berorientasi Objek', 'sks' => 3, 'semester' => 3],
            ['kode' => 'IF302', 'nama_mata_kuliah' => 'Jaringan Komputer', 'sks' => 3, 'semester' => 3],
            ['kode' => 'IF401', 'nama_mata_kuliah' => 'Sistem Operasi', 'sks' => 3, 'semester' => 4],
            ['kode' => 'IF402', 'nama_mata_kuliah' => 'Kecerdasan Buatan', 'sks' => 3, 'semester' => 5],
            ['kode' => 'IF303', 'nama_mata_kuliah' => 'Pemrograman Mobile', 'sks' => 3, 'semester' => 4],
            ['kode' => 'IF403', 'nama_mata_kuliah' => 'Praktikum Basis Data', 'sks' => 2, 'semester' => 3],
            ['kode' => 'IF404', 'nama_mata_kuliah' => 'Keamanan Informasi', 'sks' => 3, 'semester' => 5],
        ];

        foreach ($daftar as $mataKuliah) {
            MataKuliah::firstOrCreate(
                ['kode' => $mataKuliah['kode']],
                $mataKuliah
            );
        }
    }
}
