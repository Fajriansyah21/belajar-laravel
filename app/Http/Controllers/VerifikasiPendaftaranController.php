<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\PendaftaranMahasiswa;
use App\Services\NimGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class VerifikasiPendaftaranController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'semua');
        $query = PendaftaranMahasiswa::with(['user', 'kelas', 'verifikator'])->latest();
        if (in_array($status, ['menunggu', 'disetujui', 'ditolak'], true)) {
            $query->where('status', $status);
        } else {
            $status = 'semua';
        }

        $jumlah = PendaftaranMahasiswa::query()
            ->selectRaw("status, count(*) as total")->groupBy('status')
            ->pluck('total', 'status');

        $pendaftaran = $query->paginate(10)->withQueryString();

        return view('pendaftaran.index', compact('pendaftaran', 'status', 'jumlah'));
    }

    public function show(PendaftaranMahasiswa $pendaftaran): View
    {
        $pendaftaran->load(['user', 'kelas', 'verifikator']);
        return view('pendaftaran.show', compact('pendaftaran'));
    }

    public function setujui(Request $request, PendaftaranMahasiswa $pendaftaran, NimGeneratorService $generator): RedirectResponse
    {
        $data = $request->validate(['catatan_verifikasi' => ['nullable', 'string', 'max:2000']]);
        $fotoBaru = null;

        try {
            DB::transaction(function () use ($pendaftaran, $generator, $data, &$fotoBaru) {
                $item = PendaftaranMahasiswa::whereKey($pendaftaran->id)->lockForUpdate()->firstOrFail();
                if ($item->status !== PendaftaranMahasiswa::STATUS_MENUNGGU) {
                    throw new RuntimeException('Pendaftaran ini sudah diverifikasi.');
                }
                if (!$item->kelas_id) {
                    throw new RuntimeException('Kelas tujuan belum dipilih pada data pendaftaran.');
                }

                $kelas = $item->kelas()->lockForUpdate()->firstOrFail();
                $nim = $generator->generate($kelas);
                $fotoMahasiswa = null;
                if ($item->foto && Storage::disk('public')->exists($item->foto)) {
                    $extension = pathinfo($item->foto, PATHINFO_EXTENSION);
                    $fotoMahasiswa = 'mahasiswa/'.uniqid('mhs_', true).'.'.$extension;
                    Storage::disk('public')->copy($item->foto, $fotoMahasiswa);
                    $fotoBaru = $fotoMahasiswa;
                }

                Mahasiswa::create([
                    'nim' => $nim,
                    'nama' => $item->nama_lengkap,
                    'jurusan' => $item->program_studi,
                    'email' => $item->user->email,
                    'angkatan' => $kelas->angkatan,
                    'kelas_id' => $kelas->id,
                    'foto' => $fotoMahasiswa,
                ]);

                $item->update([
                    'status' => PendaftaranMahasiswa::STATUS_DISETUJUI,
                    'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
                    'diverifikasi_oleh' => auth()->id(),
                    'diverifikasi_pada' => now(),
                ]);

                if ($item->user && method_exists($item->user, 'assignRole')) {
                    $item->user->assignRole('mahasiswa');
                }
            }, 3);
        } catch (\Throwable $exception) {
            if ($fotoBaru) Storage::disk('public')->delete($fotoBaru);
            return back()->withErrors(['verifikasi' => $exception->getMessage()]);
        }

        return redirect()->route('pendaftaran.show', $pendaftaran)
            ->with('success', 'Pendaftaran disetujui dan data mahasiswa berhasil dibuat.');
    }

    public function tolak(Request $request, PendaftaranMahasiswa $pendaftaran): RedirectResponse
    {
        $data = $request->validate(['catatan_verifikasi' => ['required', 'string', 'max:500']]);
        $updated = PendaftaranMahasiswa::whereKey($pendaftaran->id)
            ->where('status', PendaftaranMahasiswa::STATUS_MENUNGGU)
            ->update([
                'status' => PendaftaranMahasiswa::STATUS_DITOLAK,
                'catatan_verifikasi' => $data['catatan_verifikasi'],
                'diverifikasi_oleh' => auth()->id(),
                'diverifikasi_pada' => now(),
                'updated_at' => now(),
            ]);

        if (!$updated) {
            return back()->withErrors(['verifikasi' => 'Pendaftaran ini sudah diverifikasi.']);
        }

        return redirect()->route('pendaftaran.show', $pendaftaran)
            ->with('success', 'Pendaftaran berhasil ditolak.');
    }
}
