<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Registrasi Mahasiswa Baru</title>
<style>body{font-family:Arial,sans-serif;background:#f4f6f9;margin:0;padding:30px;color:#222}.wrap{max-width:760px;margin:auto;background:white;padding:28px;border-radius:12px;box-shadow:0 4px 18px #0001}label{display:block;font-weight:600;margin:14px 0 6px}input,select,textarea{width:100%;padding:10px;border:1px solid #ccd2da;border-radius:6px;box-sizing:border-box}button,a.btn{display:inline-block;padding:11px 18px;border:0;border-radius:6px;background:#2457a7;color:white;text-decoration:none;cursor:pointer;margin-top:18px}.error{color:#b42318}.steps{color:#667085;margin-bottom:20px}</style></head>
<body><main class="wrap"><h1>Pendaftaran Mahasiswa Baru</h1><p class="steps">Langkah {{ $step }} dari 4</p>
@if($errors->any())<div class="error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" enctype="multipart/form-data" action="{{ route('registrasi.store', $step) }}">@csrf
@php($fields = [
1 => [['nama_lengkap','Nama lengkap','text'],['nik','NIK','text'],['tempat_lahir','Tempat lahir','text'],['tanggal_lahir','Tanggal lahir','date'],['jenis_kelamin','Jenis kelamin','select']],
2 => [['agama','Agama','text'],['kewarganegaraan','Kewarganegaraan','select'],['negara_asal','Negara asal (untuk WNA)','text'],['no_hp','Nomor HP','text'],['alamat','Alamat','textarea'],['kode_pos','Kode pos','text']],
3 => [['asal_sekolah','Asal sekolah','text'],['jurusan_sekolah','Jurusan sekolah','text'],['tahun_lulus','Tahun lulus','number'],['nilai_rata_rata','Nilai rata-rata','number'],['program_studi','Program studi','text'],['jenjang','Jenjang','select'],['kelas_id','Kelas tujuan','select']],
4 => [['minat','Minat / bidang yang diminati (pisahkan dengan koma)','text'],['sumber_informasi','Sumber informasi','text'],['prestasi','Prestasi','textarea'],['catatan','Catatan tambahan','textarea'],['foto','Foto pendaftar','file'],['berkas','Berkas pendukung (PDF/JPG/PNG)','file'],['email','Email akun','email'],['password','Password (minimal 8 karakter)','password'],['password_confirmation','Konfirmasi password','password']]
])
@foreach($fields[$step] as [$name,$label,$type])
<label for="{{ $name }}">{{ $label }}</label>
@if($type === 'select')
<select id="{{ $name }}" name="{{ $name }}" {{ in_array($name,['jenis_kelamin','kewarganegaraan','jenjang']) ? 'required' : '' }}>
<option value="">Pilih</option>
@foreach(match($name){'jenis_kelamin'=>config('pendaftaran.jenis_kelamin'),'kewarganegaraan'=>config('pendaftaran.kewarganegaraan'),'jenjang'=>config('pendaftaran.jenjang'),default=>[]} as $option)<option value="{{ $option }}" @selected(old($name,$data[$name]??'')===$option)>{{ $option }}</option>@endforeach
@if($name==='kelas_id')@foreach($kelas as $item)<option value="{{ $item->id }}" @selected(old($name,$data[$name]??'')==$item->id)>{{ $item->nama_kelas }} ({{ $item->angkatan }})</option>@endforeach @endif
</select>
@elseif($type === 'textarea')
<textarea id="{{ $name }}" name="{{ $name }}">{{ old($name,$data[$name]??'') }}</textarea>
@else
<input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type==='file'?'':old($name,$data[$name]??'') }}" @if($type!=='file' && !in_array($name,['agama','negara_asal','jurusan_sekolah','nilai_rata_rata','sumber_informasi','prestasi','catatan'])) required @endif>
@endif
@endforeach
@if($step===4)<p class="steps">Akun login akan dibuat setelah formulir dikirim. Status pendaftaran awal: Menunggu.</p>@endif
<div><button type="submit">{{ $step===4?'Kirim Pendaftaran':'Lanjut' }}</button> @if($step>1)<a class="btn" href="{{ route('registrasi.step',$step-1) }}">Kembali</a>@endif</div>
</form></main></body></html>
