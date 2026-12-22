# ElektroStok — Sistem Informasi Penjualan dan Persediaan Barang Elektronik

ElektroStok adalah aplikasi berbasis web untuk membantu operasional toko elektronik, meliputi pengelolaan produk dan persediaan, transaksi penjualan, proses restock, pengiriman pesanan, pencatatan biaya, serta pemantauan aktivitas berdasarkan peran pengguna.

Repository ini menggunakan Laravel 12. Implementasi RBAC dan workflow persetujuan berada pada branch `feature/rbac-approval-workflows`.

## Fitur utama

- Autentikasi pengguna dan pembatasan hak akses berdasarkan empat role: Admin, Kasir, Gudang, dan Keuangan.
- Pengajuan produk oleh Gudang dan persetujuan/penolakan oleh Admin.
- Pengajuan restock berjenjang: Gudang → Admin → Keuangan → Gudang menerima barang.
- Pengelolaan stok, pergerakan stok, reservasi unit, dan pelacakan nomor seri/IMEI.
- Penjualan POS (toko fisik) dan pencatatan pesanan online.
- Pemrosesan pesanan online setelah pembayaran dikonfirmasi Kasir: PAID → PACKING → SHIPPED → COMPLETED.
- Laporan penjualan untuk Admin, laporan pembelian/stok sesuai role, dan laporan keuangan.
- Pencatatan biaya operasional dan audit log.

## Teknologi

- PHP 8.2 atau lebih baru (sesuai `composer.json`)
- Laravel 12
- MySQL/MariaDB
- Blade, Bootstrap, JavaScript, dan Bootstrap Icons
- PHPUnit 11 untuk pengujian

## Peran dan tanggung jawab

| Role | Tanggung jawab utama |
|---|---|
| Admin | Mengelola akun pengguna, memantau data dan laporan penjualan, menyetujui/menolak produk, menyetujui/menolak pengajuan restock tahap pertama, dan melihat audit log. |
| Kasir | Membuat transaksi POS dan mencatat pesanan online, mengelola pelanggan, mencetak invoice, serta mengonfirmasi pembayaran pelanggan setelah memastikan dana diterima. |
| Gudang | Mengelola kategori, produk, pemasok, stok dan serial; mengajukan serta menerima restock; melakukan packing dan pengiriman pesanan online. |
| Keuangan | Menyetujui/menolak pendanaan restock setelah persetujuan Admin, mengelola biaya operasional, dan melihat ringkasan dana online serta laporan keuangan. |

## Alur transaksi penjualan

### POS / toko fisik

Kasir mencatat transaksi ketika pembayaran pelanggan diterima di toko. Sistem mengonfirmasi pembayaran melalui Kasir dan menyelesaikan transaksi POS. Stok fisik dan status nomor seri diperbarui dalam proses yang sama.

### Pesanan online

Kasir mencatat pesanan online yang diterima dari kanal luar. Pesanan berstatus `PENDING_PAYMENT` dan stok/nomor seri direservasi. Setelah Kasir memastikan dana telah diterima bagian Keuangan, Kasir mengonfirmasi pembayaran. Status berubah menjadi `PAID`; selanjutnya Gudang memproses `PACKING`, `SHIPPED`, hingga `COMPLETED`.

## Alur restock

`Gudang mengajukan → SUBMITTED_TO_ADMIN → Admin menyetujui → ADMIN_APPROVED → Keuangan menyetujui pendanaan → FINANCE_APPROVED → Gudang menerima → RECEIVED`

Penerimaan barang memperbarui persediaan dan mencatat pergerakan stok. Produk yang menggunakan pelacakan serial harus menerima nomor seri sesuai jumlah unit.

## Menyiapkan proyek lokal

1. Pastikan PHP, Composer, dan MySQL/MariaDB tersedia.
2. Salin repository ke direktori kerja.
3. Jalankan `composer install`.
4. Salin `.env.example` menjadi `.env` dan sesuaikan koneksi database.
5. Buat database kosong yang sesuai dengan konfigurasi `.env`.
6. Jalankan `php artisan key:generate`.
7. Untuk instalasi baru, jalankan `php artisan migrate --seed`.
8. Jalankan `php artisan serve`, lalu buka alamat lokal yang ditampilkan terminal.

Untuk database yang sudah berisi data, lakukan backup terlebih dahulu dan gunakan migrasi tambahan dengan `php artisan migrate`. Periksa perubahan dengan `php artisan migrate --pretend`. **Jangan gunakan `php artisan migrate:fresh` pada database yang menyimpan data penting**, karena perintah tersebut menghapus tabel sebelum membuat ulang.

Akun demo dari seeder (untuk lingkungan pengembangan) menggunakan alamat `@elektrostok.test` dan password `password`. Ganti atau hapus kredensial demo sebelum aplikasi dipakai di lingkungan nyata. Jangan menggunakan akun demo atau kata sandi bawaan di produksi.

## Pengujian

Jalankan seluruh pengujian otomatis dengan:

```bash
php artisan test
```

Kelas pengujian fitur mencakup aturan akses role, alur status transaksi, restock, laporan, dan pengeluaran. Pada pengujian lokal yang dilaporkan pada 22 Desember 2026, hasilnya adalah **25 tests passed (132 assertions)**.

Panduan rinci role, state machine, migrasi, batas cakupan, dan checklist pengujian tersedia pada [docs/RBAC_WORKFLOW_GUIDE.md](docs/RBAC_WORKFLOW_GUIDE.md).

## Batasan implementasi saat ini

- Kanal ONLINE merupakan pencatatan pesanan dari kanal luar oleh Kasir; website storefront/checkout publik, akun pelanggan, integrasi marketplace, payment gateway, dan webhook belum termasuk.
- Konfirmasi pembayaran online dilakukan manual oleh Kasir setelah memastikan dana diterima Keuangan. Sistem belum terhubung langsung dengan rekening bank atau penyedia QRIS.
- Penyerahan uang tunai dari Kasir kepada Keuangan masih dilakukan di luar aplikasi; modul setoran kasir belum tersedia.
- Retur dan refund untuk transaksi yang sudah dibayar belum memiliki workflow tersendiri. Pembatalan langsung hanya diperbolehkan sebelum pembayaran dikonfirmasi.
- Laporan arus dana Keuangan bersifat indikatif dan belum menggantikan rekonsiliasi kas/bank atau sistem akuntansi penuh.

## Status pengembangan

Branch `feature/rbac-approval-workflows` disiapkan untuk ditinjau melalui Pull Request sebelum digabungkan ke `main`. Pengujian otomatis dan manual perlu ditinjau kembali pada lingkungan target sebelum deployment produksi.
