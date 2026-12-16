# Catatan Implementasi Pertemuan 12

## Pendaftaran dan verifikasi mahasiswa baru

Branch: `pertemuan12`

### Alur pendaftaran
1. Calon mahasiswa membuka `/registrasi` dan mengisi formulir empat langkah.
2. Langkah 1 menyimpan identitas; langkah 2 alamat dan kontak; langkah 3 pendidikan, program studi, dan kelas tujuan; langkah 4 minat, dokumen, serta kredensial akun.
3. Saat pengiriman akhir, sistem membuat akun pengguna dan nomor pendaftaran unik, lalu menyimpan data dengan status `menunggu`.
4. Akun calon mahasiswa belum dapat digunakan untuk login sebelum pendaftaran disetujui.

### Alur verifikasi admin
- Admin dengan role `admin` dan permission `menu-pendaftaran` membuka daftar pendaftar.
- Admin dapat memfilter status, membuka detail, menyetujui dengan catatan opsional, atau menolak dengan alasan wajib maksimal 500 karakter.
- Persetujuan membuat data mahasiswa dan NIM berdasarkan pola `angkatan + kode_nim kelas + urutan 3 digit`.
- Foto disalin ke direktori mahasiswa, dokumen pendaftaran asli tetap dipertahankan.
- Status, verifikator, waktu, dan catatan verifikasi disimpan.

### Migrasi
Jalankan `php artisan migrate` setelah checkout branch. Migration membuat tabel `pendaftaran_mahasiswa`, menambahkan metadata verifikasi, dan menambahkan `kode_nim` ke tabel `kelas`.

### Seeder
Jalankan `php artisan db:seed --class=MahasiswaPerKelasSeeder` untuk menyelaraskan kode NIM kelas contoh. Jalankan `php artisan db:seed --class=RolePermissionSeeder` untuk menambahkan permission menu pendaftaran ke role admin.

### Pengujian
Jalankan `php artisan test`. Workflow GitHub Actions disiapkan untuk menjalankan suite pada push branch ini dan pull request menuju `fitur-export-pdf-excel`.

> Catatan: pengujian otomatis belum dieksekusi dari lingkungan pengembangan ini. Hasil final harus dikonfirmasi melalui GitHub Actions dan pengujian lokal setelah migration dijalankan.


## Approval KRS oleh Admin

Branch implementasi: `fitur-approval-krs`

### Alur status
- Mahasiswa menyimpan KRS: status awal `menunggu`.
- Admin dapat menyetujui atau menolak KRS periode aktif.
- Penolakan wajib menyertakan alasan maksimal 500 karakter.
- Persetujuan mengunci perubahan KRS.
- Mahasiswa dapat menghapus/menambah mata kuliah dan mengajukan ulang setelah penolakan.

### Metadata verifikasi
Tabel `krs` menyimpan `status`, `catatan_verifikasi`, `diverifikasi_oleh`, dan `diverifikasi_pada`. Keputusan admin memperbarui seluruh baris KRS untuk mahasiswa dan periode yang sama dalam transaksi database.

### Akses
Menu `Verifikasi KRS` hanya diberikan kepada role admin melalui permission `menu-verifikasi-krs`. Endpoint verifikasi memakai middleware role dan permission.

### Perintah
```bash
php artisan migrate
php artisan db:seed --class=RolePermissionSeeder
php artisan permission:cache-reset
php artisan route:list --path=krs -v
php artisan test --filter=VerifikasiKrsTest
php artisan test
```
