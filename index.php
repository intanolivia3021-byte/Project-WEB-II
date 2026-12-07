
<?php
require_once "koneksi.php";

$query = mysqli_query(
    $koneksi,
    "SELECT * FROM barang ORDER BY id_barang DESC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir Minimarket</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 25px;
        }
        .container {
            max-width: 950px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }
        h1 { color: #166534; }
        a, button {
            display: inline-block;
            background: #15803d;
            color: white;
            padding: 10px 14px;
            text-decoration: none;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }
        th { background: #dcfce7; }
    </style>
</head>
<body>
<div class="container">
    <h1>Kasir Minimarket</h1>
    <p>Selamat datang di aplikasi kasir minimarket.</p>

    <a href="tambah_barang.php">+ Tambah Barang</a>
    <a href="transaksi.php">Transaksi Kasir</a>

    <h2>Daftar Barang</h2>

    <table>
        <tr>
            <th>No.</th>
            <th>Kode</th>
            <th>Nama Barang</th>
            <th>Harga</th>
            <th>Stok</th>
        </tr>

        <?php $no = 1; ?>
        <?php while ($barang = mysqli_fetch_assoc($query)) : ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= htmlspecialchars($barang['kode_barang']); ?></td>
            <td><?= htmlspecialchars($barang['nama_barang']); ?></td>
            <td>Rp <?= number_format($barang['harga'], 0, ',', '.'); ?></td>
            <td><?= $barang['stok']; ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>
</body>
</html>
