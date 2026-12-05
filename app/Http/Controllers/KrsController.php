<?php

namespace App\Http\Controllers;

use App\Models\Krs;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use App\Models\MataKuliah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KrsController extends Controller
{
    private const SESSION_KEY = 'krs.items';

    public function index(Request $request): View
    {
        $items = $request->session()->get(self::SESSION_KEY, []);
        $tahunAkademik = config('krs.tahun_akademik');
        $semester = config('krs.semester');
        $sksTersimpan = $this->sksTersimpan($request);

        $tersimpan = Krs::with('mataKuliah')
            ->where('user_id', $request->user()->id)
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->orderBy('id')
            ->get();

        $totalSks = (int) array_sum(array_column($items, 'sks'));

        return view('krs.index', [
            'mataKuliah' => MataKuliah::orderBy('semester')->orderBy('kode')->get(),
            'items' => $items,
            'totalSks' => $totalSks,
            'sksTersimpan' => $sksTersimpan,
            'totalSemester' => $totalSks + $sksTersimpan,
            'maxSks' => (int) config('krs.max_sks'),
            'tersimpan' => $tersimpan,
            'tahunAkademik' => $tahunAkademik,
            'semester' => $semester,
        ]);
    }

    public function add(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $items = $request->session()->get(self::SESSION_KEY, []);

        if (isset($items[$mataKuliah->id])) {
            return back()->with('error', "{$mataKuliah->nama_mata_kuliah} sudah ada di keranjang KRS.");
        }

        if ($this->sudahTersimpan($request, $mataKuliah)) {
            return back()->with('error', "{$mataKuliah->nama_mata_kuliah} sudah tersimpan di KRS periode ini.");
        }

        $totalSks = $this->sksTersimpan($request)
            + (int) array_sum(array_column($items, 'sks'));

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
        $request->session()->forget(self::SESSION_KEY.'.'.$mataKuliah->id);

        return back()->with('success', "{$mataKuliah->nama_mata_kuliah} dihapus dari KRS sementara.");
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return back()->with('success', 'Keranjang KRS dikosongkan.');
    }

    public function store(Request $request): RedirectResponse
    {
        $items = $request->session()->get(self::SESSION_KEY, []);

        if ($items === []) {
            return back()->with('error', 'Keranjang KRS masih kosong. Tambahkan mata kuliah terlebih dahulu.');
        }

        $ids = array_values(array_unique(array_map('intval', array_keys($items))));
        $tahunAkademik = config('krs.tahun_akademik');
        $semester = config('krs.semester');

        $result = DB::transaction(function () use ($request, $ids, $tahunAkademik, $semester): array {
            $mataKuliah = MataKuliah::whereIn('id', $ids)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($mataKuliah->count() !== count($ids)) {
                return ['error' => 'Ada mata kuliah di keranjang yang sudah tidak tersedia. Keranjang belum disimpan.'];
            }

            $sudahAda = Krs::where('user_id', $request->user()->id)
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

            return ['count' => $mataKuliah->count()];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route('krs.index')
            ->with('success', 'KRS berhasil disimpan ('.$result['count'].' mata kuliah). Keranjang session sudah dikosongkan.');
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
        return Krs::where('user_id', $request->user()->id)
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
