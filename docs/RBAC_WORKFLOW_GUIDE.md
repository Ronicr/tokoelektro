# RBAC dan Alur Persetujuan — ElektroStok

Dokumen ini menjelaskan implementasi pada branch `feature/rbac-approval-workflows`. Panduan ini diselaraskan dengan alur pembayaran terbaru: **Kasir mengonfirmasi pembayaran pelanggan; Keuangan tidak menyetujui transaksi penjualan pelanggan.**

## 1. Peran dan tanggung jawab

| Role | Hak dan tanggung jawab | Batasan utama |
|---|---|---|
| `admin` | Mengelola akun staf; memantau dashboard, produk, stok, transaksi, dan laporan penjualan; menyetujui/menolak pengajuan produk; menyetujui/menolak restock tahap pertama; melihat audit log. | Tidak membuat transaksi Kasir, menerima barang, mengemas/mengirim, atau mengubah stok operasional harian. |
| `kasir` | Membuat transaksi POS dan mencatat pesanan online yang masuk; mengelola pelanggan; melihat transaksi miliknya; mencetak invoice; mengonfirmasi pembayaran pelanggan setelah memastikan dana diterima. | Tidak menyetujui produk/restock, mengubah stok, mengakses antrean Gudang atau laporan penjualan Admin, maupun mengemas/mengirim. |
| `gudang` | Mengelola kategori, data produk, pemasok, persediaan, stok opname, pengajuan dan penerimaan restock, serial/IMEI, packing, serta pengiriman pesanan online. | Tidak membuat transaksi Kasir, mengonfirmasi pembayaran pelanggan, atau menyetujui pengajuan restock. |
| `keuangan` | Menyetujui/menolak pendanaan restock setelah persetujuan Admin; mengunggah bukti pembayaran supplier; mengelola biaya operasional; melihat dashboard dan laporan keuangan serta ringkasan penerimaan online. | Tidak mengonfirmasi pembayaran pelanggan, mengakses laporan penjualan terperinci, mengubah stok, membuat transaksi Kasir, atau melakukan pengiriman. |

Admin mendapat akses monitoring dan persetujuan tertentu. Hak menjalankan aktivitas operasional tetap berada pada role pemilik proses.

## 2. Alur persetujuan produk

`Gudang mengajukan → PENDING_ADMIN → Admin menyetujui: ACTIVE / menolak: REJECTED`

- Produk baru dibuat dengan stok awal nol dan status nonaktif/pending.
- Produk yang belum disetujui tidak boleh muncul atau dijual melalui POS.
- Perubahan data master produk mengembalikan produk ke antrean persetujuan Admin.
- Produk lama diberi status `ACTIVE` saat migrasi untuk menjaga katalog lama tetap tersedia.

## 3. Alur restock

`SUBMITTED_TO_ADMIN → ADMIN_APPROVED → FINANCE_APPROVED → RECEIVED`

Cabang penolakan: `ADMIN_REJECTED` dan `FINANCE_REJECTED`.

1. Gudang membuat pengajuan pemasok, produk, kuantitas, dan harga satuan. Form menampilkan semua produk yang aktif dan telah disetujui Admin. Produk dengan stok habis/menipis dapat diprioritaskan, tetapi stok di atas minimum tidak menghalangi restock terencana. Stok belum bertambah saat pengajuan dibuat.
2. Admin meninjau pengajuan dan menyetujui atau menolak dengan alasan.
3. Keuangan hanya dapat menyetujui pendanaan setelah status `ADMIN_APPROVED`; bukti pembayaran supplier wajib diunggah.
4. Setelah `FINANCE_APPROVED`, Gudang dapat mengonfirmasi penerimaan barang.
5. Penerimaan mengubah status menjadi `RECEIVED`, menambah stok, mencatat stock movement, dan mencatat serial/IMEI jika dibutuhkan.
6. Penerimaan kedua kali atau lompatan status harus ditolak.

## 4. Alur penjualan dan pembayaran

### 4.1 POS / toko fisik

