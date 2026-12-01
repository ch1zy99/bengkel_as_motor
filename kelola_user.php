<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Hanya admin yang bisa akses, demo admin dilarang mengakses
if ($_SESSION['role'] != 'admin' || (isset($_SESSION['is_demo']) && $_SESSION['is_demo'] === true)) {
    header("Location: dashboard.php");
    exit();
}

require_once 'config/database.php';

// Hapus user
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    if ($id != $_SESSION['user_id']) {
        mysqli_query($conn, "DELETE FROM users WHERE id = $id AND role = 'mekanik'");
        $success = "Akun mekanik berhasil dihapus!";
    } else {
        $error = "Tidak dapat menghapus akun sendiri!";
    }
    header("Location: kelola_user.php");
    exit();
}

// Tambah akun mekanik baru
if (isset($_POST['tambah_mekanik'])) {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $nama_lengkap = mysqli_real_escape_string($conn, trim($_POST['nama_lengkap']));
    $password = $_POST['password'];

    if (empty($username) || empty($nama_lengkap) || empty($password)) {
        $error = "Semua field harus diisi!";
    } elseif (strlen($password) < 4) {
        $error = "Password minimal 4 karakter!";
    } else {
        $cek = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
        if (mysqli_num_rows($cek) > 0) {
            $error = "Username '$username' sudah digunakan!";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = mysqli_query($conn, "INSERT INTO users (username, password, role, nama_lengkap) VALUES ('$username', '$hash', 'mekanik', '$nama_lengkap')");
            if ($ins) {
                $success = "Akun mekanik berhasil ditambahkan!";
            } else {
                $error = "Gagal menambahkan: " . mysqli_error($conn);
            }
        }
    }
}

// Update akun mekanik
if (isset($_POST['update_mekanik'])) {
    $id = (int)$_POST['id'];
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $nama_lengkap = mysqli_real_escape_string($conn, trim($_POST['nama_lengkap']));
    $password = $_POST['password'];

    if (empty($username) || empty($nama_lengkap)) {
        $error = "Nama lengkap dan username harus diisi!";
    } else {
        $cek = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username' AND id != $id");
        if (mysqli_num_rows($cek) > 0) {
            $error = "Username '$username' sudah digunakan akun lain!";
        } elseif (!empty($password) && strlen($password) < 4) {
            $error = "Password minimal 4 karakter!";
        } else {
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $q = "UPDATE users SET username = '$username', nama_lengkap = '$nama_lengkap', password = '$hash' WHERE id = $id AND role = 'mekanik'";
            } else {
                $q = "UPDATE users SET username = '$username', nama_lengkap = '$nama_lengkap' WHERE id = $id AND role = 'mekanik'";
            }
            if (mysqli_query($conn, $q)) {
                $success = "Data mekanik berhasil diperbarui!";
            } else {
                $error = "Gagal memperbarui: " . mysqli_error($conn);
            }
        }
    }
}

