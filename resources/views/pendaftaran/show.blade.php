@include('partials.style')
<div class="container">
    <p><a href="{{ route('pendaftaran.index') }}">← Kembali ke daftar</a></p>
    <h1>Detail Pendaftaran</h1>
    @if(session('success'))<p class="success">{{ session('success') }}</p>@endif
    @if($errors->any())<div class="errors">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <p><strong>Nomor:</strong> {{ $pendaftaran->nomor_pendaftaran }}</p>
    <p><strong>Status:</strong> {{ $pendaftaran->statusLabel() }}</p>
    <h2>Biodata</h2>
    @foreach(['nama_lengkap'=>'Nama lengkap','nik'=>'NIK','tempat_lahir'=>'Tempat lahir','tanggal_lahir'=>'Tanggal lahir','jenis_kelamin'=>'Jenis kelamin','agama'=>'Agama','kewarganegaraan'=>'Kewarganegaraan','negara_asal'=>'Negara asal','no_hp'=>'No. HP','alamat'=>'Alamat','kode_pos'=>'Kode pos','asal_sekolah'=>'Asal sekolah','jurusan_sekolah'=>'Jurusan sekolah','tahun_lulus'=>'Tahun lulus','nilai_rata_rata'=>'Nilai rata-rata','program_studi'=>'Program studi','jenjang'=>'Jenjang','sumber_informasi'=>'Sumber informasi','prestasi'=>'Prestasi','catatan'=>'Catatan'] as $field=>$label)
        <p><strong>{{ $label }}:</strong> {{ $pendaftaran->$field ?? '-' }}</p>
    @endforeach
    <p><strong>Minat:</strong> {{ is_array($pendaftaran->minat) ? implode(', ',$pendaftaran->minat) : ($pendaftaran->minat ?? '-') }}</p>
    @if($pendaftaran->foto)<p><strong>Foto:</strong><br><a href="{{ $pendaftaran->fotoUrl() }}" target="_blank" rel="noopener">Lihat foto</a></p>@endif
    @if($pendaftaran->berkas)<p><strong>Berkas:</strong> <a href="{{ $pendaftaran->berkasUrl() }}" target="_blank" rel="noopener">Lihat berkas</a></p>@endif
    @if($pendaftaran->kelas)<p><strong>Kelas:</strong> {{ $pendaftaran->kelas->nama_kelas }}</p>@endif
    @if($pendaftaran->diverifikasi_pada)
        <p><strong>Diverifikasi:</strong> {{ $pendaftaran->diverifikasi_pada->format('d-m-Y H:i') }} oleh {{ $pendaftaran->verifikator?->name ?? '-' }}</p>
        <p><strong>Catatan verifikasi:</strong> {{ $pendaftaran->catatan_verifikasi ?? '-' }}</p>
    @endif

    @if($pendaftaran->status === \App\Models\PendaftaranMahasiswa::STATUS_MENUNGGU)
        <section>
            <h2>Setujui Pendaftaran</h2>
            <form method="POST" action="{{ route('pendaftaran.setujui',$pendaftaran) }}">@csrf
                <label for="catatan_setuju">Catatan (opsional)</label><textarea id="catatan_setuju" name="catatan_verifikasi" maxlength="2000"></textarea>
                <button type="submit">Setujui dan Buat NIM</button>
            </form>
        </section>
        <section>
            <h2>Tolak Pendaftaran</h2>
            <form method="POST" action="{{ route('pendaftaran.tolak',$pendaftaran) }}">@csrf
                <label for="catatan_tolak">Alasan penolakan (wajib, maksimal 500 karakter)</label><textarea id="catatan_tolak" name="catatan_verifikasi" maxlength="500" required></textarea>
                <button type="submit">Tolak Pendaftaran</button>
            </form>
        </section>
    @endif
</div>