1. Kasir mencatat produk, kuantitas, pelanggan, dan metode pembayaran.
2. Sistem memeriksa ketersediaan stok dan serial, lalu membuat catatan transaksi dalam satu proses database.
3. Ketika Kasir menerima pembayaran pelanggan, workflow mengonfirmasi pembayaran oleh Kasir dan langsung mengubah status transaksi menjadi `COMPLETED`.
4. Stok fisik berkurang, reservasi dilepas, dan serial berubah menjadi `SOLD`.
5. Penyerahan uang tunai dari Kasir kepada Keuangan masih dicatat secara manual di luar aplikasi; modul setoran kasir belum tersedia.

Metode pembayaran POS mencakup tunai, transfer, QRIS, dan debit sesuai konfigurasi aplikasi. Untuk tunai, jumlah uang diterima dicatat untuk perhitungan kembalian.

### 4.2 ONLINE / pesanan dari kanal luar

1. Kasir mencatat pesanan online yang diterima dari kanal luar; metode yang diizinkan adalah transfer, QRIS, atau debit (tunai tidak tersedia).
2. Status awal adalah `PENDING_PAYMENT`. Stok dan serial direservasi; stok fisik belum berkurang.
3. Bukti pembayaran dapat dilampirkan, tetapi pada implementasi ini bersifat opsional. Aplikasi tidak memverifikasi mutasi bank atau QRIS secara otomatis.
4. Setelah memastikan dana benar-benar diterima bagian Keuangan, Kasir mengonfirmasi pembayaran.
5. Status berubah menjadi `PAID`; nilai pembayaran dan waktu konfirmasi dicatat, reservasi dilepas, stok fisik berkurang, dan serial menjadi `SOLD`.
6. Gudang hanya dapat memproses pesanan berstatus `PAID`: `PACKING → SHIPPED → COMPLETED`. Nomor resi dan waktu pengiriman disimpan.

### 4.3 Pembatalan dan retur

Admin dapat membatalkan pesanan yang masih `PENDING_PAYMENT`; reservasi stok dan serial dilepas. Transaksi yang sudah dibayar tidak boleh dibatalkan dengan void biasa. Workflow retur/refund setelah pembayaran belum termasuk implementasi ini.

## 5. Pengelolaan stok dan serial/IMEI

- Perhitungan stok tersedia memperhitungkan stok fisik dikurangi stok yang sedang direservasi.
- Transaksi menggunakan database transaction dan penguncian baris untuk mengurangi risiko dua proses memakai unit yang sama.
- Produk serial menggunakan status `AVAILABLE`, `RESERVED`, `SOLD`, `DAMAGED`, dan `LOST`.
- Jumlah serial yang dipilih pada penjualan harus sama dengan kuantitas produk.
- Serial yang sudah dipakai/terjual atau sedang dipesan tidak boleh dipilih kembali.
- Penerimaan barang serialized harus mencatat satu nomor seri untuk setiap unit.

## 6. Dashboard dan laporan

- **Admin:** ringkasan operasional, pemantauan transaksi dan produk, laporan penjualan, persediaan, pembelian, persetujuan, dan audit log sesuai menu yang tersedia.
- **Kasir:** ringkasan transaksi miliknya dan proses penjualan.
- **Gudang:** informasi produk, stok, pergerakan stok, restock dan antrean pemenuhan pesanan.
- **Keuangan:** penerimaan online agregat berdasarkan pembayaran yang dikonfirmasi Kasir, persetujuan restock yang menunggu, pembayaran supplier, biaya operasional, dan laporan keuangan.

Laporan Keuangan bukan laporan penjualan terperinci. Nilai arus dana online bersih bersifat indikatif: penerimaan online dikurangi biaya dan pembayaran pemasok. Nilai tersebut belum memasukkan setoran tunai POS, saldo awal, biaya bank, utang, atau refund.

## 7. Migrasi pada database yang telah berisi data

**Jangan jalankan `php artisan migrate:fresh` pada database aktif.** Perintah tersebut menghapus tabel dan data.

1. Buat backup MySQL/MariaDB dan pastikan file backup dapat dibaca.
2. Pastikan branch dan dependency telah diperbarui.
3. Jalankan `php artisan migrate --pretend` untuk meninjau rencana migrasi.
4. Uji migrasi pada salinan database terlebih dahulu jika memungkinkan.
5. Jalankan `php artisan migrate` hanya setelah backup dan rencana migrasi diperiksa.
6. Pastikan storage file privat dapat ditulis dan unduhan bukti dibatasi melalui endpoint aplikasi.
7. Pastikan seluruh akun staf memiliki role yang benar dan berstatus aktif.
8. Kredensial demo hanya untuk pengujian lokal; ganti sebelum deployment.

