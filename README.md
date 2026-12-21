# ElektroStok — Increment 1A

## Cakupan tahap ini

Paket ini adalah bagian awal dari Increment 1, bukan aplikasi final. Fokus Increment 1A adalah menyiapkan fondasi Laravel, autentikasi, field role pengguna, middleware pembatasan akses, dan dashboard awal.

Fitur data master (kategori, produk, supplier, pelanggan, dan pengelolaan pengguna) akan ditambahkan pada Increment 1B. Modul transaksi dan laporan belum termasuk pada tahap ini.

## Teknologi

- Laravel 11
- PHP 8.2 atau lebih baru yang kompatibel dengan dependensi
- MySQL/MariaDB
- Blade, Bootstrap, dan Bootstrap Icons

## Menyiapkan proyek lokal

1. Salin seluruh isi repository ke folder proyek.
2. Jalankan `composer update -W` untuk membuat `composer.lock` yang cocok dengan versi PHP lokal (file lock belum disertakan pada paket awal ini).
3. Salin `.env.example` menjadi `.env`.
4. Buat database `db_elektrostok` di MySQL/phpMyAdmin.
5. Jalankan `php artisan key:generate`.
6. Jalankan `php artisan migrate --seed`.
7. Jalankan `php artisan serve`.

Akun demo setelah seeder: `admin@elektrostok.test`, `kasir@elektrostok.test`, `kasir2@elektrostok.test`, `gudang@elektrostok.test`, dan `keuangan@elektrostok.test`. Password demo: `password`. Ganti password demo sebelum aplikasi digunakan pada lingkungan produksi.

## Peran pengguna

ElektroStok memiliki empat peran: Administrator (mengelola pengguna dan mengawasi sistem), Kasir (melayani penjualan), Petugas Gudang (mengelola produk, pembelian, dan stok), serta Keuangan (mencatat biaya operasional dan memantau laporan penjualan, pembelian, dan keuangan). Keuangan tidak memiliki akses untuk memproses POS atau mengubah persediaan.

Modul Keuangan menyediakan pencatatan biaya operasional dan laporan periode dengan perhitungan omzet penjualan selesai, HPP barang terjual, laba kotor, biaya operasional, dan estimasi laba operasional. Nilai pembelian supplier ditampilkan terpisah agar tidak dikurangkan dua kali dari HPP.

## Catatan GitHub

Commit dibuat pada saat perubahan benar-benar dilakukan. Tahap ini disimpan sebagai bagian awal Increment 1; tahap 1B akan menambahkan modul data master ke repository yang sama.
