<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require_once 'config/database.php';

$kendaraan = getKendaraan($conn);
$kriteria = getKriteria($conn);

if (isset($_POST['simpan_nilai'])) {
    $kendaraan_id = (int)$_POST['kendaraan_id'];
    
    // Update nilai di tabel kendaraan
    $c1 = (int)$_POST['c1'];
    $c2 = (float)$_POST['c2'];
    $c3 = (int)$_POST['c3'];
    $c4 = (int)$_POST['c4'];
    $c5 = (int)$_POST['c5'];
    $c6 = (int)$_POST['c6'];
    $c7 = (int)$_POST['c7'];
    $c8 = (int)$_POST['c8'];
    
    $query = "UPDATE kendaraan SET 
              c1 = $c1, c2 = $c2, c3 = $c3, c4 = $c4, 
              c5 = $c5, c6 = $c6, c7 = $c7, c8 = $c8 
              WHERE id = $kendaraan_id";
    
    if (mysqli_query($conn, $query)) {
        $success = "Nilai kriteria berhasil diupdate! Silakan jalankan Proses TOPSIS untuk melihat ranking terbaru.";
    } else {
        $error = "Gagal mengupdate: " . mysqli_error($conn);
    }
}

// Data kendaraan untuk dropdown
$kendaraanList = mysqli_query($conn, "SELECT id, nama_motor, plat_nomor FROM kendaraan ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Nilai Kriteria | SPK Prioritas Servis</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css?v=1.2">
    <script>
        function loadNilai() {
            var kendaraanId = document.getElementById('kendaraan_id').value;
            if (kendaraanId) {
                window.location.href = 'input_nilai.php?id=' + kendaraanId;
            }
        }
    </script>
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
            <a href="input_nilai.php" class="nav-item active"><i class="fas fa-screwdriver-wrench"></i><span>Input Nilai Kriteria</span></a>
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
                <h1>Input Nilai Kriteria</h1>
                <p>Masukkan atau update nilai kriteria untuk setiap kendaraan</p>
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
                    <h3 class="m-0"><i class="fas fa-edit me-2 text-primary"></i> Form Input Nilai Kriteria</h3>
                    <a href="laporan_cetak.php?jenis=nilai" target="_blank" class="btn-sm"><i class="fas fa-print me-1"></i> Cetak Matriks Nilai</a>
                </div>
                <div class="card-body">
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
                            <i class="fas fa-check-circle fs-5"></i>
                            <div><?= $success ?></div>
                        </div>
                    <?php endif; ?>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
                            <i class="fas fa-exclamation-circle fs-5"></i>
                            <div><?= $error ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label fw-bold"><i class="fas fa-motorcycle text-primary me-1"></i> Pilih Kendaraan</label>
                            <select name="kendaraan_id" id="kendaraan_id" class="form-select" onchange="loadNilai()" required>
                                <option value="">-- Pilih Motor --</option>
                                <?php while ($k = mysqli_fetch_assoc($kendaraanList)): ?>
                                    <option value="<?= $k['id'] ?>" <?= (isset($_GET['id']) && $_GET['id'] == $k['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k['nama_motor']) ?> - [<?= htmlspecialchars($k['plat_nomor']) ?>]
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <?php
                        // Jika ada ID yang dipilih, ambil data kendaraan tersebut
                        $selectedId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
                        $dataKendaraan = null;
                        if ($selectedId > 0) {
                            $query = mysqli_query($conn, "SELECT * FROM kendaraan WHERE id = $selectedId");
                            $dataKendaraan = mysqli_fetch_assoc($query);
                        }
                        ?>
                        
                        <?php if ($dataKendaraan): ?>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">C1 - Tingkat Kerusakan (1-4)</label>
                                <select name="c1" class="form-select" required>
                                    <option value="1" <?= $dataKendaraan['c1'] == 1 ? 'selected' : '' ?>>1 - Ringan</option>
                                    <option value="2" <?= $dataKendaraan['c1'] == 2 ? 'selected' : '' ?>>2 - Sedang</option>
                                    <option value="3" <?= $dataKendaraan['c1'] == 3 ? 'selected' : '' ?>>3 - Berat</option>
                                    <option value="4" <?= $dataKendaraan['c1'] == 4 ? 'selected' : '' ?>>4 - Sangat Berat</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">C2 - Estimasi Waktu Servis (jam)</label>
                                <input type="number" step="0.5" name="c2" class="form-control" value="<?= $dataKendaraan['c2'] ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">C3 - Ketersediaan Suku Cadang (1-4)</label>
                                <select name="c3" class="form-select" required>
                                    <option value="1" <?= $dataKendaraan['c3'] == 1 ? 'selected' : '' ?>>1 - Tidak Ada</option>
                                    <option value="2" <?= $dataKendaraan['c3'] == 2 ? 'selected' : '' ?>>2 - Terbatas</option>
                                    <option value="3" <?= $dataKendaraan['c3'] == 3 ? 'selected' : '' ?>>3 - Cukup</option>
                                    <option value="4" <?= $dataKendaraan['c3'] == 4 ? 'selected' : '' ?>>4 - Lengkap</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">C4 - Keluhan Pelanggan (1-4)</label>
                                <select name="c4" class="form-select" required>
                                    <option value="1" <?= $dataKendaraan['c4'] == 1 ? 'selected' : '' ?>>1 - Rendah</option>
                                    <option value="2" <?= $dataKendaraan['c4'] == 2 ? 'selected' : '' ?>>2 - Sedang</option>
                                    <option value="3" <?= $dataKendaraan['c4'] == 3 ? 'selected' : '' ?>>3 - Tinggi</option>
                                    <option value="4" <?= $dataKendaraan['c4'] == 4 ? 'selected' : '' ?>>4 - Sangat Tinggi</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">C5 - Jenis Servis (1-4)</label>
                                <select name="c5" class="form-select" required>
                                    <option value="1" <?= $dataKendaraan['c5'] == 1 ? 'selected' : '' ?>>1 - Ringan</option>
                                    <option value="2" <?= $dataKendaraan['c5'] == 2 ? 'selected' : '' ?>>2 - Berkala</option>
                                    <option value="3" <?= $dataKendaraan['c5'] == 3 ? 'selected' : '' ?>>3 - Besar</option>
                                    <option value="4" <?= $dataKendaraan['c5'] == 4 ? 'selected' : '' ?>>4 - Overhaul</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">C6 - Jarak Tempuh (ribu km)</label>
                                <input type="number" name="c6" class="form-control" value="<?= $dataKendaraan['c6'] ?>" required>
                            </div>
                        </div>
                        
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">C7 - Tahun Motor</label>
                                <input type="number" name="c7" class="form-control" value="<?= $dataKendaraan['c7'] ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">C8 - Biaya Estimasi (ribu rupiah)</label>
                                <input type="number" name="c8" class="form-control" value="<?= $dataKendaraan['c8'] ?>" required>
                            </div>
                        </div>
                        
                        <button type="submit" name="simpan_nilai" class="btn btn-primary py-2 px-4 rounded-pill">
                            <i class="fas fa-save me-1"></i> Update Nilai Kriteria
                        </button>
                        <?php else: ?>
                            <div class="alert alert-warning m-0">
                                <i class="fas fa-info-circle me-2"></i> Silakan pilih kendaraan terlebih dahulu dari menu di atas.
                            </div>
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