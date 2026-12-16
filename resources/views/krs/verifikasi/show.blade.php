<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Verifikasi KRS</title>
    <style>
        @include('partials.style')
        .status-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: bold; }
        .status-menunggu { background: #fff4d6; color: #8a6100; }
        .status-disetujui { background: #e8f7e8; color: #176b17; }
        .status-ditolak { background: #ffecec; color: #a40000; }
        .muted { color: #666; font-size: 13px; }
        .panel { border: 1px solid #d0d7de; padding: 14px; margin: 16px 0; }
        .forms { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px; margin-top: 20px; }
        textarea { width: 100%; min-height: 100px; }
    </style>
</head>
<body>
    <h1>Detail Verifikasi KRS</h1>
    @if (session('success'))<p class="success">{{ session('success') }}</p>@endif
    @if (session('error'))<p class="errors">{{ session('error') }}</p>@endif
    @if ($errors->any())
        <ul class="errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    @include('partials.nav')

    <p><a href="{{ route('krs.verifikasi.index') }}">&larr; Kembali ke daftar verifikasi</a></p>
    <div class="panel">
        <h2>{{ $mahasiswa->name }}</h2>
        <p>{{ $mahasiswa->email }}</p>
        <p>Periode {{ $tahunAkademik }} &middot; Semester {{ $semester }}</p>
        <p>Status: <span class="status-badge status-{{ $verifikasi->status }}">{{ $verifikasi->statusLabel() }}</span></p>
        <p>Total: <strong>{{ $items->count() }} mata kuliah / {{ $totalSks }} SKS</strong></p>
        @if ($verifikasi->catatan_verifikasi)<p><strong>Catatan:</strong> {{ $verifikasi->catatan_verifikasi }}</p>@endif
        @if ($verifikasi->diverifikasi_pada)
            <p class="muted">Diverifikasi oleh {{ $verifikasi->verifikator->name ?? '-' }} pada {{ $verifikasi->diverifikasi_pada->format('d-m-Y H:i') }}</p>
        @endif
    </div>

    <h2>Daftar Mata Kuliah</h2>
    <table>
        <thead><tr><th>No</th><th>Kode</th><th>Mata Kuliah</th><th>SKS</th></tr></thead>
        <tbody>
            @foreach ($items as $item)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $item->mataKuliah->kode }}</td><td>{{ $item->mataKuliah->nama_mata_kuliah }}</td><td>{{ $item->mataKuliah->sks }}</td></tr>
            @endforeach
        </tbody>
        <tfoot><tr><th colspan="3">Total SKS</th><th>{{ $totalSks }}</th></tr></tfoot>
    </table>

    @if ($verifikasi->status === 'menunggu')
        <div class="forms">
            <form class="panel" action="{{ route('krs.verifikasi.setujui', $mahasiswa) }}" method="POST">
                @csrf
                <h3>Setujui KRS</h3>
                <label for="catatan-setuju">Catatan (opsional, maksimal 500 karakter)</label>
                <textarea id="catatan-setuju" name="catatan_verifikasi" maxlength="500">{{ old('catatan_verifikasi') }}</textarea>
                <button type="submit" onclick="return confirm('Setujui dan kunci KRS mahasiswa ini?')">Setujui &amp; Kunci KRS</button>
            </form>
            <form class="panel" action="{{ route('krs.verifikasi.tolak', $mahasiswa) }}" method="POST">
                @csrf
                <h3>Tolak KRS</h3>
                <label for="catatan-tolak">Alasan penolakan (wajib, maksimal 500 karakter)</label>
                <textarea id="catatan-tolak" name="catatan_verifikasi" maxlength="500" required>{{ old('catatan_verifikasi') }}</textarea>
                <button type="submit" onclick="return confirm('Tolak KRS mahasiswa ini?')">Tolak KRS</button>
            </form>
        </div>
    @elseif ($verifikasi->status === 'disetujui')
        <p class="success">KRS sudah disetujui dan dikunci. Tidak ada perubahan yang dapat dilakukan mahasiswa.</p>
    @else
        <p class="errors">KRS ditolak. Mahasiswa dapat memperbaiki dan mengajukan ulang.</p>
    @endif
</body>
</html>
