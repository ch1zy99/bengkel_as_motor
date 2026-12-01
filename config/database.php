<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'db_bengkel_as_motor';

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Menyemai akun admin default jika belum ada admin sama sekali
$cekAdmin = mysqli_query($conn, "SELECT id FROM users WHERE role = 'admin' LIMIT 1");
if ($cekAdmin && mysqli_num_rows($cekAdmin) === 0) {
    $adminHash = password_hash('admin112', PASSWORD_DEFAULT);
    mysqli_query($conn, "INSERT INTO users (username, password, role, nama_lengkap) VALUES ('admin', '$adminHash', 'admin', 'Administrator')");
}

// Fungsi untuk mendapatkan semua kriteria
function getKriteria($conn)
{
    $result = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id");
    $data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
    return $data;
}

// Fungsi untuk mendapatkan semua kendaraan
function getKendaraan($conn)
{
    $result = mysqli_query($conn, "SELECT * FROM kendaraan ORDER BY id DESC");
    $data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
    return $data;
}

// Fungsi untuk mendapatkan user by id
function getUserById($conn, $id)
{
    $query = mysqli_query($conn, "SELECT * FROM users WHERE id = $id");
    return mysqli_fetch_assoc($query);
}
