<?php
declare(strict_types=1);

require_once 'koneksi.php';

wajib_post_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    set_pesan('danger', 'ID karyawan tidak valid.');
    header('Location: index.php#karyawan');
    exit;
}

$stmt = $conn->prepare("DELETE FROM karyawan WHERE id = ?");

if (!$stmt) {
    set_pesan('danger', 'Gagal menyiapkan penghapusan data karyawan.');
    header('Location: index.php#karyawan');
    exit;
}

$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        set_pesan('success', 'Data karyawan berhasil dihapus.');
    } else {
        set_pesan('warning', 'Data karyawan tidak ditemukan.');
    }
} elseif ($conn->errno === 1451) {
    set_pesan('warning', 'Karyawan tidak dapat dihapus karena sudah memiliki riwayat penggajian.');
} else {
    set_pesan('danger', 'Data karyawan gagal dihapus.');
}

$stmt->close();

header('Location: index.php#karyawan');
exit;