<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Mahasiswa {{ $mahasiswa->nim }}</title>
    <style>
        @page { size: 85.6mm 54mm; margin: 0; }
        html, body { width: 85.6mm; height: 54mm; margin: 0; padding: 0; font-family: DejaVu Sans, sans-serif; }
        .card { position: absolute; left: 0; top: 0; width: 85.6mm; height: 54mm; overflow: hidden; background: #fff; }
        .frame { position: absolute; left: 2mm; top: 2mm; width: 81.6mm; height: 50mm; border: .4mm solid #263b7a; border-radius: 2mm; }
        .header { position: absolute; left: 5mm; top: 4mm; right: 5mm; text-align: center; color: #263b7a; font-size: 8pt; font-weight: bold; }
        .photo { position: absolute; left: 5mm; top: 15mm; width: 19mm; height: 25mm; border: .3mm solid #777; text-align: center; font-size: 7pt; }
        .photo img { width: 19mm; height: 25mm; object-fit: cover; }
        .photo-placeholder { padding-top: 10mm; }
        .details { position: absolute; left: 27mm; top: 15mm; right: 5mm; font-size: 7pt; line-height: 1.55; }
        .label { display: inline-block; width: 14mm; font-weight: bold; }
        .footer { position: absolute; left: 5mm; right: 5mm; bottom: 4mm; text-align: center; font-size: 6pt; color: #555; }
    </style>
</head>
<body>
    <div class="card">
        <div class="frame"></div>
        <div class="header">KARTU MAHASISWA<br>LP3I COLLEGE PURWAKARTA</div>
        <div class="photo">
            @if ($fotoDataUri)
                <img src="{{ $fotoDataUri }}" alt="Foto mahasiswa">
            @else
                <div class="photo-placeholder">FOTO</div>
            @endif
        </div>
        <div class="details">
            <div><span class="label">Nama</span>: {{ $mahasiswa->nama }}</div>
            <div><span class="label">NIM</span>: {{ $mahasiswa->nim }}</div>
            <div><span class="label">Jurusan</span>: {{ $mahasiswa->jurusan }}</div>
            <div><span class="label">Kelas</span>: {{ $mahasiswa->kelas->nama_kelas ?? '-' }}</div>
            <div><span class="label">Angkatan</span>: {{ $mahasiswa->angkatan }}</div>
        </div>
        <div class="footer">Kartu identitas mahasiswa</div>
    </div>
</body>
</html>
