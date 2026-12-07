<?php
declare(strict_types=1);

require_once 'koneksi.php';

wajib_post_csrf();

$noInduk = strtoupper(trim((string)($_POST['no_induk'] ?? '')));
$nama = trim((string)($_POST['nama'] ?? ''));
$jabatan = trim((string)($_POST['jabatan'] ?? ''));

$gajiPokok = filter_var($_POST['gaji_pokok'] ?? null, FILTER_VALIDATE_FLOAT);
$tunjangan = filter_var($_POST['tunjangan'] ?? null, FILTER_VALIDATE_FLOAT);

if (
    $noInduk === '' ||
    $nama === '' ||
    $jabatan === '' ||
    $gajiPokok === false ||
    $tunjangan === false ||
    !is_finite($gajiPokok) ||
    !is_finite($tunjangan) ||
    $gajiPokok < 0 ||
    $tunjangan < 0
) {
    set_pesan('danger', 'Data karyawan tidak valid. Periksa kembali seluruh kolom isian.');
    header('Location: index.php#tambah-karyawan');
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO karyawan (no_induk, nama, jabatan, gaji_pokok, tunjangan)
    VALUES (?, ?, ?, ?, ?)
");

if (!$stmt) {
    set_pesan('danger', 'Gagal menyiapkan penyimpanan data karyawan.');
    header('Location: index.php#tambah-karyawan');
    exit;
}

$stmt->bind_param("sssdd", $noInduk, $nama, $jabatan, $gajiPokok, $tunjangan);

if ($stmt->execute()) {
    set_pesan('success', 'Data karyawan berhasil ditambahkan.');
} elseif ($conn->errno === 1062) {
    set_pesan('warning', 'Nomor induk karyawan sudah digunakan. Silakan gunakan nomor induk lain.');
} else {
    set_pesan('danger', 'Data karyawan gagal disimpan.');
}

$stmt->close();

header('Location: index.php#karyawan');
exit;