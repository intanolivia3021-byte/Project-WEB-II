Kumpulan Proyek Web PHP & MySQL (WEB II)

Repositori ini menggabungkan dua proyek aplikasi web berbasis PHP Native dan MySQL yang dirancang untuk kebutuhan operasional bisnis dan administrasi:

Aplikasi Kasir Minimarket (db_minimarket) — Sistem Point of Sale (POS) sederhana untuk pencatatan stok barang dan transaksi penjualan.

PAYROLL APP (db_penggajian) — Sistem Informasi Penggajian Karyawan berbasis Bootstrap 5.3 dengan fitur manajemen karyawan, kalkulasi gaji otomatis, dan validasi periode penggajian.

📁 Struktur Direktori

root-project/
├── kasir-minimarket/
│   ├── index.php             # Halaman utama, navigasi, & daftar inventaris barang
│   ├── koneksi.php           # Koneksi database db_minimarket
│   ├── tambah_barang.php     # Form & proses tambah data barang baru
│   └── transaksi.php         # Form & proses transaksi kasir serta pembaruan stok
│
├── payroll-app/
│   ├── index.php             # Dashboard ringkasan, data karyawan, form gaji, & riwayat
│   ├── koneksi.php           # Koneksi db_penggajian, session, helper format & CSRF
│   ├── tambah_karyawan.php   # Proses penambahan data karyawan baru
│   ├── hapus_karyawan.php    # Proses penghapusan data karyawan
│   └── proses_gaji.php       # Validasi bisnis, database locking, & simpan penggajian
│
└── README.md                 # Dokumentasi gabungan proyek


Catatan Penamaan File: Jika pada arsip awal file di proyek penggajian bernama index_2.php dan koneksi_2.php, ubah namanya menjadi index.php dan koneksi.php di dalam folder payroll-app/ agar seluruh tautan dan redirect berjalan normal.

🛒 1. Aplikasi Kasir Minimarket

Aplikasi Point of Sale (POS) ringan berbasis PHP prosedural dan mysqli untuk mengelola inventaris barang serta memproses transaksi penjualan ritel.

✨ Fitur Utama

Manajemen Inventaris (index.php, tambah_barang.php): Menampilkan daftar barang (kode_barang, nama_barang, harga, stok) serta form penambahan barang baru dengan validasi input dan prepared statement.

Transaksi Kasir (transaksi.php): Memilih barang dengan stok tersedia (stok > 0), menghitung total belanja dan uang kembalian secara otomatis, serta menampilkan ringkasan transaksi berhasil.

Integritas Stok (ACID): Menggunakan mysqli_begin_transaction(), row locking (FOR UPDATE), mysqli_commit(), dan mysqli_rollback() untuk memastikan stok berkurang akurat dan mencegah stok minus.

🗄️ Skema Database (db_minimarket)

CREATE DATABASE IF NOT EXISTS db_minimarket;
USE db_minimarket;

CREATE TABLE barang (
    id_barang INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(50) NOT NULL UNIQUE,
    nama_barang VARCHAR(150) NOT NULL,
    harga INT NOT NULL,
    stok INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE penjualan (
    id_penjualan INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    total INT NOT NULL,
    bayar INT NOT NULL,
    kembalian INT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE detail_penjualan (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_penjualan INT NOT NULL,
    id_barang INT NOT NULL,
    jumlah INT NOT NULL,
    harga INT NOT NULL,
    subtotal INT NOT NULL,
    FOREIGN KEY (id_penjualan) REFERENCES penjualan(id_penjualan) ON DELETE CASCADE,
    FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE RESTRICT
) ENGINE=InnoDB;


💼 2. PAYROLL APP (Sistem Informasi Penggajian Karyawan)

Aplikasi pengelolaan data karyawan dan penggajian bulanan berbasis PHP 8+ (declare(strict_types=1)), MySQL (mysqli OOP), dan antarmuka responsif Bootstrap 5.3.

✨ Fitur Utama

Dashboard Ringkasan: Menampilkan total karyawan aktif, jumlah transaksi penggajian bulan berjalan, akumulasi total gaji bersih bulanan, serta fitur cetak halaman (window.print()).

Manajemen Karyawan (tambah_karyawan.php, hapus_karyawan.php): Menambahkan karyawan (no_induk, nama, jabatan, gaji_pokok, tunjangan), pencarian cepat, dan penghapusan aman (menolak penghapusan jika karyawan sudah memiliki riwayat penggajian).

Proses Penggajian & Validasi Ketat (proses_gaji.php):

Live Preview: Kalkulasi otomatis gaji bersih (gaji_pokok + tunjangan - potongan) secara real-time sebelum disimpan.

Validasi Periode & Duplikasi: Hanya mengizinkan pemrosesan gaji untuk bulan berjalan dan bulan sebelumnya (menolak bulan mendatang), serta membatasi maksimal 1 kali penggajian per karyawan dalam 1 bulan.

Validasi Potongan: Menolak potongan negatif atau potongan yang melebihi total gaji kotor.

Riwayat & Filter: Filter riwayat penggajian berdasarkan bulan, tahun, dan kata kunci pencarian karyawan.

Keamanan Lanjutan: Dilengkapi proteksi CSRF Token, sanitasi output anti-XSS, Prepared Statements, FOR UPDATE row-locking, dan zona waktu Asia/Jakarta.

🗄️ Skema Database (db_penggajian)

CREATE DATABASE IF NOT EXISTS db_penggajian 
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_penggajian;

CREATE TABLE karyawan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_induk VARCHAR(50) NOT NULL UNIQUE,
    nama VARCHAR(150) NOT NULL,
    jabatan VARCHAR(100) NOT NULL,
    gaji_pokok DECIMAL(15, 2) NOT NULL DEFAULT 0,
    tunjangan DECIMAL(15, 2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE penggajian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    karyawan_id INT NOT NULL,
    tanggal DATE NOT NULL,
    gaji_pokok DECIMAL(15, 2) NOT NULL,
    tunjangan DECIMAL(15, 2) NOT NULL,
    potongan DECIMAL(15, 2) NOT NULL DEFAULT 0,
    gaji_bersih DECIMAL(15, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_penggajian_karyawan 
        FOREIGN KEY (karyawan_id) REFERENCES karyawan(id) 
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;


⚙️ Persyaratan Sistem & Instalasi

Persyaratan Sistem

Web Server: Apache / Nginx (XAMPP, Laragon, WAMP, atau MAMP)

PHP: Versi 8.0 atau lebih baru (diperlukan untuk fitur strict typing dan union types pada PAYROLL APP)

Database: MySQL 5.7+ atau MariaDB 10.3+

Koneksi Internet: Diperlukan pada PAYROLL APP untuk memuat aset CDN Bootstrap 5.3 dan Bootstrap Icons.

Langkah Instalasi

Salin Folder Proyek ke direktori root web server Anda (misalnya C:\xampp\htdocs\ atau C:\laragon\www\).

Aktifkan Layanan Apache dan MySQL melalui control panel web server.

Impor Database: Buka http://localhost/phpmyadmin, lalu jalankan skrip SQL untuk db_minimarket dan db_penggajian di atas.

Cek Konfigurasi Koneksi: Pastikan pengaturan host (localhost), user (root), dan password ("") pada masing-masing file koneksi.php sesuai dengan konfigurasi MySQL lokal Anda.

Jalankan di Browser:

Kasir Minimarket: http://localhost/kasir-minimarket/

PAYROLL APP: http://localhost/payroll-app/