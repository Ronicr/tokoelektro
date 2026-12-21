# RBAC & Workflow Approval — Toko Elektro

Dokumen ini menjelaskan perubahan pada branch `feature/rbac-approval-workflows`.

## 1. Role dan tanggung jawab

| Role | Boleh | Tidak boleh |
|---|---|---|
| `admin` | Monitoring dashboard, melihat data produk/penjualan/stok, menyetujui/menolak produk dan restock tahap pertama, mengelola akun staf, melihat audit log | Membuat penjualan, menerima barang, mengubah stok manual, memverifikasi pembayaran, melakukan packing |
| `gudang` | Mengajukan produk, mengelola data fisik, membuat pengajuan restock, menerima barang yang sudah dibayar, stok opname, packing/pengiriman | Memverifikasi pembayaran, menyetujui pengajuan, membuat transaksi kasir |
| `keuangan` | Memverifikasi pembayaran pelanggan, menyetujui/menolak pencairan restock, mengunggah bukti supplier, mengelola biaya dan laporan keuangan | Mengubah stok, mengajukan restock, membuat transaksi POS, melakukan pengiriman |
| `kasir` | Mencatat penjualan toko dan pesanan online masuk, memilih serial/IMEI, mengelola data pelanggan, mencetak invoice, melihat transaksi miliknya | Mengubah stok, menyetujui produk/restock, memverifikasi pembayaran, mengemas/mengirim |

Admin mendapat akses baca/monitoring untuk penjualan dan stok; operasi harian tetap pada staf pemilik proses.

## 2. State machine

### Produk

`Gudang input -> PENDING_ADMIN -> Admin: ACTIVE | REJECTED`

- Produk lama diberi default `ACTIVE` saat migrasi agar katalog lama tetap dapat digunakan.
- Produk baru dan perubahan data master produk kembali menjadi `PENDING_ADMIN`.
- Hanya produk `ACTIVE` serta `is_active=true` yang boleh muncul pada POS.
- Produk baru memiliki stok awal nol. Penambahan stok dilakukan saat penerimaan restock saja.

### Restock

`SUBMITTED_TO_ADMIN -> ADMIN_APPROVED -> FINANCE_APPROVED -> RECEIVED`

Cabang penolakan: `ADMIN_REJECTED` atau `FINANCE_REJECTED`.

- Keuangan hanya memproses `ADMIN_APPROVED`.
- Bukti pembayaran supplier wajib diunggah saat persetujuan Keuangan.
- Gudang hanya menerima `FINANCE_APPROVED`.
- Perubahan status ke `RECEIVED`, stock movement, perubahan stok, dan pembuatan serial/IMEI berada dalam satu transaksi database.
- Status yang sudah terminal tidak dapat disetujui atau diterima ulang.

### Penjualan

`PENDING_PAYMENT -> PAID -> PACKING -> SHIPPED -> COMPLETED`

- Pembuatan pesanan mengunci produk, memeriksa stok tersedia, dan mengreservasi unit tanpa mengurangi stok fisik.
- Bukti bayar wajib dilampirkan. Pembayaran diverifikasi oleh Keuangan.
- Saat Keuangan mengubah status menjadi `PAID`, reservasi dilepas dan stok fisik dikurangi.
- Gudang hanya dapat memulai packing dari `PAID`, mengirim dari `PACKING`, lalu menandai selesai dari `SHIPPED`.
- Pembatalan langsung hanya tersedia untuk pesanan sebelum diverifikasi. Pembatalan/refund setelah `PAID` tidak disamakan dengan void transaksi; proses retur/refund Keuangan tersendiri belum termasuk perubahan ini.

### Serial number / IMEI

- Nomor seri unik secara global.
- Status unit: `AVAILABLE`, `RESERVED`, `SOLD`, `DAMAGED`, `LOST`.
- Penerimaan restock produk serialized harus mengisi tepat satu serial untuk setiap unit.
- Penjualan produk serialized harus memilih serial berstatus `AVAILABLE` sejumlah kuantitas.
- Stok opname serialized harus menyebut serial yang dikeluarkan dan alasannya (`DAMAGED` atau `LOST`).

## 3. Penerapan di lingkungan yang sudah berisi data

**Jangan jalankan `php artisan migrate:fresh` pada database aktif.** Perintah itu menghapus tabel dan data.

1. Backup database MySQL/MariaDB terlebih dahulu dari phpMyAdmin atau dengan `mysqldump`.
2. Pastikan branch sudah di-checkout dan dependency sesuai `composer.lock`.
3. Jalankan pemeriksaan rencana migrasi: `php artisan migrate --pretend`.
4. Periksa backup dan output rencana migrasi.
5. Jalankan migrasi tambahan: `php artisan migrate`.
6. Pastikan storage file dapat ditulis dan bukti bayar disimpan pada disk private.
7. Login dengan akun uji untuk setiap role. Pastikan semua akun staf memiliki nilai role yang tepat dan `is_active=true`.

