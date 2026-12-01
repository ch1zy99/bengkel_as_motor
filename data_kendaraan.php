<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require_once 'config/database.php';

$success = '';
$error = '';

if (isset($_POST['simpan'])) {
    $nama_motor = mysqli_real_escape_string($conn, $_POST['nama_motor']);
    $plat_nomor = mysqli_real_escape_string($conn, $_POST['plat_nomor']);
    $pemilik = mysqli_real_escape_string($conn, $_POST['pemilik']);
    $c1 = (int)$_POST['c1'];
    $c2 = (float)$_POST['c2'];
    $c3 = (int)$_POST['c3'];
    $c4 = (int)$_POST['c4'];
    $c5 = (int)$_POST['c5'];
    $c6 = (int)$_POST['c6'];
    $c7 = (int)$_POST['c7'];
    $c8 = (int)$_POST['c8'];
    
    $query = "INSERT INTO kendaraan (nama_motor, plat_nomor, pemilik, c1, c2, c3, c4, c5, c6, c7, c8) 
              VALUES ('$nama_motor', '$plat_nomor', '$pemilik', $c1, $c2, $c3, $c4, $c5, $c6, $c7, $c8)";
    
    if (mysqli_query($conn, $query)) {
        $success = "Data kendaraan berhasil ditambahkan!";
    } else {
        $error = "Gagal menambahkan data: " . mysqli_error($conn);
    }
}

if (isset($_POST['update'])) {
    $id = (int)$_POST['id'];
    $nama_motor = mysqli_real_escape_string($conn, $_POST['nama_motor']);
    $plat_nomor = mysqli_real_escape_string($conn, $_POST['plat_nomor']);
    $pemilik = mysqli_real_escape_string($conn, $_POST['pemilik']);
    $c1 = (int)$_POST['c1'];
    $c2 = (float)$_POST['c2'];
    $c3 = (int)$_POST['c3'];
    $c4 = (int)$_POST['c4'];
    $c5 = (int)$_POST['c5'];
    $c6 = (int)$_POST['c6'];
    $c7 = (int)$_POST['c7'];
    $c8 = (int)$_POST['c8'];
    
    $query = "UPDATE kendaraan SET 
              nama_motor = '$nama_motor', plat_nomor = '$plat_nomor', pemilik = '$pemilik', 
              c1 = $c1, c2 = $c2, c3 = $c3, c4 = $c4, c5 = $c5, c6 = $c6, c7 = $c7, c8 = $c8 
              WHERE id = $id";
    
    if (mysqli_query($conn, $query)) {
        // Hapus hasil topsis lama karena data kendaraan telah berubah
        mysqli_query($conn, "DELETE FROM hasil_topsis WHERE kendaraan_id = $id");
        $success = "Data kendaraan berhasil diperbarui! Silakan lakukan proses TOPSIS ulang.";
    } else {
        $error = "Gagal memperbarui data: " . mysqli_error($conn);
    }
}

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM hasil_topsis WHERE kendaraan_id = $id");
    mysqli_query($conn, "DELETE FROM kendaraan WHERE id = $id");
    $_SESSION['success_delete'] = "Data kendaraan berhasil dihapus!";
    header("Location: data_kendaraan.php");
    exit();
}

if (isset($_SESSION['success_delete'])) {
    $success = $_SESSION['success_delete'];
    unset($_SESSION['success_delete']);
}

