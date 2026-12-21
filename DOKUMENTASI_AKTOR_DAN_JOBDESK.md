# Pembagian Aktor dan Jobdesk ElektroStok

ElektroStok menggunakan empat peran dengan tanggung jawab dan batas akses yang berbeda.

## 1. Administrator (Admin)
**Fokus pekerjaan:** mengelola sistem dan mengawasi seluruh aktivitas toko.

- Membuat, mengubah, menonaktifkan, dan menghapus akun pengguna sesuai kebutuhan.
- Menentukan peran dan hak akses pengguna.
- Mengawasi data master produk, kategori, supplier, dan pelanggan.
- Memantau transaksi penjualan dan pembelian.
- Melihat laporan penjualan, pembelian, persediaan, dan keuangan.
- Membatalkan transaksi penjualan dengan menyimpan alasan pembatalan.
- Mengawasi aktivitas Kasir, Gudang, dan Keuangan.

## 2. Kasir
**Fokus pekerjaan:** melayani pelanggan dan memproses penjualan.

- Melayani pelanggan yang melakukan pembelian.
- Mencari dan memilih produk pada halaman POS.
- Memasukkan jumlah barang, diskon sesuai ketentuan, dan metode pembayaran.
- Memproses pembayaran tunai atau non-tunai.
- Menyimpan transaksi dan mencetak invoice.
- Mengelola data pelanggan.
- Melihat riwayat transaksi yang dibuat oleh akun Kasir tersebut.

**Batas akses:** tidak mencatat pembelian supplier, tidak melakukan penyesuaian stok, dan tidak mengelola biaya operasional.

## 3. Petugas Gudang
**Fokus pekerjaan:** memastikan ketersediaan dan ketepatan data persediaan.

- Mengelola data produk, kategori, serta supplier.
- Mencatat pembelian barang dari supplier.
- Memeriksa barang yang diterima dan mencatat jumlahnya.
- Memantau persediaan, stok minimum, stok menipis, dan stok habis.
- Mencatat penyesuaian stok dengan alasan yang jelas.
- Memeriksa kartu stok dan riwayat pergerakan barang.
- Menyusun laporan pembelian serta persediaan.

**Batas akses:** tidak memproses transaksi penjualan dan tidak mengelola biaya operasional toko.

## 4. Keuangan
**Fokus pekerjaan:** mengelola catatan pengeluaran dan memantau kondisi keuangan toko.

- Memeriksa rekap pendapatan dari transaksi penjualan berstatus selesai.
- Meninjau rincian penjualan, metode pembayaran, dan rekap transaksi per Kasir.
- Meninjau nilai pembelian barang dari supplier melalui laporan.
- Mencatat biaya operasional seperti listrik, air, internet, transportasi, gaji, sewa, perlengkapan, dan pemasaran.
- Memperbarui catatan biaya apabila terdapat koreksi.
- Mengelompokkan biaya operasional berdasarkan kategori dan periode.
- Memantau HPP barang yang terjual, laba kotor, serta estimasi laba operasional.
- Menyusun dan mencetak laporan keuangan harian atau bulanan.

**Batas akses:** Keuangan dapat membaca laporan penjualan dan pembelian, tetapi tidak dapat membuat transaksi POS, mencatat penerimaan pembelian, mengubah stok, mengelola produk, atau mengelola akun pengguna.

## Matriks hak akses

| Modul | Admin | Kasir | Gudang | Keuangan |
|---|---|---|---|---|
| Dashboard | Semua ringkasan | Penjualan sendiri | Persediaan | Keuangan |
| Manajemen pengguna | Kelola | — | — | — |
| Data pelanggan | Kelola | Kelola | — | — |
| Produk, kategori, supplier | Kelola | — | Kelola | — |
| POS dan transaksi penjualan | Kelola | Kelola | — | — |
| Riwayat penjualan | Semua | Milik sendiri | — | Laporan |
| Pembelian barang | Kelola | — | Kelola | Laporan |
| Persediaan dan kartu stok | Kelola | — | Kelola | — |
| Laporan penjualan | Lihat | — | — | Lihat |
| Laporan pembelian | Lihat | — | Lihat | Lihat |
| Laporan stok | Lihat | — | Lihat | — |
| Biaya operasional | Kelola | — | — | Kelola |
| Laporan keuangan | Lihat | — | — | Kelola |

## Dasar perhitungan laporan

1. **Omzet** = jumlah total penjualan yang selesai setelah diskon.
2. **HPP penjualan** = harga pokok barang dikalikan jumlah barang yang terjual.
3. **Laba kotor** = omzet dikurangi HPP penjualan.
4. **Estimasi laba operasional** = laba kotor dikurangi biaya operasional yang dicatat.

Nilai pembelian supplier ditampilkan secara terpisah. Nilai pembelian tidak dikurangkan lagi dari laba operasional karena HPP barang yang sudah terjual telah dihitung. Aplikasi belum mencatat status pelunasan utang supplier, sehingga laporan ini bukan laporan arus kas atau bukti pembayaran kepada supplier.

## Akun demo pengembangan

| Peran | Email | Password |
|---|---|---|
| Admin | admin@elektrostok.test | password |
| Kasir | kasir@elektrostok.test | password |
| Gudang | gudang@elektrostok.test | password |
| Keuangan | keuangan@elektrostok.test | password |

Akun demo hanya untuk pengujian lokal. Ganti password sebelum aplikasi digunakan pada lingkungan produksi.
