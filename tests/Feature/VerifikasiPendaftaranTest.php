<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\PendaftaranMahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifikasiPendaftaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Spatie\Permission\Models\Role::firstOrCreate(['name'=>'admin','guard_name'=>'web']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name'=>'mahasiswa','guard_name'=>'web']);
        \Spatie\Permission\Models\Permission::firstOrCreate(['name'=>'menu-pendaftaran','guard_name'=>'web']);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        $user->givePermissionTo('menu-pendaftaran');
        return $user;
    }

    private function pendaftar(array $overrides = []): PendaftaranMahasiswa
    {
        $user = User::factory()->create();
        $kelas = Kelas::firstOrCreate(['nama_kelas'=>'ase11'], ['kode_nim'=>'1','angkatan'=>2026,'jurusan'=>'Informatika']);
        return PendaftaranMahasiswa::create(array_merge([
            'user_id'=>$user->id,'kelas_id'=>$kelas->id,'nomor_pendaftaran'=>'PMB-2026-ABC12345',
            'nama_lengkap'=>'Budi Santoso','nik'=>'3201010101010001','tempat_lahir'=>'Bandung',
            'tanggal_lahir'=>'2005-01-01','jenis_kelamin'=>'Laki-laki','no_hp'=>'08123456789',
            'alamat'=>'Bandung','asal_sekolah'=>'SMA Negeri 1','tahun_lulus'=>2024,
            'program_studi'=>'Application Software Engineering','jenjang'=>'D3','status'=>'menunggu',
        ],$overrides));
    }

    public function test_admin_can_view_registration_list_and_detail(): void
    {
        $admin=$this->admin(); $item=$this->pendaftar();
        $this->actingAs($admin)->get(route('pendaftaran.index'))->assertOk()->assertSee($item->nomor_pendaftaran);
        $this->actingAs($admin)->get(route('pendaftaran.show',$item))->assertOk()->assertSee('Budi Santoso');
    }

    public function test_admin_can_approve_and_student_record_is_created_with_generated_nim(): void
    {
        $admin=$this->admin(); $item=$this->pendaftar();
        $this->actingAs($admin)->post(route('pendaftaran.setujui',$item),['catatan_verifikasi'=>'Dokumen lengkap'])->assertRedirect();
        $this->assertDatabaseHas('mahasiswa',['nim'=>'20261001','nama'=>'Budi Santoso','kelas_id'=>$item->kelas_id]);
        $this->assertDatabaseHas('pendaftaran_mahasiswa',['id'=>$item->id,'status'=>'disetujui','diverifikasi_oleh'=>$admin->id]);
    }

    public function test_admin_must_provide_reason_to_reject(): void
    {
        $admin=$this->admin(); $item=$this->pendaftar();
        $this->actingAs($admin)->post(route('pendaftaran.tolak',$item),[])->assertSessionHasErrors('catatan_verifikasi');
        $this->assertDatabaseHas('pendaftaran_mahasiswa',['id'=>$item->id,'status'=>'menunggu']);
    }

    public function test_admin_can_reject_with_reason(): void
    {
        $admin=$this->admin(); $item=$this->pendaftar();
        $this->actingAs($admin)->post(route('pendaftaran.tolak',$item),['catatan_verifikasi'=>'Berkas tidak terbaca'])->assertRedirect();
        $this->assertDatabaseHas('pendaftaran_mahasiswa',['id'=>$item->id,'status'=>'ditolak','catatan_verifikasi'=>'Berkas tidak terbaca']);
    }

    public function test_student_cannot_access_registration_verification(): void
    {
        $student=User::factory()->create(); $student->assignRole('mahasiswa'); $item=$this->pendaftar();
        $this->actingAs($student)->get(route('pendaftaran.index'))->assertForbidden();
        $this->actingAs($student)->get(route('pendaftaran.show',$item))->assertForbidden();
    }

    public function test_registration_form_starts_at_first_step(): void
    {
        $this->get(route('registrasi.start'))->assertRedirect(route('registrasi.step', 1));
        $this->get(route('registrasi.step', 1))->assertOk()->assertSee('Pendaftaran Mahasiswa Baru');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $item=$this->pendaftar();
        $this->get(route('pendaftaran.index'))->assertRedirect(route('login'));
        $this->get(route('pendaftaran.show',$item))->assertRedirect(route('login'));
    }
    public function test_status_filter_only_shows_matching_applications(): void
    {
        $admin = $this->admin();
        $waiting = $this->pendaftar();
        $otherUser = User::factory()->create();
        $approved = PendaftaranMahasiswa::create([
            'user_id' => $otherUser->id,
            'kelas_id' => $waiting->kelas_id,
            'nomor_pendaftaran' => 'PMB-2026-APPROVED',
            'nama_lengkap' => 'Dewi Anggraini',
            'nik' => '3201010101010003',
            'tempat_lahir' => 'Purwakarta',
            'tanggal_lahir' => '2005-02-02',
            'jenis_kelamin' => 'Perempuan',
            'no_hp' => '081234567890',
            'alamat' => 'Purwakarta',
            'asal_sekolah' => 'SMA Negeri 2',
            'tahun_lulus' => 2024,
            'program_studi' => 'Application Software Engineering',
            'jenjang' => 'D3',
            'status' => 'disetujui',
        ]);

        $this->actingAs($admin)->get(route('pendaftaran.index', ['status' => 'menunggu']))
            ->assertOk()->assertSee($waiting->nomor_pendaftaran)->assertDontSee($approved->nomor_pendaftaran);
    }

    public function test_application_cannot_be_approved_twice(): void
    {
        $admin = $this->admin();
        $item = $this->pendaftar();

        $this->actingAs($admin)->post(route('pendaftaran.setujui', $item))->assertRedirect();
        $this->actingAs($admin)->post(route('pendaftaran.setujui', $item))->assertSessionHasErrors('verifikasi');
        $this->assertDatabaseCount('mahasiswa', 1);
    }

    public function test_application_without_class_cannot_be_approved(): void
    {
        $admin = $this->admin();
        $item = $this->pendaftar(['kelas_id' => null]);

        $this->actingAs($admin)->post(route('pendaftaran.setujui', $item))->assertSessionHasErrors('verifikasi');
        $this->assertDatabaseHas('pendaftaran_mahasiswa', ['id' => $item->id, 'status' => 'menunggu']);
        $this->assertDatabaseCount('mahasiswa', 0);
    }

    public function test_rejection_reason_cannot_exceed_500_characters(): void
    {
        $admin = $this->admin();
        $item = $this->pendaftar();

        $this->actingAs($admin)->post(route('pendaftaran.tolak', $item), [
            'catatan_verifikasi' => str_repeat('x', 501),
        ])->assertSessionHasErrors('catatan_verifikasi');
        $this->assertDatabaseHas('pendaftaran_mahasiswa', ['id' => $item->id, 'status' => 'menunggu']);
    }

    public function test_approved_application_cannot_be_rejected_afterward(): void
    {
        $admin = $this->admin();
        $item = $this->pendaftar();

        $this->actingAs($admin)->post(route('pendaftaran.setujui', $item))->assertRedirect();
        $this->actingAs($admin)->post(route('pendaftaran.tolak', $item), [
            'catatan_verifikasi' => 'Tidak jadi diterima',
        ])->assertSessionHasErrors('verifikasi');
        $this->assertDatabaseHas('pendaftaran_mahasiswa', ['id' => $item->id, 'status' => 'disetujui']);
    }

}
