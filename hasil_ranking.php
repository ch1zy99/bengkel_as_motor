<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require_once 'config/database.php';

$query = "SELECT h.*, k.nama_motor, k.plat_nomor, k.pemilik, 
          k.c1, k.c2, k.c3, k.c4, k.c5, k.c6, k.c7, k.c8
          FROM hasil_topsis h 
          JOIN kendaraan k ON h.kendaraan_id = k.id 
          ORDER BY h.ranking ASC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Ranking | SPK Prioritas Servis</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css?v=1.2">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><span>AS Motor</span></h2>
            <p>SPK Metode TOPSIS</p>
        </div>
        <div class="nav-menu">
            <div class="nav-title">MENU UTAMA</div>
            <a href="dashboard.php" class="nav-item"><i class="fas fa-gauge"></i><span>Dashboard</span></a>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="data_kriteria.php" class="nav-item"><i class="fas fa-sliders"></i><span>Kelola Kriteria</span></a>
            <?php endif; ?>
            <a href="data_kendaraan.php" class="nav-item"><i class="fas fa-motorcycle"></i><span>Data Kendaraan</span></a>
            <a href="input_nilai.php" class="nav-item"><i class="fas fa-screwdriver-wrench"></i><span>Input Nilai Kriteria</span></a>
            <div class="nav-divider"></div>
            <div class="nav-title">PROSES & LAPORAN</div>
            <a href="proses_topsis.php" class="nav-item"><i class="fas fa-microchip"></i><span>Proses TOPSIS</span></a>
            <a href="hasil_ranking.php" class="nav-item active"><i class="fas fa-trophy"></i><span>Hasil Ranking</span></a>
            <a href="laporan_cetak.php" class="nav-item"><i class="fas fa-print"></i><span>Laporan Cetak</span></a>
            <?php if ($_SESSION['role'] == 'admin' && (!isset($_SESSION['is_demo']) || $_SESSION['is_demo'] !== true)): ?>
            <div class="nav-divider"></div>
            <div class="nav-title">MANAJEMEN</div>
            <a href="kelola_user.php" class="nav-item"><i class="fas fa-users-gear"></i><span>Kelola Data Mekanik</span></a>
            <?php endif; ?>
        </div>
        <div class="sidebar-footer"><i class="fas fa-cog"></i> Versi 1.0</div>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Ranking Prioritas Servis</h1>
                <p>Hasil perankingan metode TOPSIS</p>
            </div>
            <div class="user-info">
                <span class="user-name">
                    <i class="fas fa-user-circle"></i> <?= $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?>
                    <span class="role-badge <?= $_SESSION['role'] ?>"><?= $_SESSION['role'] == 'admin' ? 'Admin' : 'Mekanik' ?></span>
                </span>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Keluar</a>
            </div>
        </div>

        <div class="container">
            <div class="card mb-4 shadow">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="m-0"><i class="fas fa-trophy me-2 text-warning"></i> Daftar Ranking Kendaraan</h3>
                    <a href="laporan_cetak.php?jenis=ranking" target="_blank" class="btn-sm"><i class="fas fa-print me-1"></i> Cetak Laporan</a>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($result) == 0): ?>
                        <div class="alert alert-warning m-0">
                            <i class="fas fa-info-circle me-2"></i> Belum ada data perhitungan TOPSIS. 
                            Silakan <a href="proses_topsis.php" class="alert-link text-warning text-decoration-underline">proses TOPSIS</a> terlebih dahulu.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Rank</th><th>Nama Motor</th><th>Plat</th><th>Pemilik</th>
                                        <th>C1</th><th>C2</th><th>C3</th><th>C4</th><th>C5</th><th>C6</th><th>C7</th><th>C8</th>
                                        <th>Nilai CI</th><th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr class="<?= $row['ranking'] == 1 ? 'ranking-1' : '' ?>">
                                        <td><strong class="font-monospace">#<?= $row['ranking'] ?></strong></td>
                                        <td class="fw-bold text-light"><?= htmlspecialchars($row['nama_motor']) ?></td>
                                        <td><span class="badge bg-secondary font-monospace"><?= htmlspecialchars($row['plat_nomor']) ?></span></td>
                                        <td><?= htmlspecialchars($row['pemilik']) ?></td>
                                        <td><?= $row['c1'] ?></td>
                                        <td class="font-monospace"><?= $row['c2'] ?> j</td>
                                        <td><?= $row['c3'] ?></td>
                                        <td><?= $row['c4'] ?></td>
                                        <td><?= $row['c5'] ?></td>
                                        <td class="font-monospace"><?= number_format($row['c6']) ?> k</td>
                                        <td><?= $row['c7'] ?></td>
                                        <td class="font-monospace"><?= number_format($row['c8']) ?> rb</td>
                                        <td><strong class="font-monospace text-success"><?= number_format($row['nilai_ci'], 6) ?></strong></td>
                                        <td>
                                            <?php if ($row['ranking'] == 1): ?>
                                                <span class="badge-priority"><i class="fas fa-bell me-1"></i> SEGERA SERVIS</span>
                                            <?php elseif ($row['ranking'] <= 3): ?>
                                                <span class="badge-high"><i class="fas fa-exclamation-triangle me-1"></i> Prioritas Tinggi</span>
                                            <?php elseif ($row['ranking'] <= 5): ?>
                                                <span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-50 px-3 py-2 rounded-pill fw-bold font-monospace">
                                                    <i class="fas fa-clock me-1"></i> Perhatikan
                                                </span>
                                            <?php else: ?>
                                                <span class="badge-normal"><i class="fas fa-check me-1"></i> Normal</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Informasi Keterangan -->
                        <div class="mt-4 p-4 bg-dark bg-opacity-25 rounded-3 border border-secondary border-opacity-25">
                            <h4 class="h6 fw-bold text-light mb-3"><i class="fas fa-info-circle text-primary me-2"></i> Keterangan Prioritas:</h4>
                            <div class="row g-3" style="font-size: 13px; color: var(--text-light);">
                                <div class="col-sm-6 col-lg-3">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge-priority py-1 px-3">SEGERA SERVIS</span>
                                    </div>
                                    <span class="text-muted">Ranking 1 (Harus segera ditangani)</span>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge-high py-1 px-3">Prioritas Tinggi</span>
                                    </div>
                                    <span class="text-muted">Ranking 2-3 (Prioritas tinggi)</span>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-50 px-3 py-1 rounded-pill fw-bold font-monospace fs-7">Perhatikan</span>
                                    </div>
                                    <span class="text-muted">Ranking 4-5 (Perlu diperhatikan)</span>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge-normal py-1 px-3">Normal</span>
                                    </div>
                                    <span class="text-muted">Ranking 6 ke atas (Dapat menunggu)</span>
                                </div>
                            </div>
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