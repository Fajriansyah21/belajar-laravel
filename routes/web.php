<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\JadwalKuliahController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KrsController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RegistrasiMahasiswaController;
use App\Http\Controllers\VerifikasiPendaftaranController;
use App\Http\Controllers\VerifikasiKrsController;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/registrasi', [RegistrasiMahasiswaController::class, 'start'])->name('registrasi.start');
    Route::get('/registrasi/step/{step}', [RegistrasiMahasiswaController::class, 'step'])->whereNumber('step')->name('registrasi.step');
    Route::post('/registrasi/step/{step}', [RegistrasiMahasiswaController::class, 'store'])->whereNumber('step')->name('registrasi.store');
    Route::get('/registrasi/sukses', [RegistrasiMahasiswaController::class, 'sukses'])->name('registrasi.sukses');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::middleware('permission:menu-mahasiswa')->group(function () {
        Route::middleware('role:admin')->group(function () {
            Route::get('mahasiswa/export/pdf', [MahasiswaController::class, 'exportPdf'])->name('mahasiswa.export-pdf');
            Route::get('mahasiswa/export/excel', [MahasiswaController::class, 'exportExcel'])->name('mahasiswa.export-excel');
            Route::get('mahasiswa/{mahasiswa}/kartu', [MahasiswaController::class, 'kartu'])->name('mahasiswa.kartu');
            Route::get('mahasiswa/{mahasiswa}/jadwal', [MahasiswaController::class, 'mahasiswaJadwal'])->name('mahasiswa.jadwal');
        });
    });
    Route::middleware('permission:menu-jadwal-kuliah')->group(function () {
        Route::middleware('role:admin')->group(function () {
            Route::get('jadwal-kuliah/export/pdf', [JadwalKuliahController::class, 'exportPdf'])->name('jadwal-kuliah.export-pdf');
            Route::get('jadwal-kuliah/export/excel', [JadwalKuliahController::class, 'exportExcel'])->name('jadwal-kuliah.export-excel');
        });
    });

    Route::middleware('permission:menu-mahasiswa')->group(function () {
        Route::resource('mahasiswa', MahasiswaController::class)->only(['index'])->middleware('permission:mahasiswa.view');
        Route::resource('mahasiswa', MahasiswaController::class)->only(['create', 'store'])->middleware('permission:mahasiswa.create');
        Route::resource('mahasiswa', MahasiswaController::class)->only(['edit', 'update'])->middleware('permission:mahasiswa.edit');
        Route::resource('mahasiswa', MahasiswaController::class)->only(['destroy'])->middleware('permission:mahasiswa.delete');
    });
    Route::middleware('permission:menu-dosen')->group(function () {
        Route::resource('dosen', DosenController::class)->only(['index'])->middleware('permission:dosen.view');
        Route::resource('dosen', DosenController::class)->only(['create', 'store'])->middleware('permission:dosen.create');
        Route::resource('dosen', DosenController::class)->only(['edit', 'update'])->middleware('permission:dosen.edit');
        Route::resource('dosen', DosenController::class)->only(['destroy'])->middleware('permission:dosen.delete');
    });
    Route::middleware('permission:menu-mata-kuliah')->group(function () {
        Route::resource('mata-kuliah', MataKuliahController::class)->only(['index'])->middleware('permission:mata-kuliah.view');
        Route::resource('mata-kuliah', MataKuliahController::class)->only(['create', 'store'])->middleware('permission:mata-kuliah.create');
        Route::resource('mata-kuliah', MataKuliahController::class)->only(['edit', 'update'])->middleware('permission:mata-kuliah.edit');
        Route::resource('mata-kuliah', MataKuliahController::class)->only(['destroy'])->middleware('permission:mata-kuliah.delete');
    });
    Route::middleware('permission:menu-ruangan')->group(function () {
        Route::resource('ruangan', RuanganController::class)->only(['index'])->middleware('permission:ruangan.view');
        Route::resource('ruangan', RuanganController::class)->only(['create', 'store'])->middleware('permission:ruangan.create');
        Route::resource('ruangan', RuanganController::class)->only(['edit', 'update'])->middleware('permission:ruangan.edit');
        Route::resource('ruangan', RuanganController::class)->only(['destroy'])->middleware('permission:ruangan.delete');
    });
    Route::middleware('permission:menu-kelas')->group(function () {
        Route::resource('kelas', KelasController::class)->only(['index'])->middleware('permission:kelas.view')->parameters(['kelas' => 'kls']);
        Route::resource('kelas', KelasController::class)->only(['create', 'store'])->middleware('permission:kelas.create')->parameters(['kelas' => 'kls']);
        Route::resource('kelas', KelasController::class)->only(['edit', 'update'])->middleware('permission:kelas.edit')->parameters(['kelas' => 'kls']);
        Route::resource('kelas', KelasController::class)->only(['destroy'])->middleware('permission:kelas.delete')->parameters(['kelas' => 'kls']);
    });
    Route::middleware('permission:menu-jadwal-kuliah')->group(function () {
        Route::resource('jadwal-kuliah', JadwalKuliahController::class)->only(['index'])->middleware('permission:jadwal-kuliah.view');
        Route::resource('jadwal-kuliah', JadwalKuliahController::class)->only(['create', 'store'])->middleware('permission:jadwal-kuliah.create');
        Route::resource('jadwal-kuliah', JadwalKuliahController::class)->only(['edit', 'update'])->middleware('permission:jadwal-kuliah.edit');
        Route::resource('jadwal-kuliah', JadwalKuliahController::class)->only(['destroy'])->middleware('permission:jadwal-kuliah.delete');
    });

    Route::middleware('permission:menu-krs')->group(function () {
        Route::get('krs', [KrsController::class, 'index'])->name('krs.index');
        Route::get('krs/cetak', [KrsController::class, 'cetak'])->name('krs.cetak');
        Route::post('krs', [KrsController::class, 'store'])->name('krs.store');
        Route::delete('krs', [KrsController::class, 'clear'])->name('krs.clear');
        Route::post('krs/ajukan-ulang', [KrsController::class, 'ajukanUlang'])->name('krs.ajukan-ulang');
        Route::delete('krs/tersimpan/{krs}', [KrsController::class, 'destroy'])->name('krs.destroy');
        Route::post('krs/{mataKuliah}', [KrsController::class, 'add'])->name('krs.add');
        Route::delete('krs/{mataKuliah}', [KrsController::class, 'remove'])->name('krs.remove');
    });

    Route::middleware(['role:admin', 'permission:menu-pendaftaran'])->group(function () {
        Route::get('/pendaftaran', [VerifikasiPendaftaranController::class, 'index'])->name('pendaftaran.index');
        Route::get('/pendaftaran/{pendaftaran}', [VerifikasiPendaftaranController::class, 'show'])->name('pendaftaran.show');
        Route::post('/pendaftaran/{pendaftaran}/setujui', [VerifikasiPendaftaranController::class, 'setujui'])->name('pendaftaran.setujui');
        Route::post('/pendaftaran/{pendaftaran}/tolak', [VerifikasiPendaftaranController::class, 'tolak'])->name('pendaftaran.tolak');
    });

    Route::middleware('role:admin')->group(function () {
        Route::resource('role', RoleController::class)->except('show');
        Route::resource('pengguna', UserController::class)->except('show');

        Route::middleware('permission:menu-verifikasi-krs')->group(function () {
            Route::get('krs/verifikasi', [VerifikasiKrsController::class, 'index'])->name('krs.verifikasi.index');
            Route::get('krs/verifikasi/{user}', [VerifikasiKrsController::class, 'show'])->name('krs.verifikasi.show');
            Route::post('krs/verifikasi/{user}/setujui', [VerifikasiKrsController::class, 'setujui'])->name('krs.verifikasi.setujui');
            Route::post('krs/verifikasi/{user}/tolak', [VerifikasiKrsController::class, 'tolak'])->name('krs.verifikasi.tolak');
        });
    });
});