$kendaraan = getKendaraan($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kendaraan | SPK Prioritas Servis</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css?v=1.2">
</head>
<body>
    <!-- SIDEBAR -->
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
            <a href="data_kendaraan.php" class="nav-item active"><i class="fas fa-motorcycle"></i><span>Data Kendaraan</span></a>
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

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Data Kendaraan</h1>
                <p>Kelola data motor pelanggan</p>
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
            <!-- Alert Notifikasi -->
            <?php if ($success): ?>
                <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
                    <i class="fas fa-check-circle fs-5"></i>
                    <div><?= $success ?></div>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
                    <i class="fas fa-exclamation-circle fs-5"></i>
                    <div><?= $error ?></div>
                </div>
            <?php endif; ?>

            <!-- Tabel Daftar Kendaraan -->
            <div class="card shadow mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <h3 class="m-0"><i class="fas fa-database me-2 text-primary"></i> Daftar Kendaraan</h3>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-success btn-sm py-2 px-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#modalTambahKendaraan">
                            <i class="fas fa-plus-circle me-1"></i> Tambah Kendaraan
                        </button>
                        <a href="laporan_cetak.php?jenis=kendaraan" target="_blank" class="btn-sm"><i class="fas fa-print me-1"></i> Cetak Laporan</a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (count($kendaraan) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Motor</th>
                                        <th>Plat Nomor</th>
                                        <th>Pemilik</th>
                                        <th>C1</th>
                                        <th>C2</th>
                                        <th>C3</th>
                                        <th>C4</th>
                                        <th>C5</th>
                                        <th>C6</th>
                                        <th>C7</th>
                                        <th>C8</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($kendaraan as $k): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td class="fw-bold text-light"><?= htmlspecialchars($k['nama_motor']) ?></td>
                                        <td><span class="badge bg-secondary font-monospace"><?= htmlspecialchars($k['plat_nomor']) ?></span></td>
                                        <td><?= htmlspecialchars($k['pemilik']) ?></td>
                                        <td><?= $k['c1'] ?></td>
                                        <td><?= $k['c2'] ?> j</td>
                                        <td><?= $k['c3'] ?></td>
                                        <td><?= $k['c4'] ?></td>
                                        <td><?= $k['c5'] ?></td>
                                        <td><?= number_format($k['c6']) ?>k</td>
                                        <td><?= $k['c7'] ?></td>
                                        <td><?= number_format($k['c8']) ?>rb</td>
                                        <td>
                                            <div class="d-flex justify-content-center gap-2">
                                                <button type="button" class="btn btn-warning text-dark btn-sm py-1 px-3 fw-bold rounded-pill" 
                                                        data-bs-toggle="modal" data-bs-target="#modalEditKendaraan" 
                                                        onclick='editKendaraan(<?= json_encode($k) ?>)'>
                                                    <i class="fas fa-edit me-1"></i> Edit
                                                </button>
                                                <a href="?hapus=<?= $k['id'] ?>" class="btn btn-danger btn-sm py-1 px-3 rounded-pill" 
                                                   onclick="return confirm('Yakin menghapus data kendaraan ini? Semua hasil TOPSIS terkait akan ikut terhapus.')">
                                                    <i class="fas fa-trash me-1"></i> Hapus
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-motorcycle fs-1 mb-3 text-secondary d-block"></i>
                            <p class="mb-3">Belum ada data kendaraan terdaftar.</p>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahKendaraan">
                                <i class="fas fa-plus me-1"></i> Tambah Kendaraan Baru
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL TAMBAH KENDARAAN -->
    <div class="modal fade" id="modalTambahKendaraan" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTambahLabel"><i class="fas fa-plus-circle me-2 text-success"></i>Tambah Kendaraan Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body px-4 py-3">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label"><i class="fas fa-motorcycle text-success me-1"></i>Nama Motor</label>
                                <input type="text" name="nama_motor" class="form-control" placeholder="Contoh: Honda Vario 2019" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><i class="fas fa-id-card text-success me-1"></i>Plat Nomor</label>
                                <input type="text" name="plat_nomor" class="form-control" placeholder="B 1234 XYZ" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><i class="fas fa-user text-success me-1"></i>Pemilik</label>
                                <input type="text" name="pemilik" class="form-control" placeholder="Nama pemilik" required>
                            </div>
                        </div>
                        
                        <hr class="border-secondary opacity-25">
                        <h6 class="text-success fw-bold mb-3">Nilai Kriteria Awal (TOPSIS)</h6>
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">C1 - Tingkat Kerusakan</label>
                                <select name="c1" class="form-select" required>
                                    <option value="1">1 - Ringan</option>
                                    <option value="2">2 - Sedang</option>
                                    <option value="3">3 - Berat</option>
                                    <option value="4">4 - Sangat Berat</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">C2 - Estimasi Waktu (jam)</label>
                                <input type="number" step="0.5" name="c2" class="form-control" placeholder="Contoh: 2.5" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">C3 - Suku Cadang</label>
                                <select name="c3" class="form-select" required>
                                    <option value="1">1 - Tidak Ada</option>
                                    <option value="2">2 - Terbatas</option>
                                    <option value="3">3 - Cukup</option>
                                    <option value="4">4 - Lengkap</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">C4 - Keluhan Pelanggan</label>
                                <select name="c4" class="form-select" required>
                                    <option value="1">1 - Rendah</option>
                                    <option value="2">2 - Sedang</option>
                                    <option value="3">3 - Tinggi</option>
                                    <option value="4">4 - Sangat Tinggi</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">C5 - Jenis Servis</label>
                                <select name="c5" class="form-select" required>
                                    <option value="1">1 - Ringan</option>
                                    <option value="2">2 - Berkala</option>
                                    <option value="3">3 - Besar</option>
                                    <option value="4">4 - Overhaul</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">C6 - Jarak Tempuh (ribu km)</label>
                                <input type="number" name="c6" class="form-control" placeholder="Contoh: 45" required>
                            </div>
                        </div>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">C7 - Tahun Motor</label>
                                <input type="number" name="c7" class="form-control" placeholder="Contoh: 2019" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">C8 - Biaya Estimasi (ribu Rp)</label>
                                <input type="number" name="c8" class="form-control" placeholder="Contoh: 350" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger py-2 px-4 rounded-pill" data-bs-dismiss="modal"><i class="fas fa-times me-1"></i> Batal</button>
                        <button type="submit" name="simpan" class="btn btn-success py-2 px-4 rounded-pill"><i class="fas fa-save me-1"></i> Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT KENDARAAN -->
    <div class="modal fade" id="modalEditKendaraan" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="id" id="edit-id">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalEditLabel"><i class="fas fa-edit me-2 text-warning"></i>Edit Data Kendaraan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body px-4 py-3">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label"><i class="fas fa-motorcycle text-warning me-1"></i>Nama Motor</label>
                                <input type="text" name="nama_motor" id="edit-nama_motor" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><i class="fas fa-id-card text-warning me-1"></i>Plat Nomor</label>
                                <input type="text" name="plat_nomor" id="edit-plat_nomor" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><i class="fas fa-user text-warning me-1"></i>Pemilik</label>
                                <input type="text" name="pemilik" id="edit-pemilik" class="form-control" required>
                            </div>
                        </div>
                        
                        <hr class="border-secondary opacity-25">
                        <h6 class="text-warning fw-bold mb-3">Nilai Kriteria (TOPSIS)</h6>
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">C1 - Tingkat Kerusakan</label>
                                <select name="c1" id="edit-c1" class="form-select" required>
                                    <option value="1">1 - Ringan</option>
                                    <option value="2">2 - Sedang</option>
                                    <option value="3">3 - Berat</option>
                                    <option value="4">4 - Sangat Berat</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">C2 - Estimasi Waktu (jam)</label>
                                <input type="number" step="0.5" name="c2" id="edit-c2" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">C3 - Suku Cadang</label>
                                <select name="c3" id="edit-c3" class="form-select" required>
                                    <option value="1">1 - Tidak Ada</option>
                                    <option value="2">2 - Terbatas</option>
                                    <option value="3">3 - Cukup</option>
                                    <option value="4">4 - Lengkap</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">C4 - Keluhan Pelanggan</label>
                                <select name="c4" id="edit-c4" class="form-select" required>
                                    <option value="1">1 - Rendah</option>
                                    <option value="2">2 - Sedang</option>
                                    <option value="3">3 - Tinggi</option>
                                    <option value="4">4 - Sangat Tinggi</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">C5 - Jenis Servis</label>
                                <select name="c5" id="edit-c5" class="form-select" required>
                                    <option value="1">1 - Ringan</option>
                                    <option value="2">2 - Berkala</option>
                                    <option value="3">3 - Besar</option>
                                    <option value="4">4 - Overhaul</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">C6 - Jarak Tempuh (ribu km)</label>
                                <input type="number" name="c6" id="edit-c6" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">C7 - Tahun Motor</label>
                                <input type="number" name="c7" id="edit-c7" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">C8 - Biaya Estimasi (ribu Rp)</label>
                                <input type="number" name="c8" id="edit-c8" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger py-2 px-4 rounded-pill" data-bs-dismiss="modal"><i class="fas fa-times me-1"></i> Batal</button>
                        <button type="submit" name="update" class="btn btn-success py-2 px-4 rounded-pill"><i class="fas fa-save me-1"></i> Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JS SCRIPTS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editKendaraan(data) {
            document.getElementById('edit-id').value = data.id;
            document.getElementById('edit-nama_motor').value = data.nama_motor;
            document.getElementById('edit-plat_nomor').value = data.plat_nomor;
            document.getElementById('edit-pemilik').value = data.pemilik;
            document.getElementById('edit-c1').value = data.c1;
            document.getElementById('edit-c2').value = data.c2;
            document.getElementById('edit-c3').value = data.c3;
            document.getElementById('edit-c4').value = data.c4;
            document.getElementById('edit-c5').value = data.c5;
            document.getElementById('edit-c6').value = data.c6;
            document.getElementById('edit-c7').value = data.c7;
            document.getElementById('edit-c8').value = data.c8;
        }
    </script>
    <script src="js/main.js?v=1.1"></script>
</body>
</html>