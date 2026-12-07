<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

$dbHost = "localhost";
$dbUser = "root";
$dbPass = "";
$dbName = "db_penggajian";

$conn = new mysqli($dbHost,$dbUser, $dbPass,$dbName);

if ($conn->connect_error) {
    die(
        "Koneksi database gagal. Periksa konfigurasi pada koneksi.php: " .
        htmlspecialchars($conn->connect_error, ENT_QUOTES, 'UTF-8')
    );
}

$conn->set_charset("utf8mb4");

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah(int|float|string $angka): string
{
    return "Rp " . number_format((float)$angka, 0, ',', '.');
}

function set_pesan(string $jenis, string$isi): void
{
    $_SESSION['pesan'] = [
        'jenis' => $jenis,
        'isi'   => $isi
    ];
}

function tampil_pesan(): void
{
    if (!empty($_SESSION['pesan'])) {$p = $_SESSION['pesan'];$jenisValid = ['success', 'danger', 'warning', 'info'];
        $jenis = in_array($p['jenis'], $jenisValid, true) ?$p['jenis'] : 'info';

        echo '<div class="alert alert-' . e($jenis) . ' alert-dismissible fade show" role="alert">';
        echo e($p['isi']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>';
        echo '</div>';

        unset($_SESSION['pesan']);
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_valid(): bool
{
    return isset($_POST['csrf_token'],$_SESSION['csrf_token']) &&
        hash_equals($_SESSION['csrf_token'], (string)$_POST['csrf_token']);
}

function wajib_post_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman dan coba lagi.');
    }
}

/**
 * Mengecek apakah tanggal penggajian berada pada bulan berjalan atau bulan sebelumnya.
 * Mengembalikan true jika valid, false jika berada di bulan yang akan datang.
 */
function tanggal_gaji_diizinkan(DateTimeImmutable $tanggalGaji, ?DateTimeImmutable $patokanHariIni = null): bool
{
    $patokan =$patokanHariIni ?? new DateTimeImmutable('today');
    $akhirBulanIni =$patokan->modify('last day of this month');

    return $tanggalGaji <=$akhirBulanIni;
}