<?php

namespace App\Http\Controllers;

use App\Models\Krs;
use App\Models\MataKuliah;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class KrsController extends Controller
{
    private const SESSION_KEY = 'krs.items';

    public function index(Request $request): View
    {
        $items = $request->session()->get(self::SESSION_KEY, []);
        $tahunAkademik = config('krs.tahun_akademik');
        $semester = config('krs.semester');

        $tersimpan = Krs::with(['mataKuliah', 'verifikator'])
            ->where('user_id', $request->user()->id)
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->orderBy('id')
            ->get();

        $verifikasi = $tersimpan->first();
        $totalSks = (int) array_sum(array_column($items, 'sks'));
        $sksTersimpan = $this->sksTersimpan($request);

        return view('krs.index', [
            'mataKuliah' => MataKuliah::orderBy('semester')->orderBy('kode')->get(),
            'items' => $items,
            'totalSks' => $totalSks,
            'sksTersimpan' => $sksTersimpan,
            'totalSemester' => $totalSks + $sksTersimpan,
            'maxSks' => (int) config('krs.max_sks'),
            'tersimpan' => $tersimpan,
            'verifikasi' => $verifikasi,
            'terkunci' => $verifikasi?->status === Krs::STATUS_DISETUJUI,
            'tahunAkademik' => $tahunAkademik,
            'semester' => $semester,
        ]);
    }

    public function add(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        if ($this->terkunci($request)) {
            return back()->with('error', 'KRS sudah disetujui dan dikunci. Mata kuliah tidak bisa ditambah lagi.');
        }

        $items = $request->session()->get(self::SESSION_KEY, []);
        if (isset($items[$mataKuliah->id])) {
            return back()->with('error', "{$mataKuliah->nama_mata_kuliah} sudah ada di keranjang KRS.");
        }
        if ($this->sudahTersimpan($request, $mataKuliah)) {
            return back()->with('error', "{$mataKuliah->nama_mata_kuliah} sudah tersimpan di KRS periode ini.");
        }

        $totalSks = $this->sksTersimpan($request) + (int) array_sum(array_column($items, 'sks'));
        if ($totalSks + (int) $mataKuliah->sks > (int) config('krs.max_sks')) {
            return back()->with('error', 'Total SKS melebihi batas '.config('krs.max_sks').' SKS. Hapus mata kuliah lain terlebih dahulu.');
        }

        $items[$mataKuliah->id] = [
            'id' => $mataKuliah->id,
            'kode' => $mataKuliah->kode,
            'nama_mata_kuliah' => $mataKuliah->nama_mata_kuliah,
            'sks' => (int) $mataKuliah->sks,
        ];
        $request->session()->put(self::SESSION_KEY, $items);

        return back()->with('success', "{$mataKuliah->nama_mata_kuliah} ({$mataKuliah->sks} SKS) ditambahkan ke KRS sementara.");
    }

    public function remove(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        if ($this->terkunci($request)) {
            return back()->with('error', 'KRS sudah disetujui dan dikunci. Mata kuliah tidak bisa dihapus dari keranjang.');
        }
        $request->session()->forget(self::SESSION_KEY.'.'.$mataKuliah->id);

        return back()->with('success', "{$mataKuliah->nama_mata_kuliah} dihapus dari KRS sementara.");
    }

    public function clear(Request $request): RedirectResponse
    {
        if ($this->terkunci($request)) {
            return back()->with('error', 'KRS sudah disetujui dan dikunci. Keranjang tidak bisa dikosongkan.');
        }
        $request->session()->forget(self::SESSION_KEY);

        return back()->with('success', 'Keranjang KRS dikosongkan.');
    }

    public function store(Request $request): RedirectResponse
    {
        if ($this->terkunci($request)) {
            return back()->with('error', 'KRS sudah disetujui dan dikunci. Perubahan tidak bisa disimpan.');
        }

        $items = $request->session()->get(self::SESSION_KEY, []);
        if ($items === []) {
            return back()->with('error', 'Keranjang KRS masih kosong. Tambahkan mata kuliah terlebih dahulu.');
        }

        $ids = array_values(array_unique(array_map('intval', array_keys($items))));
        $tahunAkademik = config('krs.tahun_akademik');
        $semester = config('krs.semester');

        $result = DB::transaction(function () use ($request, $ids, $tahunAkademik, $semester): array {
            $mataKuliah = MataKuliah::query()->whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            if ($mataKuliah->count() !== count($ids)) {
                return ['error' => 'Ada mata kuliah di keranjang yang sudah tidak tersedia. Keranjang belum disimpan.'];
            }

            $sudahAda = Krs::query()
                ->where('user_id', $request->user()->id)
                ->where('tahun_akademik', $tahunAkademik)
                ->where('semester', $semester)
                ->whereIn('mata_kuliah_id', $ids)
                ->exists();
            if ($sudahAda) {
                return ['error' => 'Sebagian mata kuliah sudah tersimpan di KRS periode ini. Keranjang belum disimpan.'];
            }

            $totalSks = $this->sksTersimpan($request) + (int) $mataKuliah->sum('sks');
            if ($totalSks > (int) config('krs.max_sks')) {
                return ['error' => 'Total SKS melebihi batas '.config('krs.max_sks').' SKS. Keranjang belum disimpan.'];
            }

            foreach ($mataKuliah as $mk) {
                Krs::firstOrCreate([
                    'user_id' => $request->user()->id,
                    'mata_kuliah_id' => $mk->id,
                    'tahun_akademik' => $tahunAkademik,
                    'semester' => $semester,
                ]);
            }

            $this->krsPeriodeQuery($request)->update([
                'status' => Krs::STATUS_MENUNGGU,
                'catatan_verifikasi' => null,
                'diverifikasi_oleh' => null,
                'diverifikasi_pada' => null,
            ]);

            return ['count' => $mataKuliah->count()];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('krs.index')
            ->with('success', 'KRS berhasil disimpan ('.$result['count'].' mata kuliah). Keranjang session sudah dikosongkan.');
    }

    public function destroy(Request $request, Krs $krs): RedirectResponse
    {
        abort_unless($krs->user_id === $request->user()->id, 403);
        if ($this->terkunci($request)) {
            return back()->with('error', 'KRS sudah disetujui dan dikunci. Mata kuliah tidak bisa dihapus.');
        }
        $krs->delete();

        return back()->with('success', 'Mata kuliah dihapus dari KRS tersimpan.');
    }

    public function ajukanUlang(Request $request): RedirectResponse
    {
        if ($this->statusPeriode($request) !== Krs::STATUS_DITOLAK) {
            return back()->with('error', 'Hanya KRS berstatus ditolak yang bisa diajukan ulang.');
        }
        $this->krsPeriodeQuery($request)->update([
            'status' => Krs::STATUS_MENUNGGU,
            'catatan_verifikasi' => null,
            'diverifikasi_oleh' => null,
            'diverifikasi_pada' => null,
        ]);

        return back()->with('success', 'KRS berhasil diajukan ulang. Menunggu verifikasi admin.');
    }

    private function statusPeriode(Request $request): ?string
    {
        return $this->krsPeriodeQuery($request)->value('status');
    }

    private function terkunci(Request $request): bool
    {
        return $this->statusPeriode($request) === Krs::STATUS_DISETUJUI;
    }

    private function krsPeriodeQuery(Request $request): Builder
    {
        return Krs::query()
            ->where('user_id', $request->user()->id)
            ->where('tahun_akademik', config('krs.tahun_akademik'))
            ->where('semester', config('krs.semester'));
    }

    private function sksTersimpan(Request $request): int
    {
        return (int) Krs::query()
            ->join('mata_kuliah', 'mata_kuliah.id', '=', 'krs.mata_kuliah_id')
            ->where('krs.user_id', $request->user()->id)
            ->where('krs.tahun_akademik', config('krs.tahun_akademik'))
            ->where('krs.semester', config('krs.semester'))
            ->sum('mata_kuliah.sks');
    }

    private function sudahTersimpan(Request $request, MataKuliah $mataKuliah): bool
    {
        return Krs::query()
            ->where('user_id', $request->user()->id)
            ->where('mata_kuliah_id', $mataKuliah->id)
            ->where('tahun_akademik', config('krs.tahun_akademik'))
            ->where('semester', config('krs.semester'))
            ->exists();
    }

    public function cetak(Request $request): Response|RedirectResponse
    {
        $tahunAkademik = config('krs.tahun_akademik');
        $semester = config('krs.semester');
        $items = Krs::with('mataKuliah')
            ->where('user_id', $request->user()->id)
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            return back()->with('error', 'Belum ada KRS tersimpan untuk dicetak.');
        }

        return Pdf::loadView('exports.krs', [
            'user' => $request->user(),
            'items' => $items,
            'tahunAkademik' => $tahunAkademik,
            'semester' => $semester,
            'totalSks' => (int) $items->sum(fn (Krs $item) => $item->mataKuliah->sks),
            'printedAt' => now()->timezone('Asia/Jakarta'),
        ])->setPaper('a4', 'portrait')
            ->download('krs-'.$request->user()->id.'-'.$semester.'.pdf');
    }
}
