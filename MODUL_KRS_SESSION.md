# Implementasi KRS Sementara dengan Session Laravel

Fitur ini mengikuti modul **KRS Sementara dengan Session Laravel** dan menambahkan keranjang mata kuliah sementara sebelum data disimpan ke tabel `krs`.

## Fitur

- Menampilkan daftar mata kuliah, keranjang session, dan KRS tersimpan untuk periode aktif.
- Menambahkan dan menghapus mata kuliah dari keranjang.
- Mengosongkan keranjang.
- Menolak mata kuliah duplikat di keranjang maupun yang sudah tersimpan.
- Membatasi jumlah SKS total (KRS tersimpan + keranjang + calon mata kuliah) sesuai `config/krs.php`.
- Menyimpan pilihan ke database dalam transaksi dan membersihkan session setelah berhasil.
- Menggunakan permission menu `menu-krs` untuk role admin dan mahasiswa.

## Perhatian tentang skema Mata Kuliah

Migration lama membuat kolom `kode_mk` dan `nama_mk`, sedangkan model dan CRUD aplikasi menggunakan `kode` dan `nama_mata_kuliah`. Migration `2026_11_21_014120_rename_mata_kuliah_columns_for_application` menyelaraskan nama kolom tanpa menghapus data agar fitur KRS dan CRUD memakai skema yang sama.

## Menyiapkan aplikasi lokal

Jalankan dari direktori project:

```powershell
php artisan migrate
php artisan db:seed --class=MataKuliahSeeder
php artisan db:seed --class=RolePermissionSeeder
php artisan permission:cache-reset
php artisan route:list --path=krs -v
```

Akun demo yang disediakan oleh seeder:

- Admin: `admin@example.test` / `password`
- Mahasiswa: `mahasiswa@example.test` / `password`

## Pengujian otomatis

Jalankan:

```powershell
php artisan test --filter=KrsTest
php artisan test
```

Feature test KRS mencakup 9 skenario: tambah ke session, duplikat, batas SKS, SKS yang sudah tersimpan, hapus dan kosongkan, simpan ke database, simpan saat keranjang kosong, mata kuliah yang telah tersimpan, dan tampilan halaman.

> Status: source code dan test ditambahkan pada branch `fitur-krs-session`. Pengujian runtime harus dijalankan pada project lokal setelah branch ini di-checkout; hasil test tidak diklaim sebelum dijalankan.

## Screenshot praktikum

Ambil screenshot dari aplikasi lokal setelah pengujian manual, lalu simpan dengan nama berikut:

1. `screenshots/krs-01-kosong.png` - keranjang kosong, 0 SKS.
2. `screenshots/krs-02-keranjang.png` - tiga mata kuliah di keranjang, 8 SKS.
3. `screenshots/krs-03-tersimpan.png` - hasil simpan, keranjang kosong dan data tersimpan.
4. `screenshots/krs-04-error-sks.png` - penolakan karena batas SKS.
5. `screenshots/krs-05-hasil-akhir.png` - KRS tersimpan dengan total 23 SKS.

Screenshot tidak dibuat atau direkayasa oleh commit ini; bukti harus diambil dari hasil aplikasi yang benar-benar dijalankan.
