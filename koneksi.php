<?php
$koneksi = mysqli_connect(
    "localhost",
    "root",
    "",
    "db_minimarket"
);

if (!$koneksi) {
    die("Koneksi database gagal: " .
        mysqli_connect_error());
}
?>