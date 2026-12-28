# Warung Bu Ros

Sistem Informasi Penjualan dan Inventaris berbasis web untuk mencatat transaksi, stok, dan utang pelanggan.

## Pengguna

Aplikasi ini memakai dua peran:

- **Owner:** Bu Ros, dengan akses ke semua halaman. Cukup satu akun.
- **Petugas:** Pegawai atau anak Bu Ros, untuk transaksi dan utang pelanggan.

## Fitur

- **Login** dengan password terenkripsi (hash).
- **Lupa Password:** ganti password dengan kode OTP lewat WhatsApp (berlaku 5 menit).
- **Dashboard:** ringkasan penjualan hari ini, total sisa utang, 5 transaksi terbaru, dan pengingat utang (terlambat, jatuh tempo hari ini, atau besok).
- **Menu & Inventaris:** tambah, ubah, hapus, dan cari menu/barang beserta stoknya.
- **Transaksi:** pembayaran lunas atau utang, stok berkurang otomatis.
- **Struk:** bukti transaksi yang bisa dicetak.
- **Utang Pelanggan:** pembayaran sekaligus atau cicilan, beserta riwayatnya. Dilengkapi pencarian dan paging (5-10 baris).
- **Laporan Penjualan:** filter periode dan ekspor CSV (bisa dibuka di Excel).
- **Manajemen Pengguna:** daftar akun, pencarian dan paging, menambah serta menghapus akun Petugas. Akun yang sudah punya riwayat dinonaktifkan sehingga histori tetap ada.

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
   Setelah itu jalankan `database/lupa_password.sql` sekali, isi kolom `no_hp` di tabel `users`, dan pastikan hanya akun Bu Ros yang berperan `owner`.
5. Sesuaikan `config/database.php` jika username atau password MySQL berbeda (bawaan: `root` tanpa password).
6. Buka `http://localhost/Aplikasi%20POS%20Bu%20Ros/`.

Nama folder harus sama dengan `BASE_URL` di `config/app.php`.

Untuk mengirim OTP ke WhatsApp, buat file `config/wa.php` berisi `<?php define("WA_TOKEN", "token_fonnte");`. Tanpa token, OTP hanya ditulis ke log error (mode tes). Jangan unggah file ini ke GitHub.

Akun login tersimpan di tabel `users`. Minta username dan password ke anggota tim.

## Struktur Folder

```
├── assets/            CSS dan JavaScript
├── config/            Pengaturan URL dasar dan database
├── includes/          Header, sidebar, footer, cek login
├── pages/             Menu, transaksi, struk, utang, laporan, pengguna
├── database/          SQL untuk fitur lupa password
├── dashboard.php
├── index.php
├── login.php
├── logout.php
├── lupa_password.php
└── test_database.php  Cek koneksi database
```

## Keterbatasan Saat Ini

- Petugas masih melihat menu **Menu** dan **Laporan Penjualan** (muncul pop-up akses terbatas saat diklik).
- Menu/barang yang sudah pernah terjual tidak bisa dihapus.
- Setiap transaksi dengan nama pelanggan membuat data pelanggan baru.
- Nomor WhatsApp akun yang sudah ada hanya bisa diubah lewat database.

## Tim Pengembang

| Nama | NIM | Peran |
|---|---|---|
| Meisya Salsabila | 2441026 | Pewawancara dan Pemeriksa Data |
| Muhammad Rafi Istikharus Sadat |2441031 | Analisis Kebutuhan dan Penyusun Instrumen |
| Rizqi Maulana Nugraha | 2441082 | Dokumentator dan Pengamat Proses |
|Siti Nur Agnia |2441044 | Koordinator |