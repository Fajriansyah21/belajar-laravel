<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Mahasiswa;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\JadwalKuliah;
use App\Exports\GenericTableExport;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    public function index(): View
    {
        $mahasiswa = Mahasiswa::with('kelas')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('mahasiswa.index', compact('mahasiswa'));
    }

    public function create(): View
    {
        $kelas = Kelas::all();

        return view('mahasiswa.create', compact('kelas'));
    }

    public function store(
        Request $request,
        ImageUploadService $imageUploadService
    ): RedirectResponse {
        $validated = $request->validate([
            'nim' => [
                'required',
                'string',
                'max:20',
                Rule::unique('mahasiswa', 'nim'),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'jurusan' => ['required', 'string', 'max:100'],
            'angkatan' => ['required', 'integer', 'min:1900', 'max:2200'],
            'email' => ['nullable', 'email', 'max:100'],
            'kelas_id' => ['nullable', 'exists:kelas,id'],
            'foto' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ]);

        unset($validated['foto']);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $imageUploadService->store(
                $request->file('foto')
            );
        }

        Mahasiswa::create($validated);

        return redirect()
            ->route('mahasiswa.index')
            ->with('success', 'Data mahasiswa berhasil ditambahkan.');
    }

    public function edit(Mahasiswa $mahasiswa): View
    {
        $kelas = Kelas::all();

        return view('mahasiswa.edit', compact('mahasiswa', 'kelas'));
    }

    public function update(
        Request $request,
        Mahasiswa $mahasiswa,
        ImageUploadService $imageUploadService
    ): RedirectResponse {
        $validated = $request->validate([
            'nim' => [
                'required',
                'string',
                'max:20',
                Rule::unique('mahasiswa', 'nim')->ignore($mahasiswa->id),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'jurusan' => ['required', 'string', 'max:100'],
            'angkatan' => ['required', 'integer', 'min:1900', 'max:2200'],
            'email' => ['nullable', 'email', 'max:100'],
            'kelas_id' => ['nullable', 'exists:kelas,id'],
            'foto' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ]);

        unset($validated['foto']);

        DB::transaction(function () use (
            $request,
            $mahasiswa,
            $validated,
            $imageUploadService
        ) {
            if ($request->hasFile('foto')) {
                $fotoLama = $mahasiswa->foto;

                $fotoBaru = $imageUploadService->store(
                    $request->file('foto')
                );

                $validated['foto'] = $fotoBaru;
                $mahasiswa->update($validated);

                DB::afterCommit(
                    fn () => $imageUploadService->delete($fotoLama)
                );
            } else {
                $mahasiswa->update($validated);
            }
        });

        return redirect()
            ->route('mahasiswa.index')
            ->with('success', 'Data mahasiswa berhasil diubah.');
    }

    public function destroy(
        Mahasiswa $mahasiswa,
        ImageUploadService $imageUploadService
    ): RedirectResponse {
        $fotoLama = $mahasiswa->foto;

        DB::transaction(function () use ($mahasiswa) {
            $mahasiswa->delete();
        });

        $imageUploadService->delete($fotoLama);

        return redirect()
            ->route('mahasiswa.index')
            ->with('success', 'Data mahasiswa berhasil dihapus.');
    }

    private const EXPORT_HEADINGS = ['No', 'NIM', 'Nama', 'Jurusan', 'Angkatan', 'Email', 'Kelas'];

    public function exportPdf(): Response
    {
        $mahasiswa = Mahasiswa::with('kelas')->orderBy('id')->get();

        return Pdf::loadView('exports.table', [
            'title' => 'Data Mahasiswa',
            'subtitle' => $mahasiswa->count().' mahasiswa',
            'headings' => self::EXPORT_HEADINGS,
            'rows' => $this->mahasiswaRows($mahasiswa),
            'printedBy' => auth()->user()->name,
        ])->setPaper('a4', 'landscape')->download('data-mahasiswa.pdf');
    }

    public function exportExcel(): Response
    {
        $mahasiswa = Mahasiswa::with('kelas')->orderBy('id')->get();

        return Excel::download(
            new GenericTableExport(self::EXPORT_HEADINGS, $this->mahasiswaRows($mahasiswa)),
            'data-mahasiswa.xlsx'
        );
    }

    public function kartu(Mahasiswa $mahasiswa): Response
    {
        $mahasiswa->load('kelas');

        return Pdf::loadView('exports.kartu-mahasiswa', [
            'mahasiswa' => $mahasiswa,
            'fotoDataUri' => $this->fotoDataUri($mahasiswa->foto),
        ])->setPaper([0, 0, 242.65, 153.07], 'portrait')
            ->download('kartu-mahasiswa-'.$mahasiswa->nim.'.pdf');
    }

    public function mahasiswaJadwal(Mahasiswa $mahasiswa): Response
    {
        $mahasiswa->load('kelas');
        $jadwal = JadwalKuliah::with(['mataKuliah', 'dosen', 'ruangan'])
            ->where('kelas_id', $mahasiswa->kelas_id)
            ->get()
            ->sortBy(fn (JadwalKuliah $item) => [
                array_search($item->hari, JadwalKuliah::HARI, true),
                substr($item->jam_mulai, 0, 5),
            ])
            ->values();

        return Pdf::loadView('exports.mahasiswa-jadwal', compact('mahasiswa', 'jadwal'))
            ->setPaper('a4', 'portrait')
            ->download('jadwal-mahasiswa-'.$mahasiswa->nim.'.pdf');
    }

    private function mahasiswaRows(Collection $mahasiswa): array
    {
        return $mahasiswa->values()
            ->map(fn (Mahasiswa $item, int $index) => [
                $index + 1,
                $item->nim,
                $item->nama,
                $item->jurusan,
                $item->angkatan,
                $item->email ?? '-',
                $item->kelas->nama_kelas ?? '-',
            ])
            ->all();
    }

    private function fotoDataUri(?string $foto): ?string
    {
        if (! $foto || ! Storage::disk('public')->exists($foto)) {
            return null;
        }

        $mime = Storage::disk('public')->mimeType($foto) ?: 'image/webp';

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($foto));
    }

}
