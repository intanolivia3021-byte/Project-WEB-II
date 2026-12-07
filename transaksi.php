
<?php
require_once "koneksi.php";

$pesan = "";
$hasil = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_barang = (int) $_POST["id_barang"];
    $jumlah = (int) $_POST["jumlah"];
    $bayar = (int) $_POST["bayar"];

    mysqli_begin_transaction($koneksi);

    try {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT * FROM barang WHERE id_barang = ? FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, "i", $id_barang);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $barang = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$barang || $jumlah <= 0) {
            throw new Exception("Barang atau jumlah tidak valid.");
        }

        if ($barang["stok"] < $jumlah) {
            throw new Exception("Stok barang tidak mencukupi.");
        }

        $harga = (int) $barang["harga"];
        $total = $harga * $jumlah;

        if ($bayar < $total) {
            throw new Exception("Uang pembayaran masih kurang.");
        }

        $kembalian = $bayar - $total;

        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO penjualan (total, bayar, kembalian)
             VALUES (?, ?, ?)"
        );
        mysqli_stmt_bind_param(
            $stmt, "iii", $total, $bayar, $kembalian
        );
        mysqli_stmt_execute($stmt);

        $id_penjualan = mysqli_insert_id($koneksi);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO detail_penjualan
             (id_penjualan, id_barang, jumlah, harga, subtotal)
             VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param(
            $stmt, "iiiii",
            $id_penjualan, $id_barang, $jumlah, $harga, $total
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE barang SET stok = stok - ?
             WHERE id_barang = ?"
        );
        mysqli_stmt_bind_param(
            $stmt, "ii", $jumlah, $id_barang
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($koneksi);

        $hasil = [
            "id" => $id_penjualan,
            "nama" => $barang["nama_barang"],
            "jumlah" => $jumlah,
            "total" => $total,
            "bayar" => $bayar,
            "kembalian" => $kembalian
        ];

    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        $pesan = $e->getMessage();
    }
}

$daftar = mysqli_query(
    $koneksi,
    "SELECT * FROM barang WHERE stok > 0 ORDER BY nama_barang"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Kasir</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 25px;
        }
        .container {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }
        input, select {
            width: 100%;
            padding: 10px;
            margin: 8px 0 15px;
            box-sizing: border-box;
        }
        button, a {
            display: inline-block;
            padding: 10px 15px;
            background: #15803d;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .hasil {
            background: #dcfce7;
            padding: 15px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Transaksi Kasir</h2>

    <?php if ($pesan !== "") : ?>
        <p><?= htmlspecialchars($pesan); ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Pilih Barang</label>
        <select name="id_barang" required>
            <option value="">-- Pilih Barang --</option>
            <?php while ($b = mysqli_fetch_assoc($daftar)) : ?>
                <option value="<?= $b['id_barang']; ?>">
                    <?= htmlspecialchars($b['nama_barang']); ?>
                    - Rp <?= number_format($b['harga'], 0, ',', '.'); ?>
                    (Stok: <?= $b['stok']; ?>)
                </option>
            <?php endwhile; ?>
        </select>

        <label>Jumlah Beli</label>
        <input type="number" name="jumlah" min="1" required>

        <label>Uang Bayar (Rp)</label>
        <input type="number" name="bayar" min="0" required>

        <button type="submit">Proses Transaksi</button>
        <a href="index.php">Kembali</a>
    </form>

    <?php if ($hasil !== null) : ?>
        <div class="hasil">
            <h3>Transaksi Berhasil!</h3>
            <p>No. Transaksi: <?= $hasil['id']; ?></p>
            <p>Barang: <?= htmlspecialchars($hasil['nama']); ?></p>
            <p>Jumlah: <?= $hasil['jumlah']; ?></p>
            <p>Total: Rp <?= number_format($hasil['total'], 0, ',', '.'); ?></p>
            <p>Bayar: Rp <?= number_format($hasil['bayar'], 0, ',', '.'); ?></p>
            <p>Kembalian: Rp <?= number_format($hasil['kembalian'], 0, ',', '.'); ?></p>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
