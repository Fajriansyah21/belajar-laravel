<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Rencana Studi</title>
    <style>
        @include('partials.style')

        .info { margin: 12px 0; padding: 10px; background: #eef4ff; border: 1px solid #c7d7fe; }
        .error { padding: 10px; background: #ffecec; color: #a40000; }
        .badge { display: inline-block; padding: 3px 8px; font-size: 12px; border: 1px solid #999; background: #f0f0f0; }
        .badge-ok { background: #e8f7e8; border-color: #176b17; color: #176b17; }
        .badge-full { background: #ffecec; border-color: #a40000; color: #a40000; }
        .summary { margin: 10px 0 16px; }
        .muted { color: #666; font-size: 13px; }
        .section-title { margin-top: 34px; }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .actions form { margin: 0; }
        button:disabled { color: #999; cursor: not-allowed; }
    </style>
</head>
<body>
    @include('partials.nav')

    <h1>Kartu Rencana Studi (KRS)</h1>

    @if (session('success'))
        <p class="success">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p class="error">{{ session('error') }}</p>
    @endif

    @if ($tersimpan->isNotEmpty())
        <p><a href="{{ route('krs.cetak') }}" class="btn">Cetak KRS (PDF)</a></p>
    @endif

    <p class="info">
        Tahun akademik <strong>{{ $tahunAkademik }}</strong> &middot;
        Semester <strong>{{ $semester }}</strong> &middot;
        Batas maksimal <strong>{{ $maxSks }} SKS</strong>
    </p>

    <h2>Keranjang KRS (Session)</h2>
    <p class="summary">
        Total semester:
        <span class="badge {{ $totalSemester > $maxSks ? 'badge-full' : 'badge-ok' }}">
            {{ $totalSemester }} / {{ $maxSks }} SKS
        </span>
        <span class="muted">
            &middot; Keranjang {{ $totalSks }} SKS ({{ count($items) }} mata kuliah)
            &middot; Sudah tersimpan {{ $sksTersimpan }} SKS
        </span>
    </p>

    @if (count($items))
        <table>
            <thead>
                <tr><th>No</th><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $item['kode'] }}</td>
                        <td>{{ $item['nama_mata_kuliah'] }}</td>
                        <td>{{ $item['sks'] }}</td>
                        <td>
                            <form action="{{ route('krs.remove', $item['id']) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="actions">
            <form action="{{ route('krs.store') }}" method="POST">
                @csrf
                <button type="submit">Simpan KRS</button>
            </form>
            <form action="{{ route('krs.clear') }}" method="POST" onsubmit="return confirm('Kosongkan seluruh keranjang KRS?')">
                @csrf
                @method('DELETE')
                <button type="submit">Kosongkan</button>
            </form>
        </div>
    @else
        <p class="muted">Keranjang masih kosong. Tambahkan mata kuliah dari daftar di bawah.</p>
    @endif

    <h2 class="section-title">Daftar Mata Kuliah</h2>
    <table>
        <thead>
            <tr><th>No</th><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Semester</th><th>Aksi</th></tr>
        </thead>
        <tbody>
            @forelse ($mataKuliah as $mk)
                @php
                    $diKeranjang = isset($items[$mk->id]);
                    $sudahTersimpan = $tersimpan->contains('mata_kuliah_id', $mk->id);
                    $penuh = $sksTersimpan + $totalSks + (int) $mk->sks > $maxSks;
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $mk->kode }}</td>
                    <td>{{ $mk->nama_mata_kuliah }}</td>
                    <td>{{ $mk->sks }}</td>
                    <td>{{ $mk->semester }}</td>
                    <td>
                        @if ($sudahTersimpan)
                            <span class="badge">Sudah tersimpan</span>
                        @elseif ($diKeranjang)
                            <span class="badge">Di keranjang</span>
                        @else
                            <form action="{{ route('krs.add', $mk) }}" method="POST">
                                @csrf
                                <button type="submit" @disabled($penuh)>Tambah</button>
                            </form>
                            @if ($penuh)
                                <span class="muted">Batas SKS tercapai</span>
                            @endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada data mata kuliah. Jalankan MataKuliahSeeder terlebih dahulu.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="section-title">KRS Tersimpan</h2>
    <p class="muted">Data permanen dari database untuk periode aktif.</p>
    @if ($tersimpan->isNotEmpty())
        <table>
            <thead><tr><th>No</th><th>Kode</th><th>Mata Kuliah</th><th>SKS</th></tr></thead>
            <tbody>
                @foreach ($tersimpan as $krs)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $krs->mataKuliah->kode }}</td>
                        <td>{{ $krs->mataKuliah->nama_mata_kuliah }}</td>
                        <td>{{ $krs->mataKuliah->sks }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="muted">Belum ada mata kuliah yang disimpan.</p>
    @endif
</body>
</html>
