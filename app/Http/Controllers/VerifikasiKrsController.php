<?php

namespace App\Http\Controllers;

use App\Models\Krs;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VerifikasiKrsController extends Controller
{
    private const PER_PAGE = 10;

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $validStatus = in_array($status, [Krs::STATUS_MENUNGGU, Krs::STATUS_DISETUJUI, Krs::STATUS_DITOLAK], true);
        $tahunAkademik = config('krs.tahun_akademik');
        $semester = config('krs.semester');

        $daftar = Krs::query()
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->when($validStatus, fn (Builder $query) => $query->where('status', $status))
            ->select('user_id')
            ->groupBy('user_id')
            ->orderBy('user_id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $krsPerMahasiswa = Krs::with(['user', 'mataKuliah', 'verifikator'])
            ->whereIn('user_id', $daftar->pluck('user_id')->all())
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->orderBy('id')
            ->get()
            ->groupBy('user_id');

        return view('krs.verifikasi.index', [
            'daftar' => $daftar,
            'krsPerMahasiswa' => $krsPerMahasiswa,
            'status' => $validStatus ? $status : null,
            'jumlahPerStatus' => [
                Krs::STATUS_MENUNGGU => $this->jumlahMahasiswa($tahunAkademik, $semester, Krs::STATUS_MENUNGGU),
                Krs::STATUS_DISETUJUI => $this->jumlahMahasiswa($tahunAkademik, $semester, Krs::STATUS_DISETUJUI),
                Krs::STATUS_DITOLAK => $this->jumlahMahasiswa($tahunAkademik, $semester, Krs::STATUS_DITOLAK),
            ],
            'tahunAkademik' => $tahunAkademik,
            'semester' => $semester,
        ]);
    }

    public function show(User $user): View|RedirectResponse
    {
        $items = $this->krsPeriode($user);
        if ($items->isEmpty()) {
            return redirect()->route('krs.verifikasi.index')
                ->with('error', 'Mahasiswa ini belum menyimpan KRS untuk periode berjalan.');
        }

        return view('krs.verifikasi.show', [
            'mahasiswa' => $user,
            'items' => $items,
            'verifikasi' => $items->first(),
            'totalSks' => (int) $items->sum(fn (Krs $item) => $item->mataKuliah->sks),
            'tahunAkademik' => config('krs.tahun_akademik'),
            'semester' => config('krs.semester'),
        ]);
    }

    public function setujui(Request $request, User $user): RedirectResponse
    {
        $items = $this->krsPeriode($user);
        if ($items->isEmpty()) {
            return redirect()->route('krs.verifikasi.index')
                ->with('error', 'Mahasiswa ini belum menyimpan KRS untuk periode berjalan.');
        }
        if ($items->first()->status !== Krs::STATUS_MENUNGGU) {
            return redirect()->route('krs.verifikasi.show', $user)
                ->with('error', 'KRS ini sudah diverifikasi sebelumnya.');
        }

        $validated = $request->validate([
            'catatan_verifikasi' => ['nullable', 'string', 'max:500'],
        ], ['catatan_verifikasi.max' => 'Catatan verifikasi maksimal 500 karakter.']);

        DB::transaction(function () use ($request, $user, $validated): void {
            $this->krsPeriodeQuery($user)->update([
                'status' => Krs::STATUS_DISETUJUI,
                'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_pada' => now(),
            ]);
        });

        return redirect()->route('krs.verifikasi.show', $user)
            ->with('success', "KRS {$user->name} disetujui dan dikunci.");
    }

    public function tolak(Request $request, User $user): RedirectResponse
    {
        $items = $this->krsPeriode($user);
        if ($items->isEmpty()) {
            return redirect()->route('krs.verifikasi.index')
                ->with('error', 'Mahasiswa ini belum menyimpan KRS untuk periode berjalan.');
        }
        if ($items->first()->status !== Krs::STATUS_MENUNGGU) {
            return redirect()->route('krs.verifikasi.show', $user)
                ->with('error', 'KRS ini sudah diverifikasi sebelumnya.');
        }

        $validated = $request->validate([
            'catatan_verifikasi' => ['required', 'string', 'max:500'],
        ], [
            'catatan_verifikasi.required' => 'Alasan penolakan wajib diisi.',
            'catatan_verifikasi.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        DB::transaction(function () use ($request, $user, $validated): void {
            $this->krsPeriodeQuery($user)->update([
                'status' => Krs::STATUS_DITOLAK,
                'catatan_verifikasi' => $validated['catatan_verifikasi'],
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_pada' => now(),
            ]);
        });

        return redirect()->route('krs.verifikasi.show', $user)
            ->with('success', "KRS {$user->name} ditolak.");
    }

    private function krsPeriode(User $user): Collection
    {
        return $this->krsPeriodeQuery($user)
            ->with(['user', 'mataKuliah', 'verifikator'])
            ->orderBy('id')
            ->get();
    }

    private function krsPeriodeQuery(User $user): Builder
    {
        return Krs::query()
            ->where('user_id', $user->id)
            ->where('tahun_akademik', config('krs.tahun_akademik'))
            ->where('semester', config('krs.semester'));
    }

    private function jumlahMahasiswa(string $tahunAkademik, string $semester, string $status): int
    {
        return Krs::query()
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->where('status', $status)
            ->distinct()
            ->count('user_id');
    }
}
