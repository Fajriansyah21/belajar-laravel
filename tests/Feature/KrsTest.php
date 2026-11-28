<?php

namespace Tests\Feature;

use App\Models\Krs;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KrsTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $permission = Permission::firstOrCreate([
            'name' => 'menu-krs',
            'guard_name' => 'web',
        ]);

        $role = Role::firstOrCreate([
            'name' => 'mahasiswa',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $this->mahasiswa = User::factory()->create();
        $this->mahasiswa->assignRole($role);
    }

    private function buatMataKuliah(string $kode, string $nama, int $sks, int $semester = 1): MataKuliah
    {
        return MataKuliah::create([
            'kode' => $kode,
            'nama_mata_kuliah' => $nama,
            'sks' => $sks,
            'semester' => $semester,
        ]);
    }

    public function test_mahasiswa_bisa_menambah_mata_kuliah_ke_session(): void
    {
        $mk = $this->buatMataKuliah('IF101', 'Algoritma dan Pemrograman', 3);

        $this->actingAs($this->mahasiswa)
            ->post(route('krs.add', $mk))
            ->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionHas('krs.items.'.$mk->id.'.sks', 3);
    }

    public function test_mata_kuliah_yang_sama_tidak_bisa_ditambahkan_dua_kali(): void
    {
        $mk = $this->buatMataKuliah('IF102', 'Dasar Sistem Komputer', 2);

        $this->actingAs($this->mahasiswa)->post(route('krs.add', $mk));
        $this->actingAs($this->mahasiswa)
            ->post(route('krs.add', $mk))
            ->assertSessionHas('error');

        $this->assertCount(1, session('krs.items'));
    }

    public function test_total_sks_tidak_boleh_melebihi_batas_dan_session_tetap(): void
    {
        config(['krs.max_sks' => 4]);
        $existing = $this->buatMataKuliah('IF103', 'Matematika Diskrit', 3);
        $candidate = $this->buatMataKuliah('IF104', 'Praktikum', 2);
        $items = [
            $existing->id => [
                'id' => $existing->id,
                'kode' => $existing->kode,
                'nama_mata_kuliah' => $existing->nama_mata_kuliah,
                'sks' => 3,
            ],
        ];

        $this->actingAs($this->mahasiswa)
            ->withSession(['krs.items' => $items])
            ->post(route('krs.add', $candidate))
            ->assertSessionHas('error')
            ->assertSessionHas('krs.items', $items);
    }

    public function test_batas_sks_menghitung_yang_sudah_tersimpan(): void
    {
        config(['krs.max_sks' => 5]);
        $saved = $this->buatMataKuliah('IF105', 'Kalkulus', 3);

        Krs::create([
            'user_id' => $this->mahasiswa->id,
            'mata_kuliah_id' => $saved->id,
            'tahun_akademik' => config('krs.tahun_akademik'),
            'semester' => config('krs.semester'),
        ]);

        $candidate = $this->buatMataKuliah('IF106', 'Fisika Dasar', 3);

        $this->actingAs($this->mahasiswa)
            ->post(route('krs.add', $candidate))
            ->assertSessionHas('error')
            ->assertSessionMissing('krs.items');
    }

    public function test_hapus_satu_item_dan_kosongkan_keranjang(): void
    {
        $first = $this->buatMataKuliah('IF201', 'Struktur Data', 3, 2);
        $second = $this->buatMataKuliah('IF202', 'Pemrograman Web', 3, 2);

        $this->actingAs($this->mahasiswa)->post(route('krs.add', $first));
        $this->actingAs($this->mahasiswa)->post(route('krs.add', $second));

        $this->actingAs($this->mahasiswa)
            ->delete(route('krs.remove', $first))
            ->assertSessionHas('success')
            ->assertSessionMissing('krs.items.'.$first->id);

        $this->actingAs($this->mahasiswa)
            ->delete(route('krs.clear'))
            ->assertSessionHas('success')
            ->assertSessionMissing('krs.items');
    }

    public function test_simpan_krs_memindahkan_session_ke_database(): void
    {
        $mk = $this->buatMataKuliah('IF203', 'Basis Data', 3, 2);
        $this->actingAs($this->mahasiswa)->post(route('krs.add', $mk));

        $this->actingAs($this->mahasiswa)
            ->post(route('krs.store'))
            ->assertRedirect(route('krs.index'))
            ->assertSessionHas('success')
            ->assertSessionMissing('krs.items');

        $this->assertDatabaseHas('krs', [
            'user_id' => $this->mahasiswa->id,
            'mata_kuliah_id' => $mk->id,
            'tahun_akademik' => config('krs.tahun_akademik'),
            'semester' => config('krs.semester'),
        ]);
    }

    public function test_simpan_krs_ditolak_jika_keranjang_kosong(): void
    {
        $this->actingAs($this->mahasiswa)
            ->post(route('krs.store'))
            ->assertSessionHas('error')
            ->assertSessionMissing('krs.items');

        $this->assertDatabaseCount('krs', 0);
    }

    public function test_mata_kuliah_yang_sudah_tersimpan_tidak_bisa_ditambahkan_lagi(): void
    {
        $mk = $this->buatMataKuliah('IF204', 'Pemrograman Mobile', 3, 4);

        Krs::create([
            'user_id' => $this->mahasiswa->id,
            'mata_kuliah_id' => $mk->id,
            'tahun_akademik' => config('krs.tahun_akademik'),
            'semester' => config('krs.semester'),
        ]);

        $this->actingAs($this->mahasiswa)
            ->post(route('krs.add', $mk))
            ->assertSessionHas('error')
            ->assertSessionMissing('krs.items');
    }

    public function test_halaman_krs_menampilkan_keranjang_dan_krs_tersimpan(): void
    {
        $mk = $this->buatMataKuliah('IF205', 'Keamanan Informasi', 3, 5);

        $this->actingAs($this->mahasiswa)
            ->withSession(['krs.items' => [
                $mk->id => [
                    'id' => $mk->id,
                    'kode' => $mk->kode,
                    'nama_mata_kuliah' => $mk->nama_mata_kuliah,
                    'sks' => 3,
                ],
            ]])
            ->get(route('krs.index'))
            ->assertOk()
            ->assertSee('Keranjang KRS (Session)')
            ->assertSee('IF205')
            ->assertSee('Keamanan Informasi');

        Krs::create([
            'user_id' => $this->mahasiswa->id,
            'mata_kuliah_id' => $mk->id,
            'tahun_akademik' => config('krs.tahun_akademik'),
            'semester' => config('krs.semester'),
        ]);

        $this->actingAs($this->mahasiswa)
            ->get(route('krs.index'))
            ->assertOk()
            ->assertSee('KRS Tersimpan')
            ->assertSee('Keamanan Informasi');
    }
}
