<?php

namespace Tests\Feature;

use App\Models\Krs;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class VerifikasiKrsTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $menuKrs = Permission::firstOrCreate(['name' => 'menu-krs', 'guard_name' => 'web']);
        $menuVerifikasi = Permission::firstOrCreate(['name' => 'menu-verifikasi-krs', 'guard_name' => 'web']);

        $roleMahasiswa = Role::firstOrCreate(['name' => 'mahasiswa', 'guard_name' => 'web']);
        $roleMahasiswa->syncPermissions([$menuKrs]);
        $roleAdmin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $roleAdmin->syncPermissions([$menuKrs, $menuVerifikasi]);

        $this->mahasiswa = User::factory()->create();
        $this->mahasiswa->assignRole($roleMahasiswa);
        $this->admin = User::factory()->create();
        $this->admin->assignRole($roleAdmin);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function buatMataKuliah(string $kode, int $sks = 3): MataKuliah
    {
        return MataKuliah::create([
            'kode' => $kode,
            'nama_mata_kuliah' => 'Mata Kuliah '.$kode,
            'sks' => $sks,
            'semester' => 1,
        ]);
    }

    private function simpanKrs(User $user, array $mataKuliah, string $status = Krs::STATUS_MENUNGGU): void
    {
        foreach ($mataKuliah as $mk) {
            Krs::create([
                'user_id' => $user->id,
                'mata_kuliah_id' => $mk->id,
                'tahun_akademik' => config('krs.tahun_akademik'),
                'semester' => config('krs.semester'),
                'status' => $status,
            ]);
        }
    }

    public function test_admin_bisa_melihat_daftar_krs_mahasiswa(): void
    {
        $this->simpanKrs($this->mahasiswa, [$this->buatMataKuliah('IF101'), $this->buatMataKuliah('IF102', 2)]);

        $this->actingAs($this->admin)->get(route('krs.verifikasi.index'))
            ->assertOk()->assertSee($this->mahasiswa->name)->assertSee('5 SKS');
    }

    public function test_daftar_bisa_disaring_berdasarkan_status(): void
    {
        $ditolak = User::factory()->create();
        $ditolak->assignRole(Role::findByName('mahasiswa'));
        $this->simpanKrs($this->mahasiswa, [$this->buatMataKuliah('IF103')], Krs::STATUS_MENUNGGU);
        $this->simpanKrs($ditolak, [$this->buatMataKuliah('IF104')], Krs::STATUS_DITOLAK);

        $this->actingAs($this->admin)->get(route('krs.verifikasi.index', ['status' => 'ditolak']))
            ->assertOk()->assertSee($ditolak->name)->assertDontSee($this->mahasiswa->name);
    }

    public function test_admin_bisa_melihat_detail_krs(): void
    {
        $mk = $this->buatMataKuliah('IF105');
        $this->simpanKrs($this->mahasiswa, [$mk]);

        $this->actingAs($this->admin)->get(route('krs.verifikasi.show', $this->mahasiswa))
            ->assertOk()->assertSee($mk->kode)->assertSee($mk->nama_mata_kuliah)->assertSee('3');
    }

    public function test_admin_bisa_menyetujui_krs_dan_semua_baris_terkunci(): void
    {
        $first = $this->buatMataKuliah('IF106');
        $second = $this->buatMataKuliah('IF107');
        $this->simpanKrs($this->mahasiswa, [$first, $second]);

        $this->actingAs($this->admin)->post(route('krs.verifikasi.setujui', $this->mahasiswa), [
            'catatan_verifikasi' => 'KRS sesuai.',
        ])->assertRedirect(route('krs.verifikasi.show', $this->mahasiswa));

        $this->assertDatabaseCount('krs', 2);
        $this->assertDatabaseHas('krs', [
            'user_id' => $this->mahasiswa->id,
            'status' => Krs::STATUS_DISETUJUI,
            'catatan_verifikasi' => 'KRS sesuai.',
            'diverifikasi_oleh' => $this->admin->id,
        ]);
        $this->assertNotNull(Krs::first()->diverifikasi_pada);
    }

    public function test_krs_tidak_bisa_disetujui_dua_kali(): void
    {
        $this->simpanKrs($this->mahasiswa, [$this->buatMataKuliah('IF108')], Krs::STATUS_DISETUJUI);

        $this->actingAs($this->admin)->post(route('krs.verifikasi.setujui', $this->mahasiswa))
            ->assertSessionHas('error');
    }

    public function test_menolak_krs_wajib_menyertakan_alasan(): void
    {
        $this->simpanKrs($this->mahasiswa, [$this->buatMataKuliah('IF109')]);

        $this->actingAs($this->admin)->post(route('krs.verifikasi.tolak', $this->mahasiswa), [
            'catatan_verifikasi' => '',
        ])->assertSessionHasErrors('catatan_verifikasi');

        $this->assertDatabaseHas('krs', ['user_id' => $this->mahasiswa->id, 'status' => Krs::STATUS_MENUNGGU]);
    }

    public function test_menolak_krs_menyimpan_status_alasan_dan_verifikator(): void
    {
        $this->simpanKrs($this->mahasiswa, [$this->buatMataKuliah('IF110'), $this->buatMataKuliah('IF111')]);

        $this->actingAs($this->admin)->post(route('krs.verifikasi.tolak', $this->mahasiswa), [
            'catatan_verifikasi' => 'Perbaiki bentrok jadwal.',
        ])->assertRedirect(route('krs.verifikasi.show', $this->mahasiswa));

        $this->assertSame(2, Krs::where('user_id', $this->mahasiswa->id)->where('status', Krs::STATUS_DITOLAK)->count());
        $this->assertDatabaseHas('krs', [
            'user_id' => $this->mahasiswa->id,
            'catatan_verifikasi' => 'Perbaiki bentrok jadwal.',
            'diverifikasi_oleh' => $this->admin->id,
        ]);
    }

    public function test_setujui_gagal_jika_mahasiswa_belum_punya_krs(): void
    {
        $this->actingAs($this->admin)->post(route('krs.verifikasi.setujui', $this->mahasiswa))
            ->assertRedirect(route('krs.verifikasi.index'))->assertSessionHas('error');
        $this->assertDatabaseCount('krs', 0);
    }

    public function test_mahasiswa_bisa_menghapus_mata_kuliah_dari_krs_tersimpan(): void
    {
        $mk = $this->buatMataKuliah('IF112');
        $this->simpanKrs($this->mahasiswa, [$mk]);
        $krs = Krs::first();

        $this->actingAs($this->mahasiswa)->delete(route('krs.destroy', $krs))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('krs', ['id' => $krs->id]);
    }

    public function test_mahasiswa_tidak_bisa_menghapus_krs_milik_orang_lain(): void
    {
        $other = User::factory()->create();
        $other->assignRole(Role::findByName('mahasiswa'));
        $this->simpanKrs($other, [$this->buatMataKuliah('IF113')]);

        $this->actingAs($this->mahasiswa)->delete(route('krs.destroy', Krs::first()))
            ->assertForbidden();
    }

    public function test_krs_yang_disetujui_tidak_bisa_diubah_mahasiswa(): void
    {
        $mk = $this->buatMataKuliah('IF114');
        $this->simpanKrs($this->mahasiswa, [$mk], Krs::STATUS_DISETUJUI);
        $krs = Krs::first();

        $this->actingAs($this->mahasiswa)->post(route('krs.add', $this->buatMataKuliah('IF115')))->assertSessionHas('error');
        $this->actingAs($this->mahasiswa)->post(route('krs.store'))->assertSessionHas('error');
        $this->actingAs($this->mahasiswa)->delete(route('krs.clear'))->assertSessionHas('error');
        $this->actingAs($this->mahasiswa)->delete(route('krs.remove', $mk))->assertSessionHas('error');
        $this->actingAs($this->mahasiswa)->delete(route('krs.destroy', $krs))->assertSessionHas('error');

        $this->assertDatabaseHas('krs', ['id' => $krs->id, 'status' => Krs::STATUS_DISETUJUI]);
        $this->assertDatabaseCount('krs', 1);
    }

    public function test_krs_ditolak_bisa_diajukan_ulang(): void
    {
        $this->simpanKrs($this->mahasiswa, [$this->buatMataKuliah('IF116')], Krs::STATUS_DITOLAK);
        Krs::query()->update(['catatan_verifikasi' => 'Perbaiki.','diverifikasi_oleh' => $this->admin->id,'diverifikasi_pada' => now()]);

        $this->actingAs($this->mahasiswa)->post(route('krs.ajukan-ulang'))
            ->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('krs', [
            'user_id' => $this->mahasiswa->id,
            'status' => Krs::STATUS_MENUNGGU,
            'catatan_verifikasi' => null,
            'diverifikasi_oleh' => null,
            'diverifikasi_pada' => null,
        ]);
    }

    public function test_simpan_ulang_setelah_ditolak_mengembalikan_status_menunggu(): void
    {
        $existing = $this->buatMataKuliah('IF117');
        $new = $this->buatMataKuliah('IF118');
        $this->simpanKrs($this->mahasiswa, [$existing], Krs::STATUS_DITOLAK);

        $session = [$new->id => ['id' => $new->id, 'kode' => $new->kode, 'nama_mata_kuliah' => $new->nama_mata_kuliah, 'sks' => $new->sks]];
        $this->actingAs($this->mahasiswa)->withSession(['krs.items' => $session])->post(route('krs.store'))
            ->assertRedirect(route('krs.index'))->assertSessionHas('success');

        $this->assertSame(2, Krs::where('user_id', $this->mahasiswa->id)->count());
        $this->assertSame(2, Krs::where('user_id', $this->mahasiswa->id)->where('status', Krs::STATUS_MENUNGGU)->count());
    }

    public function test_mahasiswa_tidak_boleh_mengakses_verifikasi_krs(): void
    {
        $this->actingAs($this->mahasiswa)->get(route('krs.verifikasi.index'))->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('krs.verifikasi.index'))->assertRedirect(route('login'));
    }
}
