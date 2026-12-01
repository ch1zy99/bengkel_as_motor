<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require_once 'config/database.php';

// Halaman Kelola Kriteria khusus Admin
if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

if (isset($_POST['update_kriteria']) && $_SESSION['role'] === 'admin') {
    foreach ($_POST['bobot'] as $id => $bobot) {
        $id = (int)$id;
        $bobot = floatval($bobot);
        $nama_kriteria = mysqli_real_escape_string($conn, $_POST['nama_kriteria'][$id]);
        $jenis = mysqli_real_escape_string($conn, $_POST['jenis'][$id]);
        
        mysqli_query($conn, "UPDATE kriteria SET nama_kriteria = '$nama_kriteria', jenis = '$jenis', bobot = $bobot WHERE id = $id");
    }
    $_SESSION['success'] = "Semua data kriteria berhasil diupdate!";
    header("Location: data_kriteria.php");
    exit();
}

$success = '';
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

$kriteria = getKriteria($conn);
$editMode = isset($_GET['edit']) && $_SESSION['role'] === 'admin';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kriteria | SPK Prioritas Servis</title>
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
            <a href="data_kriteria.php" class="nav-item active"><i class="fas fa-sliders"></i><span>Kelola Kriteria</span></a>
            <?php endif; ?>
            <a href="data_kendaraan.php" class="nav-item"><i class="fas fa-motorcycle"></i><span>Data Kendaraan</span></a>
            <a href="input_nilai.php" class="nav-item"><i class="fas fa-screwdriver-wrench"></i><span>Input Nilai Kriteria</span></a>
            <div class="nav-divider"></div>
            <div class="nav-title">PROSES & LAPORAN</div>
            <a href="proses_topsis.php" class="nav-item"><i class="fas fa-microchip"></i><span>Proses TOPSIS</span></a>
            <a href="hasil_ranking.php" class="nav-item"><i class="fas fa-trophy"></i><span>Hasil Ranking</span></a>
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
                <h1>Kelola Kriteria</h1>
                <p>Atur bobot dan jenis kriteria TOPSIS</p>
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
                    <h3 class="m-0"><i class="fas fa-sliders-h me-2 text-primary"></i> Kriteria & Bobot TOPSIS</h3>
                    <div class="d-flex gap-2">
                        <?php if ($editMode): ?>
                            <a href="data_kriteria.php" class="btn btn-danger btn-sm py-2 px-3 rounded-pill"><i class="fas fa-times me-1"></i> Batal</a>
                        <?php else: ?>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                            <a href="?edit=1" class="btn-sm"><i class="fas fa-edit me-1"></i> Edit Semua Kriteria</a>
                            <?php endif; ?>
                        <?php endif; ?>
                        <a href="laporan_cetak.php?jenis=kriteria" target="_blank" class="btn-sm"><i class="fas fa-print me-1"></i> Cetak Laporan</a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
                            <i class="fas fa-check-circle fs-5"></i>
                            <div><?= $success ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <?php if ($editMode): ?>
                                        <tr><th>Kode</th><th>Nama Kriteria</th><th>Jenis</th><th>Bobot Baru</th></tr>
                                    <?php else: ?>
                                        <tr><th>Kode</th><th>Nama Kriteria</th><th>Jenis</th><th>Bobot Saat Ini</th></tr>
                                    <?php endif; ?>
                                </thead>
                                <tbody>
                                    <?php foreach ($kriteria as $k): ?>
                                    <tr>
                                        <td><strong class="font-monospace text-warning"><?= $k['kode'] ?></strong></td>
                                        <td>
                                            <?php if ($editMode): ?>
                                                <input type="text" name="nama_kriteria[<?= $k['id'] ?>]" class="form-control py-1 px-3 w-100" value="<?= htmlspecialchars($k['nama_kriteria']) ?>" style="min-width: 200px;">
                                            <?php else: ?>
                                                <span class="fw-bold text-light"><?= htmlspecialchars($k['nama_kriteria']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($editMode): ?>
                                                <select name="jenis[<?= $k['id'] ?>]" class="form-select py-1 px-3" style="width: 140px;">
                                                    <option value="benefit" <?= $k['jenis'] == 'benefit' ? 'selected' : '' ?>>Benefit</option>
                                                    <option value="cost" <?= $k['jenis'] == 'cost' ? 'selected' : '' ?>>Cost</option>
                                                </select>
                                            <?php else: ?>
                                                <?php if ($k['jenis'] == 'benefit'): ?>
                                                    <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 px-3 py-2 rounded-pill fw-bold font-monospace">BENEFIT</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-50 px-3 py-2 rounded-pill fw-bold font-monospace">COST</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($editMode): ?>
                                                <input type="number" step="0.01" name="bobot[<?= $k['id'] ?>]" class="form-control py-1 px-3 font-monospace" value="<?= $k['bobot'] ?>" style="width: 120px;">
                                            <?php else: ?>
                                                <strong class="font-monospace text-success"><?= $k['bobot'] ?></strong>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if ($editMode): ?>
                            <button type="submit" name="update_kriteria" class="btn btn-success py-2 px-4 rounded-pill mt-4">
                                <i class="fas fa-save me-1"></i> Simpan Perubahan
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js?v=1.1"></script>
</body>
</html>