<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require_once 'config/database.php';


$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : 'ranking';
$validJenis = ['ranking', 'kriteria', 'kendaraan', 'nilai', 'proses'];
if (!in_array($jenis, $validJenis)) $jenis = 'ranking';

$limit = isset($_GET['limit']) ? $_GET['limit'] : (($jenis == 'kendaraan') ? 'all' : '5');
$validLimits = ['5', '10', '25', '50', '100', 'all'];
if (!in_array($limit, $validLimits)) $limit = ($jenis == 'kendaraan') ? 'all' : '5';

$labelJenis = [
    'ranking'   => 'Laporan Hasil Ranking & Prioritas Servis',
    'kriteria'  => 'Laporan Data Kriteria & Bobot',
    'kendaraan' => 'Laporan Data Kendaraan Pelanggan',
    'nilai'     => 'Laporan Matriks Penilaian (Nilai Kriteria)',
    'proses'    => 'Laporan Analisis & Perhitungan TOPSIS',
];

$kriteria_data = [];
$resKriteria = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id");
while ($row = mysqli_fetch_assoc($resKriteria)) {
    $kriteria_data[] = $row;
}


$alt_labels = [];
$resAlt = mysqli_query($conn, "SELECT id FROM kendaraan ORDER BY id");
$idx = 1;
$idxMax = mysqli_num_rows($resAlt);
while ($row = mysqli_fetch_assoc($resAlt)) {
    $alt_labels[$row['id']] = 'A' . $idx++;
}

$kendaraan_data = [];
$resKendaraan = mysqli_query($conn, "SELECT * FROM kendaraan ORDER BY id");
while ($row = mysqli_fetch_assoc($resKendaraan)) {
    $row['alt_label'] = $alt_labels[$row['id']] ?? '';
    $kendaraan_data[] = $row;
}

