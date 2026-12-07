<?php
require_once 'koneksi.php';

// =========================
// RINGKASAN DASHBOARD
// =========================
$qKaryawan = $conn->query("SELECT COUNT(*) AS total FROM karyawan");
$totalKaryawan = (int)($qKaryawan->fetch_assoc()['total'] ?? 0);

$bulanIni = (int)date('m');
$tahunIni = (int)date('Y');

$stmt = $conn->prepare("
    SELECT COUNT(*) AS jumlah,
           COALESCE(SUM(gaji_bersih), 0) AS total_gaji
    FROM penggajian
    WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ?
");
$stmt->bind_param("ii", $bulanIni, $tahunIni);
$stmt->execute();
$dataBulan = $stmt->get_result()->fetch_assoc();
$stmt->close();

$totalTransaksi = (int)($dataBulan['jumlah'] ?? 0);
$totalGaji = (float)($dataBulan['total_gaji'] ?? 0);

// =========================
// DATA KARYAWAN & PENCARIAN
// =========================
$cariKaryawan = trim((string)($_GET['cari_karyawan'] ?? ''));

if ($cariKaryawan !== '') {
    $kataKaryawan = $conn->real_escape_string($cariKaryawan);
    $dataKaryawan = $conn->query("
        SELECT * FROM karyawan
        WHERE nama LIKE '%$kataKaryawan%'
           OR no_induk LIKE '%$kataKaryawan%'
           OR jabatan LIKE '%$kataKaryawan%'
        ORDER BY nama ASC
    ");
} else {
    $dataKaryawan = $conn->query("
        SELECT * FROM karyawan ORDER BY nama ASC
    ");
}

if (!$dataKaryawan) {
    die("Kesalahan data karyawan: " . e($conn->error));
}

// =========================
// FILTER RIWAYAT PENGGAJIAN
// =========================
$bulan = $_GET['bulan'] ?? '';
$tahun = $_GET['tahun'] ?? '';
$cari = trim((string)($_GET['cari'] ?? ''));

$sql = "
    SELECT p.*, k.no_induk, k.nama, k.jabatan
    FROM penggajian p
    INNER JOIN karyawan k ON p.karyawan_id = k.id
    WHERE 1=1
";

if ($bulan !== '' && ctype_digit((string)$bulan)
    && (int)$bulan >= 1 && (int)$bulan <= 12) {
    $sql .= " AND MONTH(p.tanggal) = " . (int)$bulan;
}

if ($tahun !== '' && ctype_digit((string)$tahun)) {
    $sql .= " AND YEAR(p.tanggal) = " . (int)$tahun;
}

if ($cari !== '') {
    $kata = $conn->real_escape_string($cari);
    $sql .= " AND (
        k.nama LIKE '%$kata%'
        OR k.no_induk LIKE '%$kata%'
        OR k.jabatan LIKE '%$kata%'
    )";
}

$sql .= " ORDER BY p.tanggal DESC, p.id DESC";
$riwayat = $conn->query($sql);

if (!$riwayat) {
    die("Kesalahan riwayat: " . e($conn->error));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PAYROLL APP - Sistem Informasi Penggajian Karyawan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: #f3f5f9;
            color: #1e293b;
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 14px;
            margin: 0;
        }

        .layout-wrap {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 225px;
            flex-shrink: 0;
            background: #081c3a;
            color: #cbd5e1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 20px 14px;
        }

        .brand-title {
            color: #ffffff;
            font-weight: 700;
            font-size: 16px;
            letter-spacing: 0.4px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 8px 18px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .menu-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #64748b;
            padding: 16px 10px 8px;
            font-weight: 700;
        }

        .nav-side {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .nav-side a {
            color: #cbd5e1;
            text-decoration: none;
            padding: 10px 12px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .nav-side a:hover {
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
        }

        .sidebar-footer {
            font-size: 11px;
            color: #64748b;
            padding: 12px 10px 4px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            line-height: 1.5;
        }

        .main-content {
            flex: 1;
            padding: 22px 26px;
            max-width: 100%;
            overflow-x: hidden;
        }

        .topbar-box, .panel-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }

        .panel-card {
            padding: 20px 22px;
            margin-bottom: 20px;
        }

        .stat-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 20px;
            height: 100%;
        }

        .stat-icon-box {
            width: 38px;
            height: 38px;
            border-radius: 9px;
            background: #eff6ff;
            color: #2563eb;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            margin-bottom: 12px;
        }

        .stat-label {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .stat-num {
            font-size: 22px;
            font-weight: 700;
            color: #0f172a;
        }

        .kode-badge {
            background: #f1f5f9;
            color: #334155;
            font-weight: 700;
            font-size: 12px;
            padding: 3px 8px;
            border-radius: 6px;
            display: inline-block;
        }

        .btn-icon-del {
            border: 1px solid #fecaca;
            color: #dc2626;
            background: #ffffff;
            border-radius: 8px;
            padding: 5px 9px;
        }

        .btn-icon-del:hover {
            background: #fef2f2;
            color: #b91c1c;
        }

        .salary-preview {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 12px;
            padding: 16px;
        }

        .salary-total {
            color: #1d4ed8;
            font-size: 22px;
            font-weight: 700;
        }

        .table thead th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 600;
            font-size: 12px;
            border-top: none;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
            font-size: 13px;
        }

        @media (max-width: 900px) {
            .layout-wrap {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .main-content {
                padding: 14px;
            }
        }

        @media print {
            .no-print, .sidebar {
                display: none !important;
            }
            body {
                background: #ffffff;
            }
        }
    </style>
</head>
<body>

<div class="layout-wrap">

    <aside class="sidebar">
        <div>
            <div class="brand-title">
                <i class="bi bi-wallet2 text-info"></i>
                <span>PAYROLL APP</span>
            </div>

            <div class="menu-label">Menu Utama</div>
            <nav class="nav-side">
                <a href="#dashboard"><i class="bi bi-grid"></i> Dashboard</a>
                <a href="#data-karyawan"><i class="bi bi-people"></i> Data Karyawan</a>
                <a href="#penggajian"><i class="bi bi-calculator"></i> Penggajian</a>
                <a href="#riwayat-gaji"><i class="bi bi-clock-history"></i> Riwayat Gaji</a>
            </nav>
        </div>

        <div class="sidebar-footer">
            Sistem Informasi Penggajian<br>
            WEB II &bull; PHP &amp; MySQL
        </div>
    </aside>

    <main class="main-content">

        <header class="topbar-box px-4 py-3 mb-4 d-flex justify-content-between align-items-center">
            <div>
                <div class="text-uppercase text-secondary" style="font-size: 11px; letter-spacing: 0.7px;">
                    Sistem Informasi
                </div>
                <h5 class="fw-bold mb-0">Penggajian Karyawan</h5>
            </div>
            <div class="text-end">
                <span class="badge text-bg-primary px-3 py-2 rounded-pill">Administrator</span>
                <div class="small text-secondary mt-1"><?= e(date('d-m-Y')) ?></div>
            </div>
        </header>

        <?= tampil_pesan() ?>

        <?php if (($_GET['peringatan'] ?? '') === 'bulan_depan'): ?>
            <?php
            $tglPeringatan = $_GET['tanggal'] ?? '';
            $tglTampil = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$tglPeringatan)
                ? date('d-m-Y', strtotime((string)$tglPeringatan))
                : '-';
            ?>
            <div class="panel-card border-danger mb-4" id="halaman-peringatan">
                <div class="text-center py-2">
                    <i class="bi bi-calendar-x-fill text-danger" style="font-size: 38px;"></i>
                    <h6 class="fw-bold text-danger mt-2">Peringatan: Bulan Yang Akan Datang Belum Dapat Diproses</h6>
                    <p class="text-secondary small mb-2">
                        Penggajian hanya bisa diproses untuk <strong>bulan sekarang</strong> dan <strong>bulan sebelumnya</strong>.
                    </p>
                    <?php if ($tglTampil !== '-'): ?>
                        <div class="badge text-bg-warning text-dark px-3 py-2 mb-2">
                            Tanggal dipilih: <?= e($tglTampil) ?>
                        </div>
                    <?php endif; ?>
                    <div>
                        <a href="index.php#penggajian" class="btn btn-primary btn-sm">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Form Penggajian
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php
        $status = $_GET['status'] ?? '';
        $pesanStatus = [
            'berhasil' => ['success', 'Penggajian berhasil disimpan.'],
            'duplikat' => ['warning', 'Karyawan tersebut sudah menerima gaji pada bulan dan tahun yang dipilih.'],
            'tanggal'  => ['danger', 'Gaji untuk bulan yang akan datang belum dapat diproses. Hanya bulan sekarang dan bulan sebelumnya yang dapat diproses.'],
            'data'     => ['danger', 'Data penggajian tidak valid atau karyawan tidak ditemukan.'],
            'potongan' => ['danger', 'Potongan tidak boleh negatif atau melebihi total gaji.'],
            'csrf'     => ['danger', 'Token keamanan tidak valid. Silakan muat ulang halaman.'],
            'gagal'    => ['danger', 'Penggajian gagal disimpan. Silakan coba lagi.']
        ];
        if (isset($pesanStatus[$status])):
            [$jenisPesan, $isiPesan] = $pesanStatus[$status];
        ?>
            <div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show" role="alert">
                <?= e($isiPesan) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <!-- DASHBOARD -->
        <section class="panel-card" id="dashboard">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <h4 class="fw-bold mb-1">Dashboard</h4>
                    <div class="text-secondary small">Ringkasan data penggajian bulanan</div>
                </div>
                <button onclick="window.print()" class="btn btn-outline-secondary btn-sm no-print">
                    <i class="bi bi-printer me-1"></i> Cetak halaman
                </button>
            </div>

            <div class="row g-3">
                <div class="col-md-4">
                    <div class="stat-box">
                        <div class="stat-icon-box"><i class="bi bi-people"></i></div>
                        <div class="stat-label">Total Karyawan</div>
                        <div class="stat-num"><?= number_format($totalKaryawan) ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-box">
                        <div class="stat-icon-box"><i class="bi bi-receipt"></i></div>
                        <div class="stat-label">Transaksi Bulan Ini</div>
                        <div class="stat-num"><?= number_format($totalTransaksi) ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-box">
                        <div class="stat-icon-box"><i class="bi bi-wallet2"></i></div>
                        <div class="stat-label">Total Gaji Bersih</div>
                        <div class="stat-num"><?= rupiah($totalGaji) ?></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FORM TAMBAH KARYAWAN (COLLAPSE) -->
        <div class="collapse mb-3" id="formTambahKaryawan">
            <div class="panel-card mb-0">
                <h6 class="fw-bold mb-3">
                    <i class="bi bi-person-plus text-primary me-2"></i>Tambah Data Karyawan
                </h6>
                <form action="tambah_karyawan.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <div class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">No. Induk</label>
                            <input type="text" name="no_induk" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Nama Karyawan</label>
                            <input type="text" name="nama" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Jabatan</label>
                            <input type="text" name="jabatan" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Gaji Pokok</label>
                            <input type="number" name="gaji_pokok" class="form-control form-control-sm" min="0" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Tunjangan</label>
                            <input type="number" name="tunjangan" class="form-control form-control-sm" min="0" value="0" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm mt-3">
                        <i class="bi bi-save me-1"></i> Simpan Karyawan
                    </button>
                </form>
            </div>
        </div>

        <!-- DATA KARYAWAN -->
        <section class="panel-card" id="data-karyawan">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Data Karyawan</h5>
                    <div class="text-secondary small">Kelola identitas dan komponen gaji karyawan</div>
                </div>
                <button class="btn btn-primary btn-sm no-print" type="button"
                        data-bs-toggle="collapse" data-bs-target="#formTambahKaryawan"
                        aria-expanded="false" aria-controls="formTambahKaryawan">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Karyawan
                </button>
            </div>

            <form method="GET" action="index.php" class="d-flex flex-wrap gap-2 mb-3 no-print">
                <input type="text" name="cari_karyawan" class="form-control form-control-sm"
                       style="max-width: 340px;"
                       placeholder="Cari nama, nomor induk, atau jabatan..."
                       value="<?= e($cariKaryawan) ?>">
                <button type="submit" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-search me-1"></i> Cari
                </button>
                <a href="index.php#data-karyawan" class="btn btn-outline-secondary btn-sm">Reset</a>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>No. Induk</th>
                            <th>Nama Karyawan</th>
                            <th>Jabatan</th>
                            <th>Gaji Pokok</th>
                            <th>Tunjangan</th>
                            <th class="no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($dataKaryawan && $dataKaryawan->num_rows > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($k = $dataKaryawan->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><span class="kode-badge"><?= e($k['no_induk']) ?></span></td>
                                <td class="fw-semibold"><?= e($k['nama']) ?></td>
                                <td class="text-secondary"><?= e($k['jabatan']) ?></td>
                                <td><?= rupiah($k['gaji_pokok']) ?></td>
                                <td><?= rupiah($k['tunjangan']) ?></td>
                                <td class="no-print">
                                    <form action="hapus_karyawan.php" method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus karyawan ini?')">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                                        <button type="submit" class="btn-icon-del" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-3">Belum ada data karyawan.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- PROSES PENGGAJIAN -->
        <section class="panel-card" id="penggajian">
            <h5 class="fw-bold mb-1">Proses Penggajian Karyawan</h5>
            <div class="text-secondary small mb-3">
                Gaji dapat diproses untuk bulan sekarang dan bulan sebelumnya; bulan yang akan datang bisa dipilih tetapi belum dapat diproses.
            </div>

            <form action="proses_gaji.php" method="POST" id="formGaji">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Pilih Karyawan</label>
                        <select name="karyawan_id" id="karyawan_id" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Karyawan --</option>
                            <?php
                            $pilihan = $conn->query("
                                SELECT id, no_induk, nama, jabatan, gaji_pokok, tunjangan
                                FROM karyawan ORDER BY nama ASC
                            ");
                            while ($p = $pilihan->fetch_assoc()):
                            ?>
                                <option value="<?= (int)$p['id'] ?>"
                                    data-gaji="<?= (float)$p['gaji_pokok'] ?>"
                                    data-tunjangan="<?= (float)$p['tunjangan'] ?>">
                                    <?= e($p['no_induk']) ?> - <?= e($p['nama']) ?> - <?= e($p['jabatan']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Penggajian</label>
                        <input type="date" name="tanggal" id="tanggal"
                               class="form-control form-control-sm"
                               value="<?= date('Y-m-d') ?>" required>
                        <small class="text-danger d-block mt-1">
                            <i class="bi bi-exclamation-circle"></i>
                            Maksimal 1x per karyawan/bulan. Bulan mendatang tidak dapat diproses.
                        </small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Potongan Gaji</label>
                        <input type="number" name="potongan" id="potongan"
                               class="form-control form-control-sm" min="0" value="0" required>
                    </div>
                </div>

                <div class="salary-preview mt-3">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="text-secondary small">Gaji Pokok</div>
                            <strong id="tampilGaji">Rp 0</strong>
                        </div>
                        <div class="col-md-4">
                            <div class="text-secondary small">Tunjangan</div>
                            <strong id="tampilTunjangan">Rp 0</strong>
                        </div>
                        <div class="col-md-4">
                            <div class="text-secondary small">Potongan</div>
                            <strong class="text-danger" id="tampilPotongan">Rp 0</strong>
                        </div>
                    </div>
                    <hr class="my-2">
                    <div class="text-secondary small">Total Gaji Bersih</div>
                    <div class="salary-total" id="tampilTotal">Rp 0</div>
                </div>

                <button type="submit" class="btn btn-success btn-sm mt-3">
                    <i class="bi bi-check-circle me-1"></i> Proses Penggajian
                </button>
            </form>
        </section>

        <!-- RIWAYAT PENGGAJIAN -->
        <section class="panel-card" id="riwayat-gaji">
            <h5 class="fw-bold mb-3">Riwayat Penggajian</h5>

            <form method="GET" action="index.php" class="row g-2 mb-3 no-print">
                <div class="col-md-3">
                    <select name="bulan" class="form-select form-select-sm">
                        <option value="">Semua Bulan</option>
                        <?php
                        $daftarBulan = [
                            1=>'Januari', 2=>'Februari', 3=>'Maret',
                            4=>'April', 5=>'Mei', 6=>'Juni',
                            7=>'Juli', 8=>'Agustus', 9=>'September',
                            10=>'Oktober', 11=>'November', 12=>'Desember'
                        ];
                        foreach ($daftarBulan as $nomor => $nama):
                        ?>
                            <option value="<?= $nomor ?>"
                                <?= ((string)$bulan === (string)$nomor) ? 'selected' : '' ?>>
                                <?= $nama ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <select name="tahun" class="form-select form-select-sm">
                        <option value="">Semua Tahun</option>
                        <?php for ($t = (int)date('Y') - 5; $t <= (int)date('Y') + 1; $t++): ?>
                            <option value="<?= $t ?>"
                                <?= ((string)$tahun === (string)$t) ? 'selected' : '' ?>>
                                <?= $t ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <input type="text" name="cari" class="form-control form-control-sm"
                           placeholder="Cari nama atau nomor induk..."
                           value="<?= e($cari) ?>">
                </div>

                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-search"></i> Cari
                    </button>
                    <a href="index.php#riwayat-gaji" class="btn btn-secondary btn-sm">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>No. Induk</th>
                            <th>Nama Karyawan</th>
                            <th>Jabatan</th>
                            <th>Gaji Pokok</th>
                            <th>Tunjangan</th>
                            <th>Potongan</th>
                            <th>Gaji Bersih</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($riwayat && $riwayat->num_rows > 0): ?>
                        <?php $noRiwayat = 1; ?>
                        <?php while ($r = $riwayat->fetch_assoc()): ?>
                            <tr>
                                <td><?= $noRiwayat++ ?></td>
                                <td><?= e(date('d-m-Y', strtotime((string)$r['tanggal']))) ?></td>
                                <td><?= e($r['no_induk']) ?></td>
                                <td><?= e($r['nama']) ?></td>
                                <td><?= e($r['jabatan']) ?></td>
                                <td><?= rupiah($r['gaji_pokok']) ?></td>
                                <td><?= rupiah($r['tunjangan']) ?></td>
                                <td class="text-danger"><?= rupiah($r['potongan']) ?></td>
                                <td class="fw-bold text-success"><?= rupiah($r['gaji_bersih']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-secondary py-3">Belum ada riwayat penggajian.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>

</div>

<script>
function formatRupiah(angka) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(angka);
}

const pilihan = document.getElementById('karyawan_id');
const potonganInput = document.getElementById('potongan');
const inputTanggal = document.getElementById('tanggal');

function hitungGaji() {
    const option = pilihan.options[pilihan.selectedIndex];
    const gaji = Number((option && option.dataset.gaji) || 0);
    const tunjangan = Number((option && option.dataset.tunjangan) || 0);
    const potongan = Number(potonganInput.value || 0);
    const total = gaji + tunjangan - potongan;

    document.getElementById('tampilGaji').textContent = formatRupiah(gaji);
    document.getElementById('tampilTunjangan').textContent = formatRupiah(tunjangan);
    document.getElementById('tampilPotongan').textContent = formatRupiah(potongan);
    document.getElementById('tampilTotal').textContent = formatRupiah(Math.max(0, total));
}

pilihan.addEventListener('change', hitungGaji);
potonganInput.addEventListener('input', hitungGaji);

document.getElementById('formGaji').addEventListener('submit', function(event) {
    const tanggal = inputTanggal.value;

    if (!tanggal) {
        event.preventDefault();
        alert('Silakan pilih tanggal penggajian!');
        return;
    }

    const parts = tanggal.split('-').map(Number);
    const tahunDipilih = parts[0];
    const bulanDipilih = parts[1];
    const sekarang = new Date();
    const tahunSekarang = sekarang.getFullYear();
    const bulanSekarang = sekarang.getMonth() + 1;
    const bulanMendatang = tahunDipilih > tahunSekarang ||
        (tahunDipilih === tahunSekarang && bulanDipilih > bulanSekarang);

    if (bulanMendatang) {
        event.preventDefault();
        window.location.href = 'index.php?peringatan=bulan_depan&tanggal=' + encodeURIComponent(tanggal) + '#halaman-peringatan';
        return;
    }

    if (Number(potonganInput.value) < 0) {
        event.preventDefault();
        alert('Potongan gaji tidak boleh negatif!');
    }
});

hitungGaji();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>