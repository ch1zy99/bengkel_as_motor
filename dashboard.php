<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require_once 'config/database.php';

// Statistik
$totalKendaraan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM kendaraan"))['total'];
$totalKriteria = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM kriteria"))['total'];
$totalUser = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users"))['total'];
$totalPrioritas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM hasil_topsis WHERE ranking <= 3"))['total'];

// Ranking terbaik
$queryTerbaik = mysqli_query($conn, "SELECT k.nama_motor, k.plat_nomor, h.nilai_ci, h.ranking 
    FROM hasil_topsis h JOIN kendaraan k ON h.kendaraan_id = k.id 
    ORDER BY h.ranking ASC LIMIT 1");
$terbaik = mysqli_fetch_assoc($queryTerbaik);

// 5 ranking teratas
$queryTop5 = mysqli_query($conn, "SELECT h.*, k.nama_motor, k.plat_nomor, k.pemilik 
    FROM hasil_topsis h JOIN kendaraan k ON h.kendaraan_id = k.id 
    ORDER BY h.ranking ASC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | SPK Prioritas Servis Motor</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css?v=1.2">
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2> <span>AS Motor</span></h2>
            <p>Sistem Pendukung Keputusan<br>Metode TOPSIS</p>
        </div>
        
        <div class="nav-menu">
            <div class="nav-title">MENU UTAMA</div>
            <a href="dashboard.php" class="nav-item active">
                <i class="fas fa-gauge"></i><span>Dashboard</span>
            </a>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="data_kriteria.php" class="nav-item">
                <i class="fas fa-sliders"></i><span>Kelola Kriteria</span>
            </a>
            <?php endif; ?>
            <a href="data_kendaraan.php" class="nav-item">
                <i class="fas fa-motorcycle"></i><span>Data Kendaraan</span>
            </a>
            <a href="input_nilai.php" class="nav-item">
                <i class="fas fa-screwdriver-wrench"></i><span>Input Nilai Kriteria</span>
            </a>
            
            <div class="nav-divider"></div>
            <div class="nav-title">PROSES & LAPORAN</div>
            <a href="proses_topsis.php" class="nav-item">
                <i class="fas fa-microchip"></i><span>Proses TOPSIS</span>
            </a>
            <a href="hasil_ranking.php" class="nav-item">
                <i class="fas fa-trophy"></i><span>Hasil Ranking</span>
            </a>
            <a href="laporan_cetak.php" class="nav-item">
                <i class="fas fa-print"></i><span>Laporan Cetak</span>
            </a>
            
            <?php if ($_SESSION['role'] == 'admin' && (!isset($_SESSION['is_demo']) || $_SESSION['is_demo'] !== true)): ?>
            <div class="nav-divider"></div>
            <div class="nav-title">MANAJEMEN</div>
            <a href="kelola_user.php" class="nav-item">
                <i class="fas fa-users-gear"></i><span>Kelola Data Mekanik</span>
            </a>
            <?php endif; ?>
        </div>
        
        <div class="sidebar-footer">
            <i class="fas fa-cog"></i> Versi 1.0
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Dashboard Utama</h1>
                <p>SPK Penentuan Prioritas Servis Motor (TOPSIS)</p>
            </div>
            <div class="user-info">
                <span class="user-name">
                    <i class="fas fa-user-circle"></i> 
                    <?= $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?>
                    <span class="role-badge <?= $_SESSION['role'] ?>">
                        <?= $_SESSION['role'] == 'admin' ? 'Admin' : 'Mekanik' ?>
                    </span>
                </span>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Keluar
                </a>
            </div>
        </div>

        <div class="container">
            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <div>
                    <h3>Selamat datang, <?= $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?>!</h3>
                    <p>Sistem Pendukung Keputusan penentuan prioritas servis motor menggunakan metode TOPSIS.</p>
                </div>
                <div class="welcome-banner-icon"></div>
            </div>

            <!-- Statistik Cards -->
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4 mb-4">
                <div class="col">
                    <div class="stat-card h-100">
                        <div class="stat-info">
                            <h4><i class="fas fa-motorcycle"></i> Total Kendaraan</h4>
                            <div class="stat-number"><?= $totalKendaraan ?></div>
                            <small>Alternatif Servis</small>
                        </div>
                        <div class="stat-icon"><i class="fas fa-motorcycle"></i></div>
                    </div>
                </div>
                <div class="col">
                    <div class="stat-card h-100">
                        <div class="stat-info">
                            <h4><i class="fas fa-chart-simple"></i> Kriteria TOPSIS</h4>
                            <div class="stat-number"><?= $totalKriteria ?></div>
                            <small>Kriteria Penilaian</small>
                        </div>
                        <div class="stat-icon"><i class="fas fa-list-check"></i></div>
                    </div>
                </div>
                <div class="col">
                    <div class="stat-card h-100">
                        <div class="stat-info">
                            <h4><i class="fas fa-users"></i> Pengguna Sistem</h4>
                            <div class="stat-number"><?= $totalUser ?></div>
                            <small>Admin & Mekanik</small>
                        </div>
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                    </div>
                </div>
                <div class="col">
                    <div class="stat-card h-100">
                        <div class="stat-info">
                            <h4><i class="fas fa-fire"></i> Prioritas Tinggi</h4>
                            <div class="stat-number"><?= $totalPrioritas ?></div>
                            <small>Top 3 Prioritas</small>
                        </div>
                        <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                    </div>
                </div>
            </div>

            <!-- Informasi Metode TOPSIS -->
            <div class="card mb-4 shadow">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="m-0"><i class="fas fa-calculator me-2 text-primary"></i> Informasi Metode TOPSIS & Bobot Kriteria</h3>
                    <a href="proses_topsis.php" class="btn-sm"><i class="fas fa-play me-1"></i> Proses TOPSIS</a>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <p class="fw-bold mb-2">Metode TOPSIS</p>
                            <p style="font-size: 13px; color: var(--text-light); line-height: 1.6;">
                                Technique for Order Preference by Similarity to Ideal Solution (TOPSIS) adalah metode 
                                pengambilan keputusan multikriteria yang memilih alternatif terbaik berdasarkan 
                                kedekatan dengan solusi ideal positif dan jarak terjauh dari solusi ideal negatif.
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p class="fw-bold mb-2">Bobot Kriteria (8 Kriteria)</p>
                            <div class="row g-2 font-monospace" style="font-size: 12px; color: var(--text-light);">
                                <div class="col-6">C1 - Tingkat Kerusakan: <strong class="text-success">0.25</strong> (Benefit)</div>
                                <div class="col-6">C2 - Estimasi Waktu: <strong class="text-warning">0.15</strong> (Cost)</div>
                                <div class="col-6">C3 - Ketersediaan Suku Cadang: <strong class="text-success">0.12</strong> (Benefit)</div>
                                <div class="col-6">C4 - Keluhan Pelanggan: <strong class="text-success">0.15</strong> (Benefit)</div>
                                <div class="col-6">C5 - Jenis Servis: <strong class="text-success">0.10</strong> (Benefit)</div>
                                <div class="col-6">C6 - Jarak Tempuh: <strong class="text-success">0.08</strong> (Benefit)</div>
                                <div class="col-6">C7 - Tahun Motor: <strong class="text-success">0.07</strong> (Benefit)</div>
                                <div class="col-6">C8 - Biaya Estimasi: <strong class="text-warning">0.08</strong> (Cost)</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ranking Prioritas Terbaik -->
            <div class="card mb-4 shadow">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="m-0"><i class="fas fa-trophy me-2 text-warning"></i> Prioritas Servis Terbaik (Ranking 1)</h3>
                    <a href="hasil_ranking.php" class="btn-sm"><i class="fas fa-chart-simple me-1"></i> Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if ($terbaik): ?>
                        <div class="d-flex flex-column flex-md-row justify-content-between align-md-items-center bg-dark bg-opacity-25 p-4 rounded-3 border border-secondary border-opacity-25">
                            <div>
                                <div class="text-muted small mb-1">PRIORITAS TERTINGGI</div>
                                <div class="h3 fw-bold text-warning mb-2"><?= htmlspecialchars($terbaik['nama_motor']) ?></div>
                                <div class="text-light small">
                                    <span class="me-3"><i class="fas fa-id-card text-primary me-1"></i> Plat: <strong><?= $terbaik['plat_nomor'] ?></strong></span>
                                    <span><i class="fas fa-chart-line text-primary me-1"></i> Nilai CI: <strong class="font-monospace text-success"><?= number_format($terbaik['nilai_ci'], 6) ?></strong></span>
                                </div>
                            </div>
                            <div class="mt-3 mt-md-0 align-self-start align-self-md-center">
                                <span class="badge-priority px-3 py-2 fs-6">
                                    <i class="fas fa-bell me-1"></i> SEGERA SERVIS
                                </span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning m-0">
                            <i class="fas fa-info-circle me-2"></i> Belum ada data perhitungan TOPSIS. Silakan proses TOPSIS terlebih dahulu.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tabel 5 Ranking Teratas -->
            <div class="card mb-4 shadow">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="m-0"><i class="fas fa-list-ol me-2 text-primary"></i> 5 Besar Ranking Prioritas Servis</h3>
                    <a href="proses_topsis.php" class="btn-sm"><i class="fas fa-sync me-1"></i> Proses Ulang</a>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($queryTop5) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Rank</th><th>Nama Motor</th><th>Plat Nomor</th><th>Pemilik</th><th>Nilai CI</th><th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = mysqli_fetch_assoc($queryTop5)): ?>
                                    <tr class="<?= $row['ranking'] == 1 ? 'ranking-1' : '' ?>">
                                        <td><strong class="font-monospace">#<?= $row['ranking'] ?></strong></td>
                                        <td class="fw-bold"><?= htmlspecialchars($row['nama_motor']) ?></td>
                                        <td><span class="font-monospace"><?= htmlspecialchars($row['plat_nomor']) ?></span></td>
                                        <td><?= htmlspecialchars($row['pemilik']) ?></td>
                                        <td><strong class="font-monospace text-success"><?= number_format($row['nilai_ci'], 6) ?></strong></td>
                                        <td>
                                            <?php if ($row['ranking'] == 1): ?>
                                                <span class="badge-priority">SEGERA SERVIS</span>
                                            <?php elseif ($row['ranking'] <= 3): ?>
                                                <span class="badge-high">Prioritas Tinggi</span>
                                            <?php else: ?>
                                                <span class="badge-normal">Menunggu</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-chart-line fs-1 mb-3 text-secondary d-block"></i>
                            <p class="mb-3">Belum ada data perhitungan TOPSIS.</p>
                            <a href="data_kendaraan.php" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus me-1"></i> Tambah Kendaraan
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js?v=1.1"></script>
</body>
</html>