$ranking_data = [];
$resRanking = mysqli_query($conn, "SELECT h.*, k.nama_motor, k.plat_nomor, k.pemilik,
    k.c1, k.c2, k.c3, k.c4, k.c5, k.c6, k.c7, k.c8
    FROM hasil_topsis h JOIN kendaraan k ON h.kendaraan_id = k.id
    ORDER BY h.ranking ASC");
while ($row = mysqli_fetch_assoc($resRanking)) {
    $row['alt_label'] = $alt_labels[$row['kendaraan_id']] ?? '';
    $ranking_data[] = $row;
}

// Hitung limit value numerik
$limit_val = ($limit === 'all') ? count($kendaraan_data) : intval($limit);

// Ambil ID kendaraan untuk kendaraan teratas sesuai limit
$top_vehicle_ids = !empty($ranking_data) ? array_column(array_slice($ranking_data, 0, $limit_val), 'kendaraan_id') : [];

// Hitung rata-rata CI
$totalKendaraanRanking = count($ranking_data);
$avgCi = 0;
if ($totalKendaraanRanking > 0) {
    $sumCi = array_sum(array_column($ranking_data, 'nilai_ci'));
    $avgCi = $sumCi / $totalKendaraanRanking;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $labelJenis[$jenis] ?> - Bengkel AS Motor</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/laporan_cetak.css">
</head>

<body>

    <!-- ===== PANEL KONTROL (TIDAK IKUT CETAK) ===== -->
    <div class="control-panel no-print">
        <div class="title-bar">
            <h2><i class="fas fa-print"></i> Pusat Laporan Cetak</h2>
            <p>Bengkel AS Motor — Sistem Pendukung Keputusan TOPSIS</p>
        </div>
        <div class="controls">
            <a href="dashboard.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
            <select class="select-report" onchange="gantiLaporan(this.value)">
                <option value="ranking" <?= $jenis == 'ranking'   ? 'selected' : '' ?>> Laporan Hasil Ranking & Prioritas</option>
                <option value="kriteria" <?= $jenis == 'kriteria'  ? 'selected' : '' ?>> Laporan Data Kriteria & Bobot</option>
                <option value="kendaraan" <?= $jenis == 'kendaraan' ? 'selected' : '' ?>> Laporan Data Kendaraan Pelanggan</option>
                <option value="nilai" <?= $jenis == 'nilai'     ? 'selected' : '' ?>> Laporan Matriks Penilaian</option>
                <option value="proses" <?= $jenis == 'proses'    ? 'selected' : '' ?>> Laporan Analisis TOPSIS</option>
            </select>
            <?php if ($jenis !== 'kriteria'): ?>
                <select class="select-report" style="min-width: 150px;" onchange="gantiLimit(this.value)">
                    <option value="5" <?= $limit == '5' ? 'selected' : '' ?>>5 Kendaraan</option>
                    <option value="10" <?= $limit == '10' ? 'selected' : '' ?>>10 Kendaraan</option>
                    <option value="25" <?= $limit == '25' ? 'selected' : '' ?>>25 Kendaraan</option>
                    <option value="50" <?= $limit == '50' ? 'selected' : '' ?>>50 Kendaraan</option>
                    <option value="100" <?= $limit == '100' ? 'selected' : '' ?>>100 Kendaraan</option>
                    <option value="all" <?= $limit == 'all' ? 'selected' : '' ?>>Semua Kendaraan</option>
                </select>
            <?php endif; ?>
            <a href="laporan_excel.php?jenis=<?= $jenis ?>&limit=<?= $limit ?>" class="btn-excel">
                <i class="fas fa-file-excel"></i> Ekspor Excel
            </a>
            <button class="btn-print" onclick="window.print()">
                <i class="fas fa-print"></i> Cetak Sekarang
            </button>
        </div>
    </div>

    <!-- ===== AREA DOKUMEN ===== -->
    <div class="print-area">

        <!-- KOP LAPORAN -->
        <div class="kop">
            <div class="kop-header">
                <img src="assets/logo.png" alt="Logo Bengkel AS Motor" class="kop-logo">
                <div class="kop-text">
                    <div class="bengkel-name">Bengkel AS Motor</div>
                    <div class="report-subtitle">Sistem Pendukung Keputusan Penentuan Prioritas Servis — Metode TOPSIS</div>
                    <div class="kop-info">
                        Jl. Rw. Dolar, Jatiranggon, Kec. Jatisampurna, Kota Bekasi, Jawa Barat 17432<br>
                        Telp: (+62) 812-8475-2633&nbsp;|&nbsp; Email: bengkelasmotor@gmail.com
                    </div>
                </div>
            </div>
            <div class="kop-line"></div>
            <div class="report-title"><?= $labelJenis[$jenis] ?></div>
        </div>

        <!-- ===== BODY LAPORAN ===== -->
        <div class="laporan-body">

            <?php if ($jenis == 'ranking'): ?>
                <!-- ========== LAPORAN 1: RANKING PRIORITAS SERVIS ========== -->
                <?php if (empty($ranking_data)): ?>
                    <div style="text-align:center;padding:50px;color:#dc2626;">
                        <i class="fas fa-exclamation-triangle" style="font-size:40px;"></i>
                        <h3 style="margin-top:12px;">Belum Ada Data Perhitungan TOPSIS!</h3>
                        <p style="color:#6b7280;margin-top:6px;">Silakan jalankan proses TOPSIS terlebih dahulu.</p>
                    </div>
                <?php else: ?>
                    <div class="summary-grid">
                        <div class="summary-card">
                            <div class="s-label">Total Kendaraan</div>
                            <div class="s-value"><?= $totalKendaraanRanking ?></div>
                            <div class="s-sub">Alternatif Servis</div>
                        </div>
                        <div class="summary-card">
                            <div class="s-label">Rata-rata Nilai CI</div>
                            <div class="s-value" style="font-size:15px;"><?= number_format($avgCi, 6) ?></div>
                            <div class="s-sub">Koefisien Kedekatan</div>
                        </div>
                        <div class="summary-card">
                            <div class="s-label">Prioritas Utama</div>
                            <div class="s-value">1</div>
                            <div class="s-sub">Ranking Tertinggi</div>
                        </div>
                        <div class="summary-card" style="background:linear-gradient(135deg,#fff7ed 0%,#fde68a 100%);border-color:#fca5a5;">
                            <div class="s-label">Prioritas Tinggi</div>
                            <div class="s-value" style="color:#ea580c;">
                                <?php
                                $tinggi = 0;
                                foreach ($ranking_data as $r) if ($r['ranking'] <= 3) $tinggi++;
                                echo $tinggi;
                                ?>
                            </div>
                            <div class="s-sub">Ranking 2 - 3</div>
                        </div>
                    </div>

                    <div class="section-title">
                        <i style="color:#d97706;"></i> Daftar Ranking Prioritas Servis Kendaraan (<?= $limit === 'all' ? 'Semua Kendaraan' : $limit_val . ' Kendaraan Teratas' ?>)
                    </div>

                    <table class="laporan-table">
                        <thead>
                            <tr>
                                <th style="text-align:center;width:50px;">Rank</th>
                                <th>Nama Motor</th>
                                <th>Plat Nomor</th>
                                <th>Pemilik</th>
                                <th style="text-align:center;">C1</th>
                                <th style="text-align:center;">C2 (jam)</th>
                                <th style="text-align:center;">C3</th>
                                <th style="text-align:center;">C4</th>
                                <th style="text-align:center;">C5</th>
                                <th style="text-align:right;">C6 (km)</th>
                                <th style="text-align:center;">C7</th>
                                <th style="text-align:right;">C8 (Rp)</th>
                                <th style="text-align:center;">Nilai CI</th>
                                <th style="text-align:center;">Prioritas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $ranking_data_display = array_slice($ranking_data, 0, $limit_val);
                            foreach ($ranking_data_display as $row):
                                $rClass = $row['ranking'] == 1 ? 'row-rank1' : '';
                            ?>
                                <tr class="<?= $rClass ?>">
                                    <td style="text-align:center;font-weight:800;font-size:14px;">#<?= $row['ranking'] ?></td>
                                    <td><strong><?= htmlspecialchars($row['nama_motor']) ?></strong></td>
                                    <td><?= htmlspecialchars($row['plat_nomor']) ?></td>
                                    <td><?= htmlspecialchars($row['pemilik']) ?></td>
                                    <td style="text-align:center;"><?= $row['c1'] ?></td>
                                    <td style="text-align:center;"><?= $row['c2'] ?></td>
                                    <td style="text-align:center;"><?= $row['c3'] ?></td>
                                    <td style="text-align:center;"><?= $row['c4'] ?></td>
                                    <td style="text-align:center;"><?= $row['c5'] ?></td>
                                    <td style="text-align:right;"><?= number_format($row['c6']) ?></td>
                                    <td style="text-align:center;"><?= $row['c7'] ?></td>
                                    <td style="text-align:right;">Rp<?= number_format($row['c8'], 0) ?></td>
                                    <td style="text-align:center;font-weight:700;"><?= number_format($row['nilai_ci'], 6) ?></td>
                                    <td style="text-align:center;">
                                        <?php if ($row['ranking'] == 1): ?>
                                            <span class="badge-segera">SEGERA SERVIS</span>
                                        <?php elseif ($row['ranking'] <= 3): ?>
                                            <span class="badge-tinggi">Prioritas Tinggi</span>
                                        <?php elseif ($row['ranking'] <= 5): ?>
                                            <span class="badge-perhatikan">Perhatikan</span>
                                        <?php else: ?>
                                            <span class="badge-normal">Normal</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>


            <?php elseif ($jenis == 'kriteria'): ?>
                <!-- ========== LAPORAN 2: DATA KRITERIA & BOBOT ========== -->
                <div class="summary-grid">
                    <div class="summary-card">
                        <div class="s-label">Total Kriteria</div>
                        <div class="s-value"><?= count($kriteria_data) ?></div>
                        <div class="s-sub">Kriteria Penilaian</div>
                    </div>
                    <div class="summary-card">
                        <div class="s-label">Kriteria Benefit</div>
                        <div class="s-value">
                            <?php echo count(array_filter($kriteria_data, fn($k) => $k['jenis'] == 'benefit')); ?>
                        </div>
                        <div class="s-sub">Semakin Tinggi Semakin Baik</div>
                    </div>
                    <div class="summary-card">
                        <div class="s-label">Kriteria Cost</div>
                        <div class="s-value" style="color:#ea580c;">
                            <?php echo count(array_filter($kriteria_data, fn($k) => $k['jenis'] == 'cost')); ?>
                        </div>
                        <div class="s-sub">Semakin Rendah Semakin Baik</div>
                    </div>
                    <div class="summary-card">
                        <div class="s-label">Total Bobot</div>
                        <div class="s-value" style="font-size:18px;"><?= number_format(array_sum(array_column($kriteria_data, 'bobot')), 2) ?></div>
                        <div class="s-sub">Jumlah = 1.00</div>
                    </div>
                </div>

                <div class="section-title">
                    <i style="color:#2d6a4f;"></i> Data Kriteria & Bobot Kepentingan TOPSIS
                </div>

                <table class="laporan-table">
                    <thead>
                        <tr>
                            <th style="text-align:center;width:50px;">No</th>
                            <th style="width:80px;">Kode</th>
                            <th>Nama Kriteria</th>
                            <th style="text-align:center;">Jenis</th>
                            <th style="text-align:center;">Bobot</th>
                            <th style="text-align:center;">Bobot (%)</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kriteria_data as $i => $k): ?>
                            <tr>
                                <td style="text-align:center;"><?= $i + 1 ?></td>
                                <td style="font-weight:800;color:#2d6a4f;font-size:14px;"><?= $k['kode'] ?></td>
                                <td><?= htmlspecialchars($k['nama_kriteria']) ?></td>
                                <td style="text-align:center;">
                                    <?php if ($k['jenis'] == 'benefit'): ?>
                                        <span class="badge-benefit">BENEFIT</span>
                                    <?php else: ?>
                                        <span class="badge-cost">COST</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align:center;font-weight:700;"><?= number_format($k['bobot'], 2) ?></td>
                                <td style="text-align:center;"><?= number_format($k['bobot'] * 100, 1) ?>%</td>
                                <td style="font-size:10.5px;color:#6b7280;">
                                    <?php
                                    $ketKriteria = [
                                        'C1' => 'Tingkat kerusakan mesin/komponen motor',
                                        'C2' => 'Estimasi durasi perbaikan di bengkel',
                                        'C3' => 'Ketersediaan suku cadang yang dibutuhkan',
                                        'C4' => 'Tingkat keluhan & kepuasan pelanggan',
                                        'C5' => 'Jenis pekerjaan servis yang diperlukan',
                                        'C6' => 'Jarak tempuh motor sejak servis terakhir',
                                        'C7' => 'Tahun pembuatan/produksi motor',
                                        'C8' => 'Estimasi biaya total perbaikan',
                                    ];
                                    echo $ketKriteria[$k['kode']] ?? '-';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background:#f0fdf4;font-weight:700;">
                            <td colspan="4" style="text-align:right;padding:10px 12px;color:#2d6a4f;">TOTAL BOBOT</td>
                            <td style="text-align:center;color:#2d6a4f;font-size:13px;"><?= number_format(array_sum(array_column($kriteria_data, 'bobot')), 2) ?></td>
                            <td style="text-align:center;color:#2d6a4f;">100%</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>


            <?php elseif ($jenis == 'kendaraan'): ?>
                <!-- ========== LAPORAN 3: DATA KENDARAAN ========== -->
                <div class="summary-grid">
                    <div class="summary-card">
                        <div class="s-label">Total Kendaraan</div>
                        <div class="s-value"><?= count($kendaraan_data) ?></div>
                        <div class="s-sub">Unit Motor Terdaftar</div>
                    </div>
                    <div class="summary-card">
                        <div class="s-label">Total Kriteria</div>
                        <div class="s-value"><?= count($kriteria_data) ?></div>
                        <div class="s-sub">Aspek Penilaian</div>
                    </div>
                    <div class="summary-card">
                        <div class="s-label">Status Database</div>
                        <div class="s-value" style="font-size:15px;color:#16a34a;">Aktif</div>
                        <div class="s-sub">Siap Diproses TOPSIS</div>
                    </div>
                </div>

                <div class="section-title">
                    <i style="color:#2d6a4f;"></i> Data Kendaraan Pelanggan (<?= $limit === 'all' ? 'Semua Kendaraan' : $limit_val . ' Kendaraan Pertama' ?>)
                </div>

                <?php if (empty($kendaraan_data)): ?>
                    <div style="text-align:center;padding:40px;color:#9ca3af;">
                        <i class="fas fa-inbox" style="font-size:36px;"></i>
                        <p style="margin-top:10px;">Belum ada data kendaraan terdaftar.</p>
                    </div>
                <?php else: ?>
                    <table class="laporan-table">
                        <thead>
                            <tr>
                                <th style="text-align:center;width:40px;">No</th>
                                <th>Nama Motor</th>
                                <th>Plat Nomor</th>
                                <th>Pemilik</th>
                                <th style="text-align:center;">C1<br><span style="font-weight:400;font-size:9px;">Kerusakan</span></th>
                                <th style="text-align:center;">C2<br><span style="font-weight:400;font-size:9px;">Waktu (j)</span></th>
                                <th style="text-align:center;">C3<br><span style="font-weight:400;font-size:9px;">Suku Cadang</span></th>
                                <th style="text-align:center;">C4<br><span style="font-weight:400;font-size:9px;">Keluhan</span></th>
                                <th style="text-align:center;">C5<br><span style="font-weight:400;font-size:9px;">Servis</span></th>
                                <th style="text-align:right;">C6<br><span style="font-weight:400;font-size:9px;">Jarak (km)</span></th>
                                <th style="text-align:center;">C7<br><span style="font-weight:400;font-size:9px;">Tahun</span></th>
                                <th style="text-align:right;">C8<br><span style="font-weight:400;font-size:9px;">Biaya (rb)</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $kendaraan_data_display = ($limit === 'all') ? $kendaraan_data : array_slice($kendaraan_data, 0, $limit_val);
                            foreach ($kendaraan_data_display as $i => $k):
                            ?>
                                <tr>
                                    <td style="text-align:center;font-weight:700;"><?= $i + 1 ?></td>
                                    <td><strong><?= htmlspecialchars($k['nama_motor']) ?></strong></td>
                                    <td><?= htmlspecialchars($k['plat_nomor']) ?></td>
                                    <td><?= htmlspecialchars($k['pemilik']) ?></td>
                                    <td style="text-align:center;"><?= $k['c1'] ?></td>
                                    <td style="text-align:center;"><?= $k['c2'] ?></td>
                                    <td style="text-align:center;"><?= $k['c3'] ?></td>
                                    <td style="text-align:center;"><?= $k['c4'] ?></td>
                                    <td style="text-align:center;"><?= $k['c5'] ?></td>
                                    <td style="text-align:right;"><?= number_format($k['c6']) ?></td>
                                    <td style="text-align:center;"><?= $k['c7'] ?></td>
                                    <td style="text-align:right;"><?= number_format($k['c8']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>


            <?php elseif ($jenis == 'nilai'): ?>
                <!-- ========== LAPORAN 4: MATRIKS PENILAIAN ========== -->
                <div class="summary-grid">
                    <div class="summary-card">
                        <div class="s-label">Jumlah Alternatif (m)</div>
                        <div class="s-value"><?= count($kendaraan_data) ?></div>
                        <div class="s-sub">Unit Kendaraan</div>
                    </div>
                    <div class="summary-card">
                        <div class="s-label">Jumlah Kriteria (n)</div>
                        <div class="s-value"><?= count($kriteria_data) ?></div>
                        <div class="s-sub">Aspek Penilaian</div>
                    </div>
                    <div class="summary-card">
                        <div class="s-label">Ukuran Matriks</div>
                        <div class="s-value" style="font-size:16px;"><?= count($kendaraan_data) ?> × <?= count($kriteria_data) ?></div>
                        <div class="s-sub">m × n</div>
                    </div>
                </div>

                <div class="section-title">
                    <i style="color:#2d6a4f;"></i> Matriks Keputusan Awal (X) (<?= $limit === 'all' ? 'Semua Kendaraan' : $limit_val . ' Kendaraan Teratas' ?>)
                </div>

                <?php if (empty($kendaraan_data)): ?>
                    <div style="text-align:center;padding:40px;color:#9ca3af;">
                        <i class="fas fa-inbox" style="font-size:36px;"></i>
                        <p style="margin-top:10px;">Belum ada data kendaraan untuk ditampilkan.</p>
                    </div>
                <?php else: ?>
                    <table class="laporan-table">
                        <thead>
                            <tr>
                                <th style="text-align:center;">No</th>
                                <th>Nama Motor</th>
                                <th>Plat Nomor</th>
                                <?php foreach ($kriteria_data as $kr): ?>
                                    <th style="text-align:center;"><?= $kr['kode'] ?></th>
                                <?php endforeach; ?>
                            </tr>
                            <tr style="background:#1b4332;">
                                <th colspan="3" style="text-align:center;font-size:9px;letter-spacing:1px;">Bobot</th>
                                <?php foreach ($kriteria_data as $kr): ?>
                                    <th style="text-align:center;font-size:10px;color:#86efac;"><?= number_format($kr['bobot'], 2) ?></th>
                                <?php endforeach; ?>
                            </tr>
                            <tr style="background:#14532d;">
                                <th colspan="3" style="text-align:center;font-size:9px;letter-spacing:1px;">Jenis</th>
                                <?php foreach ($kriteria_data as $kr): ?>
                                    <th style="text-align:center;font-size:9px;">
                                        <?php if ($kr['jenis'] == 'benefit'): ?>
                                            <span style="color:#86efac;">B</span>
                                        <?php else: ?>
                                            <span style="color:#fca5a5;">C</span>
                                        <?php endif; ?>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $kendaraan_data_display = [];
                            foreach ($kendaraan_data as $k) {
                                if ($limit === 'all' || in_array($k['id'], $top_vehicle_ids)) {
                                    $kendaraan_data_display[] = $k;
                                }
                            }
                            foreach ($kendaraan_data_display as $k):
                            ?>
                                <tr>
                                    <td style="text-align:center;font-weight:700;"><?= $k['alt_label'] ?></td>
                                    <td><strong><?= htmlspecialchars($k['nama_motor']) ?></strong></td>
                                    <td><?= htmlspecialchars($k['plat_nomor']) ?></td>
                                    <?php foreach ($kriteria_data as $kr):
                                        $field = strtolower($kr['kode']);
                                        $val = $k[$field];
                                    ?>
                                        <td style="text-align:center;font-weight:600;color:#1b4332;"><?= is_numeric($val) && ($field == 'c6' || $field == 'c8') ? number_format($val) : $val ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Tabel Nilai Max/Min per Kriteria -->
                    <div style="margin-top:20px;">
                        <div class="section-title">
                            <i style="color:#2d6a4f;"></i> Statistik Nilai per Kriteria
                        </div>
                        <table class="laporan-table" style="font-size:11px;">
                            <thead>
                                <tr>
                                    <th>Statistik</th>
                                    <?php foreach ($kriteria_data as $kr): ?>
                                        <th style="text-align:center;"><?= $kr['kode'] ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>Maksimum</strong></td>
                                    <?php foreach ($kriteria_data as $kr):
                                        $field = strtolower($kr['kode']);
                                        $vals = array_column($kendaraan_data, $field);
                                        $maxVal = max($vals);
                                    ?>
                                        <td style="text-align:center;font-weight:700;color:#16a34a;"><?= number_format($maxVal) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <td><strong>Minimum</strong></td>
                                    <?php foreach ($kriteria_data as $kr):
                                        $field = strtolower($kr['kode']);
                                        $vals = array_column($kendaraan_data, $field);
                                        $minVal = min($vals);
                                    ?>
                                        <td style="text-align:center;font-weight:700;color:#ea580c;"><?= number_format($minVal) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <td><strong>Rata-rata</strong></td>
                                    <?php foreach ($kriteria_data as $kr):
                                        $field = strtolower($kr['kode']);
                                        $vals = array_column($kendaraan_data, $field);
                                        $avgVal = array_sum($vals) / count($vals);
                                    ?>
                                        <td style="text-align:center;"><?= number_format($avgVal, 2) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr style="background:#f0fdf4;">
                                    <td><strong>Ideal Positif (A+)</strong></td>
                                    <?php foreach ($kriteria_data as $kr):
                                        $field = strtolower($kr['kode']);
                                        $vals = array_column($kendaraan_data, $field);
                                        $ideal = $kr['jenis'] == 'benefit' ? max($vals) : min($vals);
                                    ?>
                                        <td style="text-align:center;font-weight:700;color:#2d6a4f;"><?= number_format($ideal) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr style="background:#fff7ed;">
                                    <td><strong>Ideal Negatif (A-)</strong></td>
                                    <?php foreach ($kriteria_data as $kr):
                                        $field = strtolower($kr['kode']);
                                        $vals = array_column($kendaraan_data, $field);
                                        $idealNeg = $kr['jenis'] == 'benefit' ? min($vals) : max($vals);
                                    ?>
                                        <td style="text-align:center;font-weight:700;color:#ea580c;"><?= number_format($idealNeg) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>


            <?php elseif ($jenis == 'proses'): ?>
                <!-- ========== LAPORAN 5: ANALISIS TOPSIS ========== -->
                <?php if (empty($ranking_data)): ?>
                    <div style="text-align:center;padding:50px;color:#dc2626;">
                        <i class="fas fa-exclamation-triangle" style="font-size:40px;"></i>
                        <h3 style="margin-top:12px;">Belum Ada Data Hasil TOPSIS!</h3>
                        <p style="color:#6b7280;margin-top:6px;">Silakan jalankan proses TOPSIS terlebih dahulu.</p>
                    </div>
                <?php else: ?>

                    <div class="summary-grid">
                        <div class="summary-card">
                            <div class="s-label">Alternatif (m)</div>
                            <div class="s-value"><?= count($ranking_data) ?></div>
                            <div class="s-sub">Kendaraan Diproses</div>
                        </div>
                        <div class="summary-card">
                            <div class="s-label">Kriteria (n)</div>
                            <div class="s-value"><?= count($kriteria_data) ?></div>
                            <div class="s-sub">Aspek Penilaian</div>
                        </div>
                        <div class="summary-card">
                            <div class="s-label">Nilai CI Tertinggi</div>
                            <div class="s-value" style="font-size:14px;"><?= number_format(max(array_column($ranking_data, 'nilai_ci')), 6) ?></div>
                            <div class="s-sub">Prioritas Utama</div>
                        </div>
                        <div class="summary-card">
                            <div class="s-label">Nilai CI Terendah</div>
                            <div class="s-value" style="font-size:14px;color:#ea580c;"><?= number_format(min(array_column($ranking_data, 'nilai_ci')), 6) ?></div>
                            <div class="s-sub">Prioritas Terkecil</div>
                        </div>
                    </div>

                    <div class="section-title">
                        <i style="color:#2d6a4f;"></i> Hasil Analisis TOPSIS — Nilai Preferensi & Ranking (<?= $limit === 'all' ? 'Semua Kendaraan' : $limit_val . ' Kendaraan Teratas' ?>)
                    </div>

                    <table class="laporan-table">
                        <thead>
                            <tr>
                                <th style="text-align:center;">Rank</th>
                                <th>Nama Motor</th>
                                <th>Plat Nomor</th>
                                <th>Pemilik</th>
                                <th style="text-align:center;">Nilai D+<br><span style="font-weight:400;font-size:9px;">(Ideal Positif)</span></th>
                                <th style="text-align:center;">Nilai D−<br><span style="font-weight:400;font-size:9px;">(Ideal Negatif)</span></th>
                                <th style="text-align:center;">Nilai CI<br><span style="font-weight:400;font-size:9px;">(Preferensi)</span></th>
                                <th style="text-align:center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $ranking_data_display = array_slice($ranking_data, 0, $limit_val);
                            foreach ($ranking_data_display as $row):
                                $ci = (float)$row['nilai_ci'];
                                $dPlus  = (float)$row['nilai_sp'];
                                $dMinus = (float)$row['nilai_sm'];
                                $rClass = $row['ranking'] == 1 ? 'row-rank1' : '';
                            ?>
                                <tr class="<?= $rClass ?>">
                                    <td style="text-align:center;font-weight:800;font-size:14px;">#<?= $row['ranking'] ?></td>
                                    <td><strong><?= htmlspecialchars($row['nama_motor']) ?></strong></td>
                                    <td><?= htmlspecialchars($row['plat_nomor']) ?></td>
                                    <td><?= htmlspecialchars($row['pemilik']) ?></td>
                                    <td style="text-align:center;font-family:monospace;"><?= number_format($dPlus, 6) ?></td>
                                    <td style="text-align:center;font-family:monospace;"><?= number_format($dMinus, 6) ?></td>
                                    <td style="text-align:center;font-weight:800;font-family:monospace;color:#2d6a4f;"><?= number_format($ci, 6) ?></td>
                                    <td style="text-align:center;">
                                        <?php if ($row['ranking'] == 1): ?>
                                            <span class="badge-segera">SEGERA SERVIS</span>
                                        <?php elseif ($row['ranking'] <= 3): ?>
                                            <span class="badge-tinggi">Prioritas Tinggi</span>
                                        <?php elseif ($row['ranking'] <= 5): ?>
                                            <span class="badge-perhatikan">Perhatikan</span>
                                        <?php else: ?>
                                            <span class="badge-normal">Normal</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

            <?php endif; ?>

            <!-- ===== TANDA TANGAN ===== -->
            <div class="tanda-tangan">
                <div class="ttd-box">
                    <p>Mengetahui,</p>
                    <p style="margin-top:2px;">Pemilik Bengkel AS Motor</p>
                    <div class="ttd-space"></div>
                    <div class="ttd-name">(__________________________)</div>
                </div>
                <div class="ttd-box">
                    <?php
                    $namaHari = [
                        'Sunday' => 'Minggu',
                        'Monday' => 'Senin',
                        'Tuesday' => 'Selasa',
                        'Wednesday' => 'Rabu',
                        'Thursday' => 'Kamis',
                        'Friday' => 'Jumat',
                        'Saturday' => 'Sabtu'
                    ];
                    $namaBulan = [
                        1 => 'Januari',
                        2 => 'Februari',
                        3 => 'Maret',
                        4 => 'April',
                        5 => 'Mei',
                        6 => 'Juni',
                        7 => 'Juli',
                        8 => 'Agustus',
                        9 => 'September',
                        10 => 'Oktober',
                        11 => 'November',
                        12 => 'Desember'
                    ];
                    $hari  = $namaHari[date('l')] ?? date('l');
                    $bulan = $namaBulan[(int)date('n')] ?? date('F');
                    $tanggalIndo = $hari . ', ' . date('d') . ' ' . $bulan . ' ' . date('Y');
                    ?>
                    <p>Bekasi, <?= $tanggalIndo ?></p>
                    <p>Admin / Mekanik,</p>
                    <div class="ttd-space"></div>
                    <div class="ttd-name"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? $_SESSION['username']) ?></div>
                </div>
            </div>

        </div><!-- /.laporan-body -->
    </div><!-- /.print-area -->

    <script>
        function gantiLaporan(jenis) {
            window.location.href = 'laporan_cetak.php?jenis=' + jenis + '&limit=<?= $limit ?>';
        }

        function gantiLimit(limit) {
            window.location.href = 'laporan_cetak.php?jenis=<?= $jenis ?>&limit=' + limit;
        }
    </script>

</body>

</html>