## 8. Pengujian otomatis

Perintah pengujian:

```bash
php artisan test --filter=WorkflowRoleAccessTest
php artisan test --filter=WorkflowStateMachineTest
php artisan test
```

Hasil yang dilaporkan dari lingkungan lokal pada 22 Desember 2026:

- **25 tests passed**
- **132 assertions passed**
- Durasi: **32,87 detik**

Tes fitur mencakup akses role, approval restock, penerimaan barang, transaksi POS otomatis selesai setelah pembayaran diterima Kasir, pembayaran online yang dikonfirmasi Kasir, larangan packing pesanan belum dibayar, dan pembatalan transaksi berbayar tanpa alur refund.

## 9. Hasil pengujian manual yang telah dilaporkan

Pengujian manual dilakukan pada aplikasi lokal dengan akun demo. Bukti yang disampaikan pengguna melalui hasil halaman aplikasi/invoice pada 22 Desember 2026.

| Skenario | Hasil yang dilaporkan |
|---|---|
| Admin login dan membuka dashboard | Berhasil |
| Admin membuka laporan penjualan | Berhasil |
| Kasir login | Berhasil |
| Invoice POS lama `INV-20261222-0001` dikonfirmasi Kasir dan berubah menjadi Selesai | Berhasil |
| Kasir membuka `/reports/sales` | Ditolak |
| Kasir membuat pesanan online `INV-20261222-0002` | Berhasil; awalnya `PENDING_PAYMENT` |
| Kanal online menonaktifkan metode tunai | Berhasil |
| Pesanan belum dikonfirmasi tidak masuk antrean Gudang | Sesuai aturan |
| Setelah konfirmasi Kasir, pesanan masuk antrean Gudang dengan status `PAID` | Berhasil |
| Gudang menjalankan packing, mengirim dengan nomor resi simulasi, dan menandai selesai | Berhasil |
| Invoice online menunjukkan status akhir `COMPLETED`, konfirmasi Kasir, pengemas, resi, dan waktu kirim | Berhasil |
| Keuangan membuka laporan penjualan | Ditolak |
| Keuangan membuka laporan Keuangan | Berhasil |

Pengujian produk dan restock pada sesi terdahulu juga melaporkan produk baru disetujui Admin, restock disetujui berjenjang, barang diterima Gudang, stok bertambah, dan serial tersedia tercatat. Pengujian penolakan produk/restock dan rekonsiliasi rekening nyata masih perlu dilakukan bila termasuk kriteria penerimaan proyek.

Nomor resi `SIM-RESI-20261222-0002` dan bukti pembayaran yang digunakan untuk simulasi bukan bukti pengiriman/pembayaran riil.

## 10. Batas cakupan dan pekerjaan lanjutan

- Website toko untuk pelanggan, pembuatan akun pelanggan, katalog publik dan checkout mandiri belum dibuat.
- Integrasi payment gateway, webhook bank/QRIS, dan rekonsiliasi otomatis belum dibuat.
- Kanal online dicatat oleh Kasir berdasarkan pesanan dari kanal luar.
- Modul setoran kasir untuk penyerahan tunai POS kepada Keuangan belum tersedia.
- Workflow retur/refund transaksi yang telah dibayar belum tersedia.
- Laporan keuangan masih ringkasan operasional dan bukan pengganti sistem akuntansi penuh.
- Sebelum produksi perlu pengujian keamanan, konfigurasi storage privat, penggantian kredensial demo, backup terjadwal, dan uji migrasi pada salinan database.

## 11. Status peninjauan dan rilis

Pull Request #7 telah berhasil di-squash merge ke `main` pada 22 Desember 2026. Commit merge `60874c5` telah ditarik ke lingkungan lokal dan pengujian otomatis pada branch `main` dilaporkan lulus. Pengujian manual inti POS, online, pemenuhan pesanan, dan batas akses role juga dilaporkan berhasil. Penggabungan kode ke `main` tidak sama dengan deployment ke server produksi; aplikasi masih perlu konfigurasi dan pengujian pada lingkungan target sebelum dirilis.
