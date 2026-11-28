<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jadwal Mahasiswa {{ $mahasiswa->nim }}</title>
    <style>
        @page { margin: 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        h1 { text-align: center; font-size: 15px; margin: 0 0 14px; }
        h2 { font-size: 11px; margin: 15px 0 6px; }
        .identity { width: 100%; margin-bottom: 12px; }
        .identity td { border: 0; padding: 3px; }
        table.schedule { width: 100%; border-collapse: collapse; }
        .schedule th, .schedule td { border: 1px solid #555; padding: 5px; }
        .schedule th { background: #eaeaea; }
        .sign { margin-top: 35px; width: 100%; text-align: right; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>IDENTITAS MAHASISWA DAN JADWAL KULIAH</h1>
    <table class="identity">
        <tr><td width="22%">Nama</td><td>: {{ $mahasiswa->nama }}</td><td width="22%">NIM</td><td>: {{ $mahasiswa->nim }}</td></tr>
        <tr><td>Jurusan</td><td>: {{ $mahasiswa->jurusan }}</td><td>Kelas</td><td>: {{ $mahasiswa->kelas->nama_kelas ?? '-' }}</td></tr>
        <tr><td>Angkatan</td><td>: {{ $mahasiswa->angkatan }}</td><td>Email</td><td>: {{ $mahasiswa->email ?? '-' }}</td></tr>
    </table>
    <h2>Jadwal Kelas</h2>
    <table class="schedule">
        <thead><tr><th>No</th><th>Hari</th><th>Jam</th><th>Mata Kuliah</th><th>SKS</th><th>Dosen</th><th>Ruangan</th></tr></thead>
        <tbody>
            @forelse ($jadwal as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td><td>{{ $item->hari }}</td>
                    <td>{{ substr($item->jam_mulai, 0, 5) }} - {{ substr($item->jam_selesai, 0, 5) }}</td>
                    <td>{{ $item->mataKuliah->nama_mata_kuliah ?? '-' }}</td>
                    <td>{{ $item->mataKuliah->sks ?? 0 }}</td>
                    <td>{{ $item->dosen->nama ?? '-' }}</td>
                    <td>{{ $item->ruangan->nama ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada jadwal untuk kelas ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p><strong>Total SKS jadwal:</strong> {{ $jadwal->sum(fn ($item) => (int) ($item->mataKuliah->sks ?? 0)) }} SKS</p>
    <div class="sign">Purwakarta, {{ now()->timezone('Asia/Jakarta')->format('d F Y') }}<br><br><br>________________________<br>Wali Akademik</div>
</body>
</html>
