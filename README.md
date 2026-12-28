# Warung Bu Ros

Sistem Informasi Penjualan dan Inventaris berbasis web untuk mencatat transaksi, stok, dan utang pelanggan.

## Pengguna

Aplikasi ini memakai dua peran:

- **Owner:** Bu Ros, dengan akses ke semua halaman.

## Fitur

- **Login** dengan password terenkripsi (hash).
- **Dashboard:** ringkasan penjualan hari ini, total sisa utang, 5 transaksi terbaru, dan pengingat utang (terlambat, jatuh tempo hari ini, atau besok).
- **Menu & Inventaris:** tambah, ubah, hapus, dan cari menu/barang beserta stoknya.
- **Transaksi:** pembayaran lunas atau utang, stok berkurang otomatis.
- **Struk:** bukti transaksi yang bisa dicetak.
- **Utang Pelanggan:** pembayaran sekaligus atau cicilan, beserta riwayatnya.
- **Laporan Penjualan:** filter periode dan ekspor CSV (bisa dibuka di Excel).
- **Manajemen Pengguna:** menambah akun Owner.

## Hak Akses

| Halaman | Owner | Petugas |
|---|:---:|:---:|
| Dashboard | Ya | Ya |
| Transaksi dan Struk | Ya | Ya |
| Utang Pelanggan | Ya | Ya |
| Menu & Inventaris | Ya | Tidak |
| Laporan Penjualan | Ya | Tidak |
| Manajemen Pengguna | Ya | Tidak |

## Teknologi

- PHP (PDO)
- MySQL / MariaDB
- Bootstrap 5.3.3 dan Bootstrap Icons (dari CDN, perlu internet)
- CSS dan JavaScript

## Cara Menjalankan

1. Pasang [XAMPP](https://www.apachefriends.org/).
2. Clone project ke folder `htdocs` dengan nama folder **`Aplikasi POS Bu Ros`**:

   ```powershell
   cd C:\xampp\htdocs
   git clone https://github.com/Mrafiis/tugas-rpl.git "Aplikasi POS Bu Ros"
   ```

3. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
4. Buka `http://localhost/phpmyadmin`, buat database `db_warung_buros`, lalu impor file `db_warung_buros.sql`. File ini tidak ada di repository, jadi minta ke anggota tim.
5. Sesuaikan `config/database.php` jika username atau password MySQL berbeda (bawaan: `root` tanpa password).
6. Buka `http://localhost/Aplikasi%20POS%20Bu%20Ros/`.

Nama folder harus sama dengan `BASE_URL` di `config/app.php`.

Akun login tersimpan di tabel `users`. Minta username dan password ke anggota tim.

## Struktur Folder

```
├── assets/            CSS dan JavaScript
├── config/            Pengaturan URL dasar dan database
├── includes/          Header, sidebar, footer, cek login
├── pages/             Menu, transaksi, struk, utang, laporan, pengguna
├── dashboard.php
├── index.php
├── login.php
├── logout.php
└── test_database.php  Cek koneksi database
```

## Keterbatasan Saat Ini

- Akun yang ditambahkan lewat aplikasi selalu berperan Owner, jadi akun Petugas belum bisa dibuat dari aplikasi.
- Menu **Menu** dan **Laporan Penjualan** tetap tampil untuk Petugas, walaupun aksesnya ditolak.
- Belum ada fitur lupa atau ganti password.
- Path `script.js` di `includes/footer.php` masih mengarah ke `/warung-buros/`, sehingga tombol sidebar di layar kecil belum berfungsi.

## Tim Pengembang

| Nama | NIM | Peran |
|---|---|---|
| Meisya Salsabila | 2441026 | Pewawancara dan Pemeriksa Data |
| Muhammad Rafi Istikharus Sadat |2441031 | Analisis Kebutuhan dan Penyusun Instrumen |
| Rizqi Maulana Nugraha | 2441082 | Dokumentator dan Pengamat Proses |
|Siti Nur Agnia |2441044 | Koordinator |