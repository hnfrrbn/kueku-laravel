# Kueku • Dapur Ibu — Sistem Pre-Order Bakery

Aplikasi web pemesanan kue berbasis **Pre-Order (PO)** dengan manajemen kuota slot harian *real-time*, metode pengambilan **Ambil di Rumah (Self-Pickup)**, pembayaran **QRIS & Transfer Bank**, konfirmasi otomatis via **WhatsApp**, serta **Dashboard Admin** dan laporan rekonsiliasi keuangan Excel.

---

## Fitur Utama

### Sisi Pelanggan (Storefront)
- **Katalog Menu & Varian Dinamis:** Pilihan kategori (*Brownies*, *Bolu Kukus*, *Bolu Pisang*), ukuran loyang/box, tambahan *topping*, minimal pemesanan, serta catatan khusus dapur.
- **Sistem Pre-Order (PO) & Kuota Slot Harian:** Pengaturan jam *cut-off* PO harian dan pembaruan sisa slot oven secara *real-time* untuk mencegah kelebihan kapasitas produksi.
- **Ambil di Rumah (Self-Pickup):** Pemilihan tanggal dan sesi waktu pengambilan beserta informasi alamat titik jemput (*pickup*) dan akses cepat menuju Google Maps.
- **Pembayaran QRIS & Transfer Bank + WhatsApp:** Instruksi pembayaran dengan hitung mundur 30 menit, kode pesanan otomatis (`KUE-2026-xxx`), serta tombol kirim rincian pesanan & bukti bayar langsung ke WhatsApp Admin.
- **Lacak Pesanan & Repeat Order:** Pelacakan status pesanan (*Menunggu Bayar*, *Diproses*, *Siap Diambil*, *Selesai*) dan pengisian ulang data pemesan secara otomatis dari riwayat transaksi terakhir.

### Dashboard Admin
- **Ringkasan Pendapatan & Rekap Metode Bayar:** Pemantauan omzet harian, bulanan, dan tahunan dengan pemisahan otomatis antara pemasukan **QRIS** dan **Transfer Bank**.
- **Manajemen Pesanan & Slot Harian:** Verifikasi pembayaran, pembaruan status pesanan, pemantauan kapasitas slot harian tiap menu, serta pengembalian kuota otomatis jika pesanan dibatalkan atau melewati batas waktu bayar.
- **Kelola Menu & Pengaturan Toko:** Tambah/edit menu, harga, foto produk, kuota harian, gambar QRIS resmi, nomor rekening, nomor WhatsApp toko, jam *cut-off* PO, alamat pengambilan, serta ubah kata sandi Admin.
- **Export Laporan Excel:** Unduh workbook laporan keuangan rekonsiliasi siap cetak dalam format `.xlsx`.

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.3+, Laravel 12
- **Database:** MySQL
- **Frontend:** Blade Templates, Tailwind CSS, Vanilla JavaScript, Vite
- **Export & Pengujian:** PhpSpreadsheet / Laravel Excel, PHPUnit Feature Testing

---

## Instalasi Lokal (Laragon)

1. **Clone repositori dan masuk ke direktori proyek:**
   ```bash
   git clone [https://github.com/hnfrrbn/kueku-laravel.git](https://github.com/hnfrrbn/kueku-laravel.git)
   cd kueku-laravel
