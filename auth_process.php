<?php
session_start();
require_once 'config/database.php';

$login_error = '';
$register_error = '';
$register_success = '';

// Check URL query parameters for active panel
$active_panel = 'login';
if (isset($_GET['action']) && $_GET['action'] === 'register') {
    $active_panel = 'register';
}

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    
    $query = "SELECT * FROM users WHERE username = '$username'";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            header("Location: dashboard.php");
            exit();
        } else {
            $login_error = "Password salah!";
        }
    } else {
        $login_error = "Username tidak ditemukan!";
    }
    $active_panel = 'login';
}

if (isset($_POST['register'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = 'mekanik';
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    
    if (empty($username) || empty($password) || empty($nama_lengkap)) {
        $register_error = "Semua field harus diisi!";
    } elseif ($password != $confirm_password) {
        $register_error = "Password dan Konfirmasi Password tidak sama!";
    } elseif (strlen($password) < 4) {
        $register_error = "Password minimal 4 karakter!";
    } else {
        $check = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username'");
        if (mysqli_num_rows($check) > 0) {
            $register_error = "Username '$username' sudah terdaftar!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $query = "INSERT INTO users (username, password, role, nama_lengkap) 
                      VALUES ('$username', '$hashed_password', '$role', '$nama_lengkap')";
            
            if (mysqli_query($conn, $query)) {
                $register_success = "Akun berhasil didaftarkan! Silakan login.";
                $active_panel = 'login'; // Switch to login to let them sign in
            } else {
                $register_error = "Gagal mendaftar: " . mysqli_error($conn);
            }
        }
    }
    if (!empty($register_error)) {
        $active_panel = 'register';
    }
}

// Fetch real-time statistics for landing page
$totalKendaraan = 0;
$totalKriteria = 0;
$totalUser = 0;
if ($conn) {
    $qK = mysqli_query($conn, "SELECT COUNT(*) as total FROM kendaraan");
    if ($qK) {
        $totalKendaraan = mysqli_fetch_assoc($qK)['total'];
    }
    $qCrit = mysqli_query($conn, "SELECT COUNT(*) as total FROM kriteria");
    if ($qCrit) {
        $totalKriteria = mysqli_fetch_assoc($qCrit)['total'];
    }
    $qU = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
    if ($qU) {
        $totalUser = mysqli_fetch_assoc($qU)['total'];
    }
}
?>
