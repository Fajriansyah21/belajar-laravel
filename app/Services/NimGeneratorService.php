<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Mahasiswa;
use RuntimeException;

class NimGeneratorService
{
    public function generate(Kelas $kelas): string
    {
        if (blank($kelas->kode_nim)) {
            throw new RuntimeException("Kode NIM untuk kelas {$kelas->nama_kelas} belum diatur.");
        }

        $prefix = $kelas->angkatan.$kelas->kode_nim;
        $last = Mahasiswa::where('nim', 'like', $prefix.'%')->orderByDesc('nim')->value('nim');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        if ($next > 999) {
            throw new RuntimeException("Urutan NIM kelas {$kelas->nama_kelas} sudah mencapai batas 999.");
        }

        return $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
