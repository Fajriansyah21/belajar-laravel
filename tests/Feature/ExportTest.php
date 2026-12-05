<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $mahasiswaUser;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = collect(['menu-mahasiswa', 'menu-jadwal-kuliah', 'menu-krs'])
            ->map(fn (string $name) => Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]));

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions($permissions);

        $studentRole = Role::firstOrCreate(['name' => 'mahasiswa', 'guard_name' => 'web']);
        $studentRole->syncPermissions($permissions);

        $this->admin = User::factory()->create();
        $this->admin->assignRole($adminRole);

        $this->mahasiswaUser = User::factory()->create();
        $this->mahasiswaUser->assignRole($studentRole);
    }

    private function buatMahasiswa(): Mahasiswa
    {
        $kelas = Kelas::create([
            'nama_kelas' => 'ASE-2026',
            'angkatan' => 2026,
            'jurusan' => 'Application Software Engineering',
        ]);

        return Mahasiswa::create([
            'nim' => '20260001',
            'nama' => 'Mahasiswa Test',
            'jurusan' => 'Application Software Engineering',
            'angkatan' => 2026,
            'email' => 'mahasiswa.test@example.test',
            'kelas_id' => $kelas->id,
            'foto' => null,
        ]);
    }

    private function buatMataKuliah(): MataKuliah
    {
        return MataKuliah::create([
            'kode' => 'IF101',
            'nama_mata_kuliah' => 'Algoritma dan Pemrograman',
            'sks' => 3,
            'semester' => 1,
        ]);
    }

    private function buatJadwal(): void
    {
        $kelas = Kelas::create([
            'nama_kelas' => 'ASE-EXPORT',
            'angkatan' => 2026,
            'jurusan' => 'Application Software Engineering',
        ]);
        $mk = $this->buatMataKuliah();
        $dosen = Dosen::create([
            'nidn' => '99000001',
            'nama' => 'Dosen Test',
            'bidang_keahlian' => 'Informatika',
        ]);
        $ruangan = Ruangan::create([
            'kode_ruangan' => 'R-EXPORT',
            'nama' => 'Lab Export',
            'gedung' => 'Gedung A',
            'kapasitas' => 30,
            'is_lab' => true,
        ]);

        JadwalKuliah::create([
            'kelas_id' => $kelas->id,
            'mata_kuliah_id' => $mk->id,
            'dosen_id' => $dosen->id,
            'ruangan_id' => $ruangan->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
        ]);
    }

    public function test_admin_bisa_export_semua_mahasiswa_pdf(): void
    {
        $this->actingAs($this->admin)
            ->get(route('mahasiswa.export-pdf'))
            ->assertOk()
            ->assertDownload('data-mahasiswa.pdf')
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_bisa_export_semua_mahasiswa_excel(): void
    {
        $this->actingAs($this->admin)
            ->get(route('mahasiswa.export-excel'))
            ->assertOk()
            ->assertDownload('data-mahasiswa.xlsx');
    }

    public function test_admin_bisa_mencetak_kartu_mahasiswa(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($this->admin)
            ->get(route('mahasiswa.kartu', $mahasiswa))
            ->assertOk()
            ->assertDownload('kartu-mahasiswa-20260001.pdf')
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_bisa_mencetak_mahasiswa_dan_jadwal(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($this->admin)
            ->get(route('mahasiswa.jadwal', $mahasiswa))
            ->assertOk()
            ->assertDownload('jadwal-mahasiswa-20260001.pdf');
    }

    public function test_admin_bisa_export_jadwal_kuliah_pdf(): void
    {
        $this->buatJadwal();

        $this->actingAs($this->admin)
            ->get(route('jadwal-kuliah.export-pdf'))
            ->assertOk()
            ->assertDownload('data-jadwal-kuliah.pdf')
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_bisa_export_jadwal_kuliah_excel(): void
    {
        $this->buatJadwal();

        $this->actingAs($this->admin)
            ->get(route('jadwal-kuliah.export-excel'))
            ->assertOk()
            ->assertDownload('data-jadwal-kuliah.xlsx');
    }

    public function test_mahasiswa_bisa_mencetak_krs_sendiri(): void
    {
        $mk = $this->buatMataKuliah();

        Krs::create([
            'user_id' => $this->mahasiswaUser->id,
            'mata_kuliah_id' => $mk->id,
            'tahun_akademik' => config('krs.tahun_akademik'),
            'semester' => config('krs.semester'),
        ]);

        $this->actingAs($this->mahasiswaUser)
            ->get(route('krs.cetak'))
            ->assertOk()
            ->assertDownload('krs-'.$this->mahasiswaUser->id.'-'.config('krs.semester').'.pdf');
    }

    public function test_cetak_krs_ditolak_jika_belum_ada_data(): void
    {
        $this->actingAs($this->mahasiswaUser)
            ->get(route('krs.cetak'))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_mahasiswa_biasa_tidak_boleh_export_data_master(): void
    {
        $this->actingAs($this->mahasiswaUser)
            ->get(route('mahasiswa.export-pdf'))
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login_saat_mencetak_krs(): void
    {
        $this->get(route('krs.cetak'))->assertRedirect(route('login'));
    }
}
