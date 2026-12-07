
<?php
require_once "koneksi.php";

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $kode = trim($_POST["kode_barang"]);
    $nama = trim($_POST["nama_barang"]);
    $harga = (int) $_POST["harga"];
    $stok = (int) $_POST["stok"];

    if ($kode === "" || $nama === "" || $harga <= 0 || $stok < 0) {
        $pesan = "Data tidak valid. Periksa kembali isian.";
    } else {
        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO barang (kode_barang, nama_barang, harga, stok)
             VALUES (?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt, "ssii", $kode, $nama, $harga, $stok
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: index.php");
            exit;
        } else {
            $pesan = "Gagal menyimpan. Pastikan kode barang belum digunakan.";
        }

        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Barang</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 25px;
        }
        .container {
            max-width: 500px;
            margin: auto;
            padding: 25px;
            background: white;
            border-radius: 10px;
        }
        input {
            width: 100%;
            padding: 10px;
            margin: 8px 0 15px;
            box-sizing: border-box;
        }
        button, a {
            padding: 10px 15px;
            background: #15803d;
            color: white;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Tambah Barang</h2>

    <?php if ($pesan !== "") : ?>
        <p><?= htmlspecialchars($pesan); ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Kode Barang</label>
        <input type="text" name="kode_barang" required>

        <label>Nama Barang</label>
        <input type="text" name="nama_barang" required>

        <label>Harga (Rp)</label>
        <input type="number" name="harga" min="1" required>

        <label>Stok</label>
        <input type="number" name="stok" min="0" required>

        <button type="submit">Simpan Barang</button>
        <a href="index.php">Kembali</a>
    </form>
</div>
</body>
</html>
