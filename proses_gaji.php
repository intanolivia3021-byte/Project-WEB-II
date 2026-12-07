<?php
require_once 'koneksi.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function kembali($status)
{
    header('Location: index.php?status=' . rawurlencode($status) . '#penggajian');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#penggajian');
    exit;
}

// Validasi CSRF
$token = (string)($_POST['csrf_token'] ?? '');

if (
    !function_exists('csrf_token') ||
    $token === '' ||
    !hash_equals((string)csrf_token(), $token)
) {
    kembali('csrf');
}

// Ambil data form
$karyawanId = filter_input(
    INPUT_POST,
    'karyawan_id',
    FILTER_VALIDATE_INT
);

$tanggal = trim((string)($_POST['tanggal'] ?? ''));
$potonganInput = $_POST['potongan'] ?? null;

if (
    !$karyawanId ||
    $karyawanId < 1 ||
    $tanggal === '' ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) ||
    !is_numeric($potonganInput)
) {
    kembali('data');
}

// Validasi tanggal
$dt = DateTime::createFromFormat('!Y-m-d', $tanggal);
$errorsTanggal = DateTime::getLastErrors();

if (
    !$dt ||
    ($errorsTanggal !== false &&
        ($errorsTanggal['warning_count'] > 0 ||
         $errorsTanggal['error_count'] > 0)) ||
    $dt->format('Y-m-d') !== $tanggal
) {
    kembali('data');
}

// Bulan berjalan dan bulan sebelumnya boleh diproses.
// Bulan yang akan datang tidak boleh diproses.
$akhirBulanIni = new DateTimeImmutable('last day of this month');
$tanggalGaji = DateTimeImmutable::createFromMutable($dt);

if ($tanggalGaji > $akhirBulanIni) {
    header('Location: index.php?peringatan=bulan_depan&tanggal=' . rawurlencode($tanggal) . '#halaman-peringatan');
    exit;
}

// Validasi potongan
$potongan = (float)$potonganInput;

if (!is_finite($potongan) || $potongan < 0) {
    kembali('potongan');
}

try {

    $conn->begin_transaction();

    // Ambil data karyawan dan kunci barisnya
    $stmt = $conn->prepare("
        SELECT id, gaji_pokok, tunjangan
        FROM karyawan
        WHERE id = ?
        FOR UPDATE
    ");

    if (!$stmt) {
        throw new RuntimeException('Gagal mengambil data karyawan.');
    }

    $stmt->bind_param('i', $karyawanId);
    $stmt->execute();

    $karyawan = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$karyawan) {
        $conn->rollback();
        kembali('data');
    }

    $gajiPokok = (float)$karyawan['gaji_pokok'];
    $tunjangan = (float)$karyawan['tunjangan'];

    $totalKotor = $gajiPokok + $tunjangan;

    // Potongan tidak boleh melebihi total gaji
    if ($potongan > $totalKotor) {
        $conn->rollback();
        kembali('potongan');
    }

    // Ambil bulan dan tahun dari tanggal penggajian
    $bulan = (int)$tanggalGaji->format('m');
    $tahun = (int)$tanggalGaji->format('Y');

    /*
     * CEK PENGGAJIAN BULANAN
     *
     * Satu karyawan hanya boleh menerima
     * satu kali gaji dalam satu bulan.
     */

    $cek = $conn->prepare("
        SELECT id
        FROM penggajian
        WHERE karyawan_id = ?
          AND MONTH(tanggal) = ?
          AND YEAR(tanggal) = ?
        LIMIT 1
        FOR UPDATE
    ");

    if (!$cek) {
        throw new RuntimeException('Gagal memeriksa riwayat gaji.');
    }

    $cek->bind_param(
        'iii',
        $karyawanId,
        $bulan,
        $tahun
    );

    $cek->execute();

    $sudahDigaji = $cek->get_result()->fetch_assoc();
    $cek->close();

    // Jika sudah menerima gaji pada bulan tersebut
    if ($sudahDigaji) {
        $conn->rollback();
        kembali('duplikat');
    }

    // Hitung gaji bersih
    $gajiBersih = $totalKotor - $potongan;

    // Simpan data penggajian
    $insert = $conn->prepare("
        INSERT INTO penggajian
        (
            karyawan_id,
            tanggal,
            gaji_pokok,
            tunjangan,
            potongan,
            gaji_bersih
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    if (!$insert) {
        throw new RuntimeException('Gagal menyiapkan penyimpanan.');
    }

    $insert->bind_param(
        'isdddd',
        $karyawanId,
        $tanggal,
        $gajiPokok,
        $tunjangan,
        $potongan,
        $gajiBersih
    );

    if (!$insert->execute()) {
        $insert->close();
        throw new RuntimeException('Gagal menyimpan penggajian.');
    }

    $insert->close();

    $conn->commit();

    kembali('berhasil');

} catch (Throwable $e) {

    try {
        $conn->rollback();
    } catch (Throwable $ignored) {
        // Abaikan jika transaksi sudah tidak aktif.
    }

    error_log('Proses penggajian gagal: ' . $e->getMessage());

    kembali('gagal');
}