# Implementasi Export PDF & Excel Laravel

Branch: `fitur-export-pdf-excel`  
Basis: `fitur-krs-session`  
Modul: `MODUL_EXPORT_PDF_EXCEL.html`

## Fitur

- Export seluruh mahasiswa ke PDF landscape dan Excel.
- Cetak kartu mahasiswa ukuran CR80 (85,6 × 54 mm), memakai foto yang sudah tersimpan. Fitur ini tidak menambah upload foto.
- Cetak identitas mahasiswa beserta jadwal kelas ke PDF.
- Export seluruh jadwal kuliah ke PDF landscape dan Excel.
- Cetak KRS tersimpan milik user login ke PDF.
- Export tabel menggunakan satu class Excel generik dan satu template PDF tabel.
- Route export data master dibatasi dengan permission menu dan role admin. Route cetak KRS menggunakan user yang login dan periode aktif.

## File utama

- `app/Exports/GenericTableExport.php`
- `resources/views/exports/table.blade.php`
- `resources/views/exports/kartu-mahasiswa.blade.php`
- `resources/views/exports/mahasiswa-jadwal.blade.php`
- `resources/views/exports/krs.blade.php`
- `tests/Feature/ExportTest.php`

Controller, route, model jadwal, dan tiga halaman index juga diperbarui.

## Dependency

Package yang ditambahkan pada `composer.json`:

- `barryvdh/laravel-dompdf:^3.1`
- `maatwebsite/excel:^3.1`

Dependency telah diselesaikan menggunakan Composer dan `composer.lock` sudah diperbarui.

Untuk memasang dependency di lingkungan lain, jalankan:

```powershell
composer install

Validasi dilakukan menggunakan PHP 8.3.37.

Perintah yang digunakan:

```powershell
php artisan package:discover --ansi
php artisan route:list --path=mahasiswa
php artisan route:list --path=jadwal-kuliah
php artisan route:list --path=krs
php artisan test --filter=ExportTest
php artisan test
```

Hasil pengujian lokal:

- `ExportTest`: 10 test passed, 25 assertions.
- Seluruh test suite: 21 test passed, 58 assertions.

Migration pembuatan tabel mahasiswa juga dipulihkan agar membuat tabel `mahasiswa` pada database pengujian SQLite. Test halaman utama disesuaikan untuk memvalidasi redirect ke halaman login.

Hasil ini merupakan validasi automated test lokal. Pengujian manual melalui browser dan screenshot bukti masih perlu dilengkapi.

## Screenshot yang perlu diambil

Simpan screenshot dari aplikasi yang benar-benar berjalan:

1. `export-01-mahasiswa-pdf.png`: PDF daftar mahasiswa, halaman landscape.
2. `export-02-mahasiswa-excel.png`: file Excel mahasiswa terbuka dengan header.
3. `export-03-kartu-mahasiswa.png`: PDF kartu mahasiswa satu halaman.
4. `export-04-mahasiswa-jadwal.png`: PDF identitas dan jadwal mahasiswa.
5. `export-05-jadwal-pdf.png`: PDF daftar jadwal kuliah.
6. `export-06-jadwal-excel.png`: Excel jadwal kuliah.
7. `export-07-krs-pdf.png`: PDF KRS tersimpan.
8. `export-08-krs-kosong.png`: pesan ketika KRS belum tersimpan.
9. `export-09-forbidden.png`: akses export data master oleh role mahasiswa menunjukkan 403.

Screenshot adalah bukti manual; jangan gunakan mockup atau hasil rekayasa sebagai hasil pengujian.