Migration baru bersifat additive: menambah kolom dan tabel; produk lama diberi status `ACTIVE`, data penjualan historis `completed/cancelled` dinormalisasi menjadi huruf besar. Tetap lakukan backup karena migrasi schema pada database aktif harus diuji di salinan database terlebih dahulu.

## 4. Pengujian otomatis

Jalankan setelah konfigurasi database test tersedia:

```bash
php artisan test --filter=WorkflowRoleAccessTest
php artisan test --filter=WorkflowStateMachineTest
php artisan test
```

Kelas tes baru memeriksa batas akses Admin, Gudang, Keuangan, Kasir dan menolak beberapa lompatan status. Hasil tes harus diperiksa pada mesin proyek dengan versi PHP/dependency yang sama sebelum merge.

## 5. Checklist uji manual

### Produk
- [ ] Gudang membuat produk; status awal `PENDING_ADMIN`, stok 0.
- [ ] Produk pending tidak tampil di POS dan tidak dapat ditambahkan melalui request yang dimanipulasi.
- [ ] Admin menyetujui; produk menjadi `ACTIVE` dan baru tampil di POS.
- [ ] Admin menolak dengan alasan; status `REJECTED`, produk tidak dapat dijual.
- [ ] Gudang memperbaiki dan mengajukan ulang; status kembali `PENDING_ADMIN`.
- [ ] Admin tidak dapat membuat/mengubah produk operasional.

### Restock
- [ ] Gudang membuat pengajuan; status `SUBMITTED_TO_ADMIN`, stok tetap.
- [ ] Keuangan mencoba menyetujui sebelum Admin; harus ditolak (HTTP 422/validasi).
- [ ] Admin menyetujui; status `ADMIN_APPROVED`, muncul pada antrean Keuangan.
- [ ] Admin menolak; status `ADMIN_REJECTED` dan alasan tercatat.
- [ ] Keuangan menyetujui setelah Admin dan mengunggah bukti; status `FINANCE_APPROVED`, stok tetap.
- [ ] Gudang mencoba menerima sebelum `FINANCE_APPROVED`; harus ditolak.
- [ ] Gudang menerima barang; status `RECEIVED`, stok bertambah tepat satu kali dan stock movement tercatat.
- [ ] Request penerimaan kedua kali harus ditolak; stok tidak bertambah lagi.
- [ ] Untuk produk IMEI, jumlah serial harus tepat, unik, dan tidak pernah dipakai.

### Penjualan
- [ ] Kasir membuat transaksi POS; status `PENDING_PAYMENT`, stok direservasi tetapi stok fisik belum berkurang.
- [ ] Kasir menandai sumber pesanan ONLINE; channel tersimpan sebagai `ONLINE`.
- [ ] Keuangan tanpa bukti bayar yang benar tidak dapat memverifikasi.
- [ ] Keuangan memverifikasi; status `PAID`, stok fisik berkurang satu kali.
- [ ] Gudang mencoba packing saat `PENDING_PAYMENT`; harus ditolak.
- [ ] Gudang mengemas `PAID`; status `PACKING`.
- [ ] Gudang memasukkan nomor resi; status `SHIPPED`.
- [ ] Gudang menandai selesai; status `COMPLETED`.
- [ ] Untuk produk IMEI, serial harus sesuai kuantitas dan status akhir menjadi `SOLD`.
- [ ] Keuangan/Kasir/Gudang tidak dapat mengakses endpoint role lain.

### Audit dan laporan
- [ ] Persetujuan/penolakan produk dan restock tercatat pada audit log.
- [ ] Aksi mutasi HTTP pengguna tercatat.
- [ ] Omzet hanya menghitung transaksi yang sudah `PAID` sampai `COMPLETED`.
- [ ] Pembelian restock tercatat sebagai arus kas keluar pada tanggal persetujuan Keuangan.
- [ ] Unit barang masuk dihitung pada tanggal Gudang mengonfirmasi `RECEIVED`.
- [ ] Laporan pembelian dan ekspor CSV memuat pembelian lama serta restock baru.

## 6. Batas cakupan yang perlu diketahui

- Kanal `ONLINE` pada tahap ini berarti Kasir memasukkan pesanan online yang diterima dari kanal luar ke workflow internal. Website checkout publik, akun pembeli, payment gateway, webhook, dan integrasi marketplace belum dibuat.
- Workflow retur/refund setelah pembayaran `PAID` belum dibuat. Pesanan berbayar tidak dapat dibatalkan melalui void sederhana agar stok dan arus kas tidak salah.
- Bukti pembayaran pelanggan dan supplier disimpan pada storage aplikasi. Pastikan disk yang dipakai bersifat private dan akses dilakukan melalui endpoint unduhan yang terproteksi.
- Ekspor arus kas pada laporan Keuangan bersifat indikatif; rekonsiliasi saldo awal kas/bank, biaya transfer, utang supplier dan refund membutuhkan sumber data akuntansi tambahan.
