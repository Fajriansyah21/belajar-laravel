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

**Catatan dependency lock:** `composer.lock` belum diperbarui karena penyelesaian dependency Composer membutuhkan environment Composer yang dapat mengakses Packagist. Sebelum menjalankan project, jalankan:

```powershell
composer update barryvdh/laravel-dompdf maatwebsite/excel --with-dependencies
```

Perintah tersebut akan menyelaraskan `composer.lock` dan memasang package di lingkungan lokal. Jangan menjalankan `composer install` sebelum lock file diselaraskan dengan `composer.json`.

## Verifikasi lokal

Setelah dependency terpasang:

```powershell
php artisan package:discover --ansi
php artisan route:list --path=mahasiswa
php artisan route:list --path=jadwal-kuliah
php artisan route:list --path=krs
php artisan test --filter=ExportTest
php artisan test
```

Belum ada hasil runtime yang diklaim dari branch ini. Feature test telah ditambahkan, tetapi perlu dijalankan di project lokal.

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
