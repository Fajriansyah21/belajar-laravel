<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi KRS</title>
    <style>
        @include('partials.style')
        .status-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: bold; }
        .status-menunggu { background: #fff4d6; color: #8a6100; }
        .status-disetujui { background: #e8f7e8; color: #176b17; }
        .status-ditolak { background: #ffecec; color: #a40000; }
        .filter-bar { margin: 16px 0; }
        .filter-bar a { display: inline-block; padding: 6px 12px; margin-right: 6px; border: 1px solid #999; text-decoration: none; color: #000; background: #f0f0f0; }
        .filter-bar a.active { background: #155eef; border-color: #155eef; color: #fff; font-weight: bold; }
        .muted { color: #666; font-size: 13px; }
    </style>
</head>
<body>
    <h1>Verifikasi KRS</h1>
    @if (session('success'))<p class="success">{{ session('success') }}</p>@endif
    @if (session('error'))<ul class="errors"><li>{{ session('error') }}</li></ul>@endif
    @include('partials.nav')

    <p class="muted">
        Periode <strong>{{ $tahunAkademik }}</strong> &middot; Semester <strong>{{ $semester }}</strong>.
        Hanya mahasiswa yang sudah menyimpan KRS yang muncul di daftar ini.
    </p>

    <div class="filter-bar">
        <a href="{{ route('krs.verifikasi.index') }}" class="{{ blank($status) ? 'active' : '' }}">Semua ({{ array_sum($jumlahPerStatus) }})</a>
        <a href="{{ route('krs.verifikasi.index', ['status' => 'menunggu']) }}" class="{{ $status === 'menunggu' ? 'active' : '' }}">Menunggu ({{ $jumlahPerStatus['menunggu'] }})</a>
        <a href="{{ route('krs.verifikasi.index', ['status' => 'disetujui']) }}" class="{{ $status === 'disetujui' ? 'active' : '' }}">Disetujui ({{ $jumlahPerStatus['disetujui'] }})</a>
        <a href="{{ route('krs.verifikasi.index', ['status' => 'ditolak']) }}" class="{{ $status === 'ditolak' ? 'active' : '' }}">Ditolak ({{ $jumlahPerStatus['ditolak'] }})</a>
    </div>

    @if ($daftar->isEmpty())
        <p>Belum ada KRS untuk periode ini.</p>
    @else
        <table>
            <thead><tr><th>No</th><th>Mahasiswa</th><th>Email</th><th>Jumlah MK</th><th>Total SKS</th><th>Status</th><th>Verifikator</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach ($daftar as $row)
                    @php
                        $items = $krsPerMahasiswa->get($row->user_id, collect());
                        $first = $items->first();
                        $total = $items->sum(fn ($item) => $item->mataKuliah->sks);
                    @endphp
                    @if ($first)
                        <tr>
                            <td>{{ $daftar->firstItem() + $loop->index }}</td>
                            <td>{{ $first->user->name }}</td><td>{{ $first->user->email }}</td>
                            <td>{{ $items->count() }}</td><td>{{ $total }} SKS</td>
                            <td><span class="status-badge status-{{ $first->status }}">{{ $first->statusLabel() }}</span></td>
                            <td>{{ $first->verifikator->name ?? '-' }}</td>
                            <td><a href="{{ route('krs.verifikasi.show', $first->user) }}">Detail</a></td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
        {{ $daftar->links() }}
    @endif
</body>
</html>