// Ambil semua akun mekanik
$users = mysqli_query($conn, "SELECT * FROM users WHERE role = 'mekanik' ORDER BY id ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data Mekanik | SPK Prioritas Servis</title>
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
            <a href="data_kriteria.php" class="nav-item"><i class="fas fa-sliders"></i><span>Kelola Kriteria</span></a>
            <a href="data_kendaraan.php" class="nav-item"><i class="fas fa-motorcycle"></i><span>Data Kendaraan</span></a>
            <a href="input_nilai.php" class="nav-item"><i class="fas fa-screwdriver-wrench"></i><span>Input Nilai Kriteria</span></a>
            <div class="nav-divider"></div>
            <div class="nav-title">PROSES & LAPORAN</div>
            <a href="proses_topsis.php" class="nav-item"><i class="fas fa-microchip"></i><span>Proses TOPSIS</span></a>
            <a href="hasil_ranking.php" class="nav-item"><i class="fas fa-trophy"></i><span>Hasil Ranking</span></a>
            <a href="laporan_cetak.php" class="nav-item"><i class="fas fa-print"></i><span>Laporan Cetak</span></a>
            <div class="nav-divider"></div>
            <div class="nav-title">MANAJEMEN</div>
            <a href="kelola_user.php" class="nav-item active"><i class="fas fa-users-gear"></i><span>Kelola Data Mekanik</span></a>
        </div>
        <div class="sidebar-footer"><i class="fas fa-cog"></i> Versi 1.0</div>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Kelola Data Mekanik</h1>
                <p>Manajemen akun mekanik</p>
            </div>
            <div class="user-info">
                <span class="user-name">
                    <i class="fas fa-user-circle"></i> <?= $_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?>
                    <span class="role-badge admin">Admin</span>
                </span>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Keluar</a>
            </div>
        </div>

        <div class="container">
            <div class="card mb-4 shadow">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="m-0"><i class="fas fa-users me-2 text-primary"></i> Daftar Akun Mekanik</h3>
                    <button type="button" class="btn btn-primary btn-sm py-2 px-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#modalTambahMekanik"><i class="fas fa-user-plus me-1"></i> Tambah Mekanik</button>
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
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Lengkap</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Tanggal Daftar</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($user = mysqli_fetch_assoc($users)): ?>
                                <tr>
                                    <td><strong class="font-monospace text-warning">#<?= $user['id'] ?></strong></td>
                                    <td class="fw-bold text-light"><?= htmlspecialchars($user['nama_lengkap'] ?? '-') ?></td>
                                    <td class="font-monospace"><?= htmlspecialchars($user['username']) ?></td>
                                    <td>
                                        <?php if ($user['role'] == 'admin'): ?>
                                            <span class="role-badge admin fw-bold font-monospace px-3 py-2 d-inline-block">
                                                <i class="fas fa-crown me-1"></i> ADMIN
                                            </span>
                                        <?php else: ?>
                                            <span class="role-badge mekanik fw-bold font-monospace px-3 py-2 d-inline-block">
                                                <i class="fas fa-wrench me-1"></i> MEKANIK
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="font-monospace text-light opacity-75"><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                                    <td>
                                        <div class="d-flex justify-content-center gap-2">
                                            <button type="button" class="btn btn-warning text-dark btn-sm py-1 px-3 fw-bold rounded-pill" data-bs-toggle="modal" data-bs-target="#modalEditMekanik" onclick='editMekanik(<?= json_encode(["id" => $user["id"], "username" => $user["username"], "nama_lengkap" => $user["nama_lengkap"]], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                <i class="fas fa-edit me-1"></i> Edit
                                            </button>
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <a href="?hapus=<?= $user['id'] ?>" class="btn btn-danger btn-sm py-1 px-3 rounded-pill" onclick="return confirm('Yakin hapus mekanik <?= $user['username'] ?>?')">
                                                    <i class="fas fa-trash me-1"></i> Hapus
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small"><i class="fas fa-user-check text-primary me-1"></i> Akun Anda</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="card mb-4 shadow">
                <div class="card-header">
                    <h3 class="m-0"><i class="fas fa-info-circle me-2 text-primary"></i> Informasi Role User</h3>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="p-4 bg-dark bg-opacity-25 rounded-3 border border-secondary border-opacity-25 h-100">
                                <h4 class="h6 fw-bold text-warning mb-3"><i class="fas fa-crown me-2"></i> Admin</h4>
                                <p style="font-size: 13px; color: var(--text-light); line-height: 1.6;">Memiliki akses penuh ke sistem, termasuk:</p>
                                <ul class="small ps-3 mt-2" style="line-height: 1.8; color: var(--text-light);">
                                    <li>Kelola semua data kendaraan</li>
                                    <li>Kelola kriteria dan bobot kriteria</li>
                                    <li>Kelola data mekanik (tambah/hapus akun)</li>
                                    <li>Proses TOPSIS dan lihat semua laporan prioritas</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-4 bg-dark bg-opacity-25 rounded-3 border border-secondary border-opacity-25 h-100">
                                <h4 class="h6 fw-bold text-success mb-3"><i class="fas fa-wrench me-2"></i> Mekanik</h4>
                                <p style="font-size: 13px; color: var(--text-light); line-height: 1.6;">Memiliki akses terbatas untuk operasional bengkel:</p>
                                <ul class="small ps-3 mt-2" style="line-height: 1.8; color: var(--text-light);">
                                    <li>Input dan update nilai kriteria kendaraan</li>
                                    <li>Lihat hasil perankingan prioritas servis</li>
                                    <li>Cetak laporan fisik ranking</li>
                                    <li>Tidak diizinkan mengelola user dan konfigurasi kriteria</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Tambah Mekanik -->
    <div class="modal fade" id="modalTambahMekanik" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-user-plus me-2 text-primary"></i> Tambah Akun Mekanik</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" minlength="4" required>
                        </div>
                        <div class="alert alert-info m-0 small"><i class="fas fa-info-circle me-1"></i> Akun yang dibuat otomatis berperan sebagai <strong>Mekanik</strong>.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_mekanik" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Mekanik -->
    <div class="modal fade" id="modalEditMekanik" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-user-edit me-2 text-warning"></i> Edit Akun Mekanik</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" id="edit_nama" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" id="edit_username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password Baru <span class="text-muted small">(kosongkan jika tidak diubah)</span></label>
                            <input type="password" name="password" id="edit_password" class="form-control" minlength="4">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="update_mekanik" class="btn btn-warning text-dark"><i class="fas fa-save me-1"></i> Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js?v=1.1"></script>
    <script>
    function editMekanik(data) {
        document.getElementById('edit_id').value = data.id;
        document.getElementById('edit_nama').value = data.nama_lengkap || '';
        document.getElementById('edit_username').value = data.username || '';
        document.getElementById('edit_password').value = '';
    }
    </script>
</body>
</html>