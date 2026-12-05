@include('partials.style')
<div class="container">
    <h1>Verifikasi Pendaftaran Mahasiswa</h1>
    @if(session('success'))<p class="success">{{ session('success') }}</p>@endif
    <p>Menunggu: {{ $jumlah['menunggu'] ?? 0 }} | Disetujui: {{ $jumlah['disetujui'] ?? 0 }} | Ditolak: {{ $jumlah['ditolak'] ?? 0 }}</p>
    <nav>
        @foreach(['semua'=>'Semua','menunggu'=>'Menunggu','disetujui'=>'Disetujui','ditolak'=>'Ditolak'] as $key=>$label)
            <a href="{{ route('pendaftaran.index',['status'=>$key]) }}" @if($status===$key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <table>
        <thead><tr><th>No. Pendaftaran</th><th>Nama</th><th>Program Studi</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($pendaftaran as $item)
            <tr><td>{{ $item->nomor_pendaftaran }}</td><td>{{ $item->nama_lengkap }}</td><td>{{ $item->program_studi }}</td><td>{{ $item->created_at->format('d-m-Y') }}</td><td>{{ $item->statusLabel() }}</td><td><a href="{{ route('pendaftaran.show',$item) }}">Detail</a></td></tr>
        @empty<tr><td colspan="6">Belum ada data pendaftaran.</td></tr>@endforelse
        </tbody>
    </table>
    {{ $pendaftaran->links() }}
</div>
