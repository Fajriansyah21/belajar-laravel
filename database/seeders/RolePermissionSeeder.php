<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $legacy = ['lihat-data', 'tambah-data', 'ubah-data', 'hapus-data'];
        $menus = ['menu-mahasiswa', 'menu-dosen', 'menu-mata-kuliah', 'menu-ruangan', 'menu-kelas', 'menu-jadwal-kuliah', 'menu-krs', 'menu-pendaftaran'];
        $resources = ['mahasiswa', 'dosen', 'mata-kuliah', 'ruangan', 'kelas', 'jadwal-kuliah'];
        $actions = ['view', 'create', 'edit', 'delete'];
        $resourcePermissions = [];
        foreach ($resources as $resource) {
            foreach ($actions as $action) $resourcePermissions[] = $resource.'.'.$action;
        }
        $all = array_merge($legacy, $menus, $resourcePermissions);
        foreach ($all as $permission) Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions($all);
        $studentRole = Role::firstOrCreate(['name' => 'mahasiswa', 'guard_name' => 'web']);
        $studentRole->syncPermissions(['lihat-data', 'menu-jadwal-kuliah', 'jadwal-kuliah.view', 'menu-krs']);

        $admin = User::firstOrCreate(['email' => 'admin@example.test'], ['name' => 'Administrator', 'password' => 'password']);
        $admin->syncRoles(['admin']);
        $student = User::firstOrCreate(['email' => 'mahasiswa@example.test'], ['name' => 'Mahasiswa Demo', 'password' => 'password']);
        $student->syncRoles(['mahasiswa']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
