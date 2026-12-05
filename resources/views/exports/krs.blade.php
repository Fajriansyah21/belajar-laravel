<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>KRS {{ $user->name }}</title>
    <style>
        @page { margin: 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        h1 { text-align: center; font-size: 16px; margin: 0 0 5px; }
        .institution { text-align: center; font-size: 9px; margin-bottom: 16px; }
        .identity { width: 100%; margin-bottom: 12px; }
        .identity td { border: 0; padding: 3px; }
        table.krs { width: 100%; border-collapse: collapse; }
        .krs th, .krs td { border: 1px solid #555; padding: 6px; }
        .krs th { background: #eaeaea; }
        .total { text-align: right; margin-top: 10px; font-weight: bold; }
        .signature { width: 100%; margin-top: 38px; }
        .signature td { border: 0; text-align: center; width: 50%; }
    </style>
</head>
<body>
    <h1>KARTU RENCANA STUDI</h1>
    <div class="institution">SISTEM INFORMASI AKADEMIK<br>LP3I COLLEGE PURWAKARTA</div>
    <table class="identity">
        <tr><td width="25%">Nama</td><td>: {{ $user->name }}</td></tr>
        <tr><td>Email</td><td>: {{ $user->email }}</td></tr>
        <tr><td>Tahun Akademik</td><td>: {{ $tahunAkademik }}</td><td>Semester</td><td>: {{ $semester }}</td></tr>
    </table>
    <table class="krs">
        <thead><tr><th>No</th><th>Kode</th><th>Mata Kuliah</th><th>SKS</th></tr></thead>
        <tbody>
            @foreach ($items as $item)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $item->mataKuliah->kode }}</td><td>{{ $item->mataKuliah->nama_mata_kuliah }}</td><td>{{ $item->mataKuliah->sks }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p class="total">Total SKS: {{ $totalSks }} SKS</p>
    <table class="signature">
        <tr><td>Mahasiswa</td><td>Wali Akademik</td></tr>
        <tr><td><br><br><br>{{ $user->name }}</td><td><br><br><br>________________________</td></tr>
    </table>
    <p style="text-align:right;font-size:8px;">Dicetak {{ $printedAt->format('d/m/Y H:i') }} WIB</p>
</body>
</html>
