<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kelas</title>
    <style>
        @include('partials.style')
    </style>
</head>

<body>
    @include('partials.nav')

    <h1>Data Kelas</h1>


    <div class="page-actions">
        @can('kelas.create')
            <a href="{{ route('kelas.create') }}" class="btn">
                + Tambah Kelas
            </a>
        @endcan
    </div>


    @if (session('success'))
        <p class="success">{{ session('success') }}</p>
    @endif

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Kelas</th>
                <th>Kode NIM</th>
                <th>Angkatan</th>
                <th>Jurusan</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($kelas as $k)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $k->nama_kelas }}</td>
                    <td>{{ $k->kode_nim }}</td>
                    <td>{{ $k->angkatan }}</td>
                    <td>{{ $k->jurusan }}</td>

                    <td>
                        <div class="action-buttons">
                            @can('kelas.edit')
                                <a href="{{ route('kelas.edit', $k->id) }}" class="btn">
                                    Ubah
                                </a>
                            @endcan

                            @can('kelas.delete')
                                <form action="{{ route('kelas.destroy', $k->id) }}" method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit">Hapus</button>
                                </form>
                            @endcan
                        </div>
                    </td>

                </tr>
            @empty
                <tr>
                    <td colspan="6">Belum ada data kelas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>

</html>