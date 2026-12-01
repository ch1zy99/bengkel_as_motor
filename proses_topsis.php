<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require_once 'config/database.php';

$kriteria = getKriteria($conn);
$kendaraan = getKendaraan($conn);

function hitungTOPSIS($kendaraan, $kriteria) {
    if (count($kendaraan) == 0) return ['results' => [], 'proses' => []];
    
    $m = count($kendaraan);
    $n = count($kriteria);
    $proses = [];

    // LANGKAH 0: Matriks Keputusan (data mentah)
    $matrix = [];
    for ($i = 0; $i < $m; $i++) {
        for ($j = 0; $j < $n; $j++) {
            $field = 'c' . ($j + 1);
            $matrix[$i][$j] = (float)$kendaraan[$i][$field];
        }
    }
    $proses['matrix'] = $matrix;

    // LANGKAH 1: Normalisasi matriks (rij = xij / sqrt(sum xij^2))
    $sumSquares = [];
    for ($j = 0; $j < $n; $j++) {
        $sum = 0;
        for ($i = 0; $i < $m; $i++) {
            $sum += pow($matrix[$i][$j], 2);
        }
        $sumSquares[$j] = sqrt($sum);
    }
    $proses['sumSquares'] = $sumSquares;

    $normalized = [];
    for ($i = 0; $i < $m; $i++) {
        for ($j = 0; $j < $n; $j++) {
            $normalized[$i][$j] = ($sumSquares[$j] != 0) ? $matrix[$i][$j] / $sumSquares[$j] : 0;
        }
    }
    $proses['normalized'] = $normalized;

    // LANGKAH 2: Matriks ternormalisasi terbobot (vij = wj * rij)
    $bobot = array_column($kriteria, 'bobot');
    $proses['bobot'] = $bobot;
    $weighted = [];
    for ($i = 0; $i < $m; $i++) {
        for ($j = 0; $j < $n; $j++) {
            $weighted[$i][$j] = $normalized[$i][$j] * $bobot[$j];
        }
    }
    $proses['weighted'] = $weighted;

    // LANGKAH 3: Solusi ideal positif (A+) dan negatif (A-)
    $jenis = array_column($kriteria, 'jenis');
    $idealPos = [];
    $idealNeg = [];
    for ($j = 0; $j < $n; $j++) {
        $colValues = array_column($weighted, $j);
        if ($jenis[$j] == 'benefit') {
            $idealPos[$j] = max($colValues);
            $idealNeg[$j] = min($colValues);
        } else {
            $idealPos[$j] = min($colValues);
            $idealNeg[$j] = max($colValues);
        }
    }
    $proses['idealPos'] = $idealPos;
    $proses['idealNeg'] = $idealNeg;
    $proses['jenis']    = $jenis;

    // LANGKAH 4: Jarak separation ke solusi ideal
    $sPlus  = [];
    $sMinus = [];
    $distDetailPlus  = []; // detail per kriteria
    $distDetailMinus = [];
    for ($i = 0; $i < $m; $i++) {
        $sumPlus  = 0;
        $sumMinus = 0;
        for ($j = 0; $j < $n; $j++) {
            $dp = pow($weighted[$i][$j] - $idealPos[$j], 2);
            $dm = pow($weighted[$i][$j] - $idealNeg[$j], 2);
            $distDetailPlus[$i][$j]  = $dp;
            $distDetailMinus[$i][$j] = $dm;
            $sumPlus  += $dp;
            $sumMinus += $dm;
        }
        $sPlus[$i]  = sqrt($sumPlus);
        $sMinus[$i] = sqrt($sumMinus);
    }
    $proses['sPlus']           = $sPlus;
    $proses['sMinus']          = $sMinus;
    $proses['distDetailPlus']  = $distDetailPlus;
    $proses['distDetailMinus'] = $distDetailMinus;

    // LANGKAH 5: Nilai preferensi (CI)
    $ci = [];
    for ($i = 0; $i < $m; $i++) {
        $denom  = $sPlus[$i] + $sMinus[$i];
        $ci[$i] = ($denom != 0) ? $sMinus[$i] / $denom : 0;
    }
    $proses['ci'] = $ci;

    // Gabungkan hasil
    $results = [];
    for ($i = 0; $i < $m; $i++) {
        $results[] = [
            'id'         => $kendaraan[$i]['id'],
            'nama_motor' => $kendaraan[$i]['nama_motor'],
            'plat_nomor' => $kendaraan[$i]['plat_nomor'],
            'pemilik'    => $kendaraan[$i]['pemilik'],
            'ci'         => $ci[$i],
            'sPlus'      => $sPlus[$i],
            'sMinus'     => $sMinus[$i],
            '_idx'       => $i,
        ];
    }

    // Urutkan berdasarkan CI tertinggi
    usort($results, function($a, $b) {
        return $b['ci'] <=> $a['ci'];
    });

    // Tambahkan ranking
    foreach ($results as $idx => $r) {
        $results[$idx]['ranking'] = $idx + 1;
    }

    return ['results' => $results, 'proses' => $proses];
}

