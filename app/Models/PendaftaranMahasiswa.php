<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendaftaranMahasiswa extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';

    protected $table = 'pendaftaran_mahasiswa';

    protected $fillable = [
        'user_id', 'kelas_id', 'nomor_pendaftaran', 'nama_lengkap', 'nik',
        'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama',
        'kewarganegaraan', 'negara_asal', 'no_hp', 'alamat', 'kode_pos',
        'asal_sekolah', 'jurusan_sekolah', 'tahun_lulus', 'nilai_rata_rata',
        'program_studi', 'jenjang', 'minat', 'sumber_informasi', 'prestasi',
        'catatan', 'foto', 'berkas', 'status', 'catatan_verifikasi',
        'diverifikasi_oleh', 'diverifikasi_pada',
    ];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date', 'minat' => 'array', 'diverifikasi_pada' => 'datetime'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function kelas(): BelongsTo { return $this->belongsTo(Kelas::class); }
    public function verifikator(): BelongsTo { return $this->belongsTo(User::class, 'diverifikasi_oleh'); }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DISETUJUI => 'Disetujui',
            self::STATUS_DITOLAK => 'Ditolak',
            default => 'Menunggu',
        };
    }

    public function fotoUrl(): ?string
    {
        return $this->foto ? asset('storage/'.$this->foto) : null;
    }

    public function berkasUrl(): ?string
    {
        return $this->berkas ? asset('storage/'.$this->berkas) : null;
    }
}
