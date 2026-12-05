<?php

namespace App\Http\Controllers;

use App\Models\PendaftaranMahasiswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Str;

class RegistrasiMahasiswaController extends Controller
{
    private const FIELDS = [
        1 => ['nama_lengkap', 'nik', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin'],
        2 => ['agama', 'kewarganegaraan', 'negara_asal', 'no_hp', 'alamat', 'kode_pos'],
        3 => ['asal_sekolah', 'jurusan_sekolah', 'tahun_lulus', 'nilai_rata_rata', 'program_studi', 'jenjang', 'kelas_id'],
        4 => ['minat', 'sumber_informasi', 'prestasi', 'catatan', 'foto', 'berkas', 'email', 'password', 'password_confirmation'],
    ];

    public function start(): RedirectResponse
    {
        session()->forget('registrasi_mahasiswa');
        return redirect()->route('registrasi.step', 1);
    }

    public function step(int $step): View|RedirectResponse
    {
        abort_unless($step >= 1 && $step <= 4, 404);
        if ($step > 1 && !session()->has('registrasi_mahasiswa')) {
            return redirect()->route('registrasi.step', 1);
        }

        return view('registrasi.step', [
            'step' => $step,
            'data' => session('registrasi_mahasiswa', []),
            'kelas' => \App\Models\Kelas::orderBy('nama_kelas')->get(),
        ]);
    }

    public function store(Request $request, int $step): RedirectResponse
    {
        abort_unless($step >= 1 && $step <= 4, 404);
        if ($step > 1 && !session()->has('registrasi_mahasiswa')) {
            return redirect()->route('registrasi.step', 1);
        }

        $rules = match ($step) {
            1 => [
                'nama_lengkap' => ['required', 'string', 'max:100'],
                'nik' => ['required', 'string', 'max:20', 'regex:/^[0-9]{8,20}$/', Rule::unique('pendaftaran_mahasiswa', 'nik')],
                'tempat_lahir' => ['required', 'string', 'max:100'],
                'tanggal_lahir' => ['required', 'date', 'before:today'],
                'jenis_kelamin' => ['required', Rule::in(config('pendaftaran.jenis_kelamin'))],
            ],
            2 => [
                'agama' => ['nullable', 'string', 'max:30'],
                'kewarganegaraan' => ['required', Rule::in(config('pendaftaran.kewarganegaraan'))],
                'negara_asal' => ['nullable', 'string', 'max:80'],
                'no_hp' => ['required', 'string', 'max:25'],
                'alamat' => ['required', 'string', 'max:2000'],
                'kode_pos' => ['nullable', 'string', 'max:10'],
            ],
            3 => [
                'asal_sekolah' => ['required', 'string', 'max:150'],
                'jurusan_sekolah' => ['nullable', 'string', 'max:100'],
                'tahun_lulus' => ['required', 'integer', 'min:1990', 'max:'.(now()->year + 1)],
                'nilai_rata_rata' => ['nullable', 'numeric', 'between:0,100'],
                'program_studi' => ['required', 'string', 'max:100'],
                'kelas_id' => ['required', 'exists:kelas,id'],
                'jenjang' => ['required', Rule::in(config('pendaftaran.jenjang'))],
            ],
            default => [
                'minat' => ['nullable', 'string', 'max:500'],
                'sumber_informasi' => ['nullable', 'string', 'max:100'],
                'prestasi' => ['nullable', 'string', 'max:2000'],
                'catatan' => ['nullable', 'string', 'max:2000'],
                'foto' => ['nullable', 'image', 'max:2048'],
                'berkas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'email' => ['required', 'email', 'max:100', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ],
        };

        $validated = $request->validate($rules);
        $draft = session('registrasi_mahasiswa', []);
        foreach (self::FIELDS[$step] as $field) {
            if (in_array($field, ['foto', 'berkas', 'password_confirmation'], true)) continue;
            if ($request->hasFile($field)) {
                $validated[$field] = $request->file($field)->store('pendaftaran', 'public');
            }
            if (array_key_exists($field, $validated)) $draft[$field] = $validated[$field];
        }

        if ($step < 4) {
            session(['registrasi_mahasiswa' => $draft]);
            return redirect()->route('registrasi.step', $step + 1);
        }

        foreach (['foto', 'berkas'] as $file) {
            if ($request->hasFile($file)) $draft[$file] = $request->file($file)->store('pendaftaran', 'public');
        }
        if (!empty($draft['minat']) && is_string($draft['minat'])) {
            $draft['minat'] = array_values(array_filter(array_map('trim', explode(',', $draft['minat']))));
        }

        $user = null;
        try {
            DB::transaction(function () use (&$user, $draft, $validated) {
                $user = User::create([
                    'name' => $draft['nama_lengkap'],
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                ]);

                PendaftaranMahasiswa::create(array_merge($draft, [
                    'user_id' => $user->id,
                    'nomor_pendaftaran' => 'PMB-'.now()->format('Y').'-'.Str::upper(Str::random(8)),
                    'status' => PendaftaranMahasiswa::STATUS_MENUNGGU,
                ]));
            });
        } catch (\Throwable $exception) {
            foreach (['foto', 'berkas'] as $file) {
                if (!empty($draft[$file])) Storage::disk('public')->delete($draft[$file]);
            }
            throw $exception;
        }

        session()->forget('registrasi_mahasiswa');
        $nomor = PendaftaranMahasiswa::where('user_id', $user->id)->value('nomor_pendaftaran');
        session(['registrasi_sukses' => ['nomor' => $nomor, 'email' => $validated['email']]]);
        return redirect()->route('registrasi.sukses');
    }

    public function sukses(): View|RedirectResponse
    {
        if (!session()->has('registrasi_sukses')) return redirect()->route('registrasi.start');
        return view('registrasi.sukses', ['data' => session('registrasi_sukses')]);
    }
}