$hasilTOPSIS = [];
$message = '';

$prosesDetail = [];
if (isset($_POST['proses'])) {
    if (count($kendaraan) == 0) {
        $message = '<div class="alert alert-warning">Tidak ada data kendaraan. Silakan tambah data terlebih dahulu.</div>';
    } else {
        $topsisOutput = hitungTOPSIS($kendaraan, $kriteria);
        $hasilTOPSIS  = $topsisOutput['results'];
        $prosesDetail = $topsisOutput['proses'];

        // Simpan ke database
        mysqli_query($conn, "TRUNCATE TABLE hasil_topsis");
        foreach ($hasilTOPSIS as $h) {
            $id   = $h['id'];
            $ci   = $h['ci'];
            $rank = $h['ranking'];
            $sp   = $h['sPlus'];
            $sm   = $h['sMinus'];
            mysqli_query($conn, "INSERT INTO hasil_topsis (kendaraan_id, nilai_ci, nilai_sp, nilai_sm, ranking) VALUES ($id, $ci, $sp, $sm, $rank)");
        }
        $message = '<div class="alert alert-success">Perhitungan TOPSIS berhasil. ' . count($hasilTOPSIS) . ' data diproses.</div>';
    }
}

// Ambil hasil dari database jika ada
$queryHasil = mysqli_query($conn, "SELECT h.*, k.nama_motor, k.plat_nomor, k.pemilik 
    FROM hasil_topsis h 
    JOIN kendaraan k ON h.kendaraan_id = k.id 
    ORDER BY h.ranking ASC");
$hasilFromDb = [];
while ($row = mysqli_fetch_assoc($queryHasil)) {
    $hasilFromDb[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proses TOPSIS | SPK Prioritas Servis</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css?v=1.2">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h2> <span>AS Motor</span></h2>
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
            <a href="proses_topsis.php" class="nav-item active"><i class="fas fa-microchip"></i><span>Proses TOPSIS</span></a>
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
                <h1>Proses TOPSIS</h1>
                <p>Hitung prioritas servis dengan metode TOPSIS</p>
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
                    <h3 class="m-0"><i class="fas fa-calculator me-2 text-primary"></i> Jalankan Perhitungan TOPSIS</h3>
                    <a href="laporan_cetak.php?jenis=proses" target="_blank" class="btn-sm"><i class="fas fa-print me-1"></i> Cetak Analisis TOPSIS</a>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-4 mb-4 text-light" style="font-size: 14px;">
                        <div><i class="fas fa-motorcycle text-primary me-2"></i><strong>Jumlah Kendaraan:</strong> <span class="badge bg-secondary font-monospace px-3 py-2 rounded-pill"><?= count($kendaraan) ?></span></div>
                        <div><i class="fas fa-list-check text-primary me-2"></i><strong>Jumlah Kriteria:</strong> <span class="badge bg-secondary font-monospace px-3 py-2 rounded-pill"><?= count($kriteria) ?></span></div>
                        <div><i class="fas fa-compass text-primary me-2"></i><strong>Metode:</strong> <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 px-3 py-2 rounded-pill fw-bold">TOPSIS</span></div>
                    </div>
                    
                    <div class="mb-3">
                        <?= $message ?>
                    </div>
                    
                    <form method="POST">
                        <button type="submit" name="proses" class="btn btn-success py-2 px-4 rounded-pill fw-bold" <?= count($kendaraan) == 0 ? 'disabled' : '' ?>>
                            <i class="fas fa-play me-1"></i> Proses TOPSIS Sekarang
                        </button>
                    </form>
                </div>
            </div>
            
            <?php if (!empty($prosesDetail)): ?>
            <!-- ===================== DETAIL PROSES TOPSIS ===================== -->
            <style>
            .step-card { border-left: 4px solid #4e9af1; border-radius: 10px; background: rgba(78,154,241,.07); margin-bottom: 1.5rem; }
            .step-card .card-header { background: transparent; border-bottom: 1px solid rgba(78,154,241,.2); }
            .step-num { display: inline-flex; align-items: center; justify-content: center;
                        width: 32px; height: 32px; border-radius: 50%; font-weight: 700;
                        background: linear-gradient(135deg,#4e9af1,#6c63ff); color: #fff;
                        font-size: .85rem; margin-right: .5rem; flex-shrink: 0; }
            .tbl-proses th { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em;
                             background: rgba(78,154,241,.12); color: #a3bffa; }
            .tbl-proses td { font-size: .82rem; font-family: monospace; }
            .ideal-pos { color: #34d399; font-weight: 700; }
            .ideal-neg { color: #f87171; font-weight: 700; }
            .highlight-ci { background: rgba(52,211,153,.08) !important; }
            </style>

            <!-- LANGKAH 0: Matriks Keputusan -->
            <div class="card step-card shadow">
                <div class="card-header d-flex align-items-center">
                    <span class="step-num">0</span>
                    <h5 class="m-0 text-light">Matriks Keputusan (Data Mentah)</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">Nilai asli setiap alternatif (kendaraan) terhadap setiap kriteria.</p>
                    <div class="table-responsive">
                        <table class="table tbl-proses table-hover align-middle">
                            <thead><tr>
                                <th>#</th><th>Kendaraan</th>
                                <?php foreach ($kriteria as $k): ?><th><?= htmlspecialchars($k['nama_kriteria']) ?><br><small class="text-muted">(<?= $k['jenis'] ?>)</small></th><?php endforeach; ?>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($kendaraan as $i => $kend): ?>
                                <tr>
                                    <td class="text-muted"><?= $i+1 ?></td>
                                    <td class="fw-bold text-light"><?= htmlspecialchars($kend['nama_motor']) ?><br><small class="text-muted"><?= htmlspecialchars($kend['plat_nomor']) ?></small></td>
                                    <?php for ($j = 0; $j < count($kriteria); $j++): ?>
                                    <td><?= number_format($prosesDetail['matrix'][$i][$j], 4) ?></td>
                                    <?php endfor; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- LANGKAH 1: Normalisasi -->
            <div class="card step-card shadow">
                <div class="card-header d-flex align-items-center">
                    <span class="step-num">1</span>
                    <h5 class="m-0 text-light">Normalisasi Matriks</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-2">Formula: <code>r<sub>ij</sub> = x<sub>ij</sub> / &radic;(&sum; x<sub>ij</sub><sup>2</sup>)</code></p>
                    <div class="row mb-3">
                        <?php foreach ($kriteria as $j => $k): ?>
                        <div class="col-auto mb-2">
                            <span class="badge bg-dark border border-secondary text-light font-monospace">
                                &radic;&Sigma;(<?= htmlspecialchars($k['nama_kriteria']) ?>)<sup>2</sup> = <?= number_format($prosesDetail['sumSquares'][$j], 6) ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="table-responsive">
                        <table class="table tbl-proses table-hover align-middle">
                            <thead><tr>
                                <th>#</th><th>Kendaraan</th>
                                <?php foreach ($kriteria as $k): ?><th><?= htmlspecialchars($k['nama_kriteria']) ?></th><?php endforeach; ?>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($kendaraan as $i => $kend): ?>
                                <tr>
                                    <td class="text-muted"><?= $i+1 ?></td>
                                    <td class="fw-bold text-light"><?= htmlspecialchars($kend['nama_motor']) ?></td>
                                    <?php for ($j = 0; $j < count($kriteria); $j++): ?>
                                    <td><?= number_format($prosesDetail['normalized'][$i][$j], 6) ?></td>
                                    <?php endfor; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- LANGKAH 2: Matriks Terbobot -->
            <div class="card step-card shadow">
                <div class="card-header d-flex align-items-center">
                    <span class="step-num">2</span>
                    <h5 class="m-0 text-light">Matriks Ternormalisasi Terbobot</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-2">Formula: <code>v<sub>ij</sub> = w<sub>j</sub> &times; r<sub>ij</sub></code></p>
                    <div class="row mb-3">
                        <?php foreach ($kriteria as $j => $k): ?>
                        <div class="col-auto mb-2">
                            <span class="badge bg-dark border border-secondary text-light font-monospace">
                                w(<?= htmlspecialchars($k['nama_kriteria']) ?>) = <?= number_format($prosesDetail['bobot'][$j], 4) ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="table-responsive">
                        <table class="table tbl-proses table-hover align-middle">
                            <thead><tr>
                                <th>#</th><th>Kendaraan</th>
                                <?php foreach ($kriteria as $k): ?><th><?= htmlspecialchars($k['nama_kriteria']) ?></th><?php endforeach; ?>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($kendaraan as $i => $kend): ?>
                                <tr>
                                    <td class="text-muted"><?= $i+1 ?></td>
                                    <td class="fw-bold text-light"><?= htmlspecialchars($kend['nama_motor']) ?></td>
                                    <?php for ($j = 0; $j < count($kriteria); $j++): ?>
                                    <td><?= number_format($prosesDetail['weighted'][$i][$j], 6) ?></td>
                                    <?php endfor; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- LANGKAH 3: Solusi Ideal -->
            <div class="card step-card shadow">
                <div class="card-header d-flex align-items-center">
                    <span class="step-num">3</span>
                    <h5 class="m-0 text-light">Solusi Ideal Positif (A<sup>+</sup>) &amp; Negatif (A<sup>&minus;</sup>)</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">
                        <span class="ideal-pos">A<sup>+</sup></span>: Benefit &rarr; max, Cost &rarr; min &nbsp;|&nbsp;
                        <span class="ideal-neg">A<sup>&minus;</sup></span>: Benefit &rarr; min, Cost &rarr; max
                    </p>
                    <div class="table-responsive">
                        <table class="table tbl-proses align-middle">
                            <thead><tr>
                                <th>Solusi</th>
                                <?php foreach ($kriteria as $j => $k): ?>
                                <th><?= htmlspecialchars($k['nama_kriteria']) ?><br>
                                    <small class="text-muted"><?= $k['jenis'] ?></small></th>
                                <?php endforeach; ?>
                            </tr></thead>
                            <tbody>
                                <tr>
                                    <td class="ideal-pos fw-bold">A<sup>+</sup> (Positif)</td>
                                    <?php for ($j = 0; $j < count($kriteria); $j++): ?>
                                    <td class="ideal-pos"><?= number_format($prosesDetail['idealPos'][$j], 6) ?></td>
                                    <?php endfor; ?>
                                </tr>
                                <tr>
                                    <td class="ideal-neg fw-bold">A<sup>&minus;</sup> (Negatif)</td>
                                    <?php for ($j = 0; $j < count($kriteria); $j++): ?>
                                    <td class="ideal-neg"><?= number_format($prosesDetail['idealNeg'][$j], 6) ?></td>
                                    <?php endfor; ?>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- LANGKAH 4: Jarak Separation -->
            <div class="card step-card shadow">
                <div class="card-header d-flex align-items-center">
                    <span class="step-num">4</span>
                    <h5 class="m-0 text-light">Jarak Separation ke Solusi Ideal</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">Formula: <code>S<sup>+</sup> = &radic;(&sum;(v<sub>ij</sub>&minus;A<sup>+</sup><sub>j</sub>)<sup>2</sup>)</code> &nbsp;|&nbsp; <code>S<sup>&minus;</sup> = &radic;(&sum;(v<sub>ij</sub>&minus;A<sup>&minus;</sup><sub>j</sub>)<sup>2</sup>)</code></p>
                    <div class="table-responsive">
                        <table class="table tbl-proses table-hover align-middle">
                            <thead><tr>
                                <th>#</th><th>Kendaraan</th>
                                <?php foreach ($kriteria as $k): ?>
                                <th>(v-A<sup>+</sup>)<sup>2</sup><br><small><?= htmlspecialchars($k['nama_kriteria']) ?></small></th>
                                <?php endforeach; ?>
                                <th class="ideal-pos">S<sup>+</sup></th>
                                <?php foreach ($kriteria as $k): ?>
                                <th>(v-A<sup>&minus;</sup>)<sup>2</sup><br><small><?= htmlspecialchars($k['nama_kriteria']) ?></small></th>
                                <?php endforeach; ?>
                                <th class="ideal-neg">S<sup>&minus;</sup></th>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($kendaraan as $i => $kend): ?>
                                <tr>
                                    <td class="text-muted"><?= $i+1 ?></td>
                                    <td class="fw-bold text-light"><?= htmlspecialchars($kend['nama_motor']) ?></td>
                                    <?php for ($j = 0; $j < count($kriteria); $j++): ?>
                                    <td class="text-muted"><?= number_format($prosesDetail['distDetailPlus'][$i][$j], 8) ?></td>
                                    <?php endfor; ?>
                                    <td class="ideal-pos fw-bold"><?= number_format($prosesDetail['sPlus'][$i], 6) ?></td>
                                    <?php for ($j = 0; $j < count($kriteria); $j++): ?>
                                    <td class="text-muted"><?= number_format($prosesDetail['distDetailMinus'][$i][$j], 8) ?></td>
                                    <?php endfor; ?>
                                    <td class="ideal-neg fw-bold"><?= number_format($prosesDetail['sMinus'][$i], 6) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- LANGKAH 5: Nilai CI & Ranking -->
            <div class="card step-card shadow" style="border-left-color:#34d399;">
                <div class="card-header d-flex align-items-center">
                    <span class="step-num" style="background:linear-gradient(135deg,#34d399,#059669);">5</span>
                    <h5 class="m-0 text-light">Nilai Preferensi (CI) &amp; Ranking Akhir</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">Formula: <code>CI<sub>i</sub> = S<sup>&minus;</sup><sub>i</sub> / (S<sup>+</sup><sub>i</sub> + S<sup>&minus;</sup><sub>i</sub>)</code> &nbsp;&mdash; Semakin besar CI, semakin diprioritaskan.</p>
                    <div class="table-responsive">
                        <table class="table tbl-proses table-hover align-middle">
                            <thead><tr>
                                <th>Rank</th><th>Kendaraan</th><th>Pemilik</th>
                                <th class="ideal-pos">S<sup>+</sup></th>
                                <th class="ideal-neg">S<sup>&minus;</sup></th>
                                <th class="text-success">Nilai CI</th>
                                <th>Prioritas</th>
                            </tr></thead>
                            <tbody>
                                <?php
                                // Buat salinan hasil yang sudah diurutkan dari $hasilTOPSIS
                                $ciSorted = $hasilTOPSIS;
                                foreach ($ciSorted as $h):
                                ?>
                                <tr class="<?= $h['ranking'] == 1 ? 'ranking-1 highlight-ci' : '' ?>">
                                    <td><strong class="font-monospace">#<?= $h['ranking'] ?></strong></td>
                                    <td class="fw-bold text-light"><?= htmlspecialchars($h['nama_motor']) ?><br><small class="badge bg-secondary font-monospace"><?= htmlspecialchars($h['plat_nomor']) ?></small></td>
                                    <td><?= htmlspecialchars($h['pemilik']) ?></td>
                                    <td class="ideal-pos"><?= number_format($h['sPlus'], 6) ?></td>
                                    <td class="ideal-neg"><?= number_format($h['sMinus'], 6) ?></td>
                                    <td class="text-success fw-bold"><?= number_format($h['ci'], 6) ?></td>
                                    <td>
                                        <?php if ($h['ranking'] == 1): ?>
                                            <span class="badge-priority">SEGERA SERVIS</span>
                                        <?php elseif ($h['ranking'] <= 3): ?>
                                            <span class="badge-high">Prioritas Tinggi</span>
                                        <?php else: ?>
                                            <span class="badge-normal">Menunggu</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 text-center d-flex justify-content-center gap-3">
                        <a href="hasil_ranking.php" class="btn btn-primary py-2 px-4 rounded-pill">
                            <i class="fas fa-trophy me-1"></i> Lihat Ranking Lengkap
                        </a>
                        <a href="laporan_cetak.php?jenis=ranking" target="_blank" class="btn btn-success py-2 px-4 rounded-pill">
                            <i class="fas fa-print me-1"></i> Cetak Laporan Ranking
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Hasil dari DB (jika sudah pernah diproses sebelumnya & sesi ini tidak menampilkan proses) -->
            <?php if (count($hasilFromDb) > 0 && empty($prosesDetail)): ?>
            <div class="card mb-4 shadow">
                <div class="card-header">
                    <h3 class="m-0"><i class="fas fa-chart-line me-2 text-primary"></i> Hasil Perhitungan TOPSIS (Tersimpan)</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Nama Motor</th>
                                    <th>Plat Nomor</th>
                                    <th>Pemilik</th>
                                    <th>S+ (Ideal Positif)</th>
                                    <th>S- (Ideal Negatif)</th>
                                    <th>Nilai CI (Kedekatan)</th>
                                    <th>Prioritas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($hasilFromDb as $h): ?>
                                <tr class="<?= $h['ranking'] == 1 ? 'ranking-1' : '' ?>">
                                    <td><strong class="font-monospace">#<?= $h['ranking'] ?></strong></td>
                                    <td class="fw-bold text-light"><?= htmlspecialchars($h['nama_motor']) ?></td>
                                    <td><span class="badge bg-secondary font-monospace"><?= htmlspecialchars($h['plat_nomor']) ?></span></td>
                                    <td><?= htmlspecialchars($h['pemilik']) ?></td>
                                    <td class="font-monospace text-muted"><?= number_format($h['nilai_sp'], 6) ?></td>
                                    <td class="font-monospace text-muted"><?= number_format($h['nilai_sm'], 6) ?></td>
                                    <td><strong class="font-monospace text-success"><?= number_format($h['nilai_ci'], 6) ?></strong></td>
                                    <td>
                                        <?php if ($h['ranking'] == 1): ?>
                                            <span class="badge-priority">SEGERA SERVIS</span>
                                        <?php elseif ($h['ranking'] <= 3): ?>
                                            <span class="badge-high">Prioritas Tinggi</span>
                                        <?php else: ?>
                                            <span class="badge-normal">Menunggu</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 text-center d-flex justify-content-center gap-3">
                        <a href="hasil_ranking.php" class="btn btn-primary py-2 px-4 rounded-pill">
                            <i class="fas fa-trophy me-1"></i> Lihat Ranking Lengkap
                        </a>
                        <a href="laporan_cetak.php?jenis=ranking" target="_blank" class="btn btn-success py-2 px-4 rounded-pill">
                            <i class="fas fa-print me-1"></i> Cetak Laporan Ranking
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js?v=1.1"></script>
</body>
</html>