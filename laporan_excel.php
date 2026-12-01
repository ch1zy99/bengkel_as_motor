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

// Limit jumlah kendaraan yang dicetak/diekspor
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
$res = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id");
while ($row = mysqli_fetch_assoc($res)) $kriteria_data[] = $row;

$kendaraan_data = [];
$res = mysqli_query($conn, "SELECT * FROM kendaraan ORDER BY id");
while ($row = mysqli_fetch_assoc($res)) $kendaraan_data[] = $row;

$ranking_data = [];
$res = mysqli_query($conn, "SELECT h.*, k.nama_motor, k.plat_nomor, k.pemilik, k.c1, k.c2, k.c3, k.c4, k.c5, k.c6, k.c7, k.c8 FROM hasil_topsis h JOIN kendaraan k ON h.kendaraan_id = k.id ORDER BY h.ranking ASC");
while ($row = mysqli_fetch_assoc($res)) $ranking_data[] = $row;

$limit_val = ($limit === 'all') ? count($kendaraan_data) : intval($limit);
$top_vehicle_ids = !empty($ranking_data) ? array_column(array_slice($ranking_data, 0, $limit_val), 'kendaraan_id') : [];

function prioritasLabel($ranking) {
    if ($ranking == 1) return 'SEGERA SERVIS';
    if ($ranking <= 3) return 'Prioritas Tinggi';
    if ($ranking <= 5) return 'Perhatikan';
    return 'Normal';
}
function e($v) { return htmlspecialchars($v ?? '', ENT_QUOTES); }

$filename = 'Laporan_' . ucfirst($jenis) . '_BengkelASMotor_' . date('Ymd_His') . '.xls';

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Cache-Control: max-age=0");
header("Pragma: public");

echo "\xEF\xBB\xBF";
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8"></head>
<body>
<table border="0">
    <tr><td colspan="3" style="font-size:16px;font-weight:bold;">Bengkel AS Motor</td></tr>
    <tr><td colspan="3" style="font-weight:bold;"><?= $labelJenis[$jenis] ?></td></tr>
    <tr><td colspan="3">Sistem Pendukung Keputusan Penentuan Prioritas Servis - Metode TOPSIS</td></tr>
    <tr><td colspan="3">Tanggal Cetak: <?= date('d/m/Y H:i') ?> WIB</td></tr>
</table>
<br>

<?php if ($jenis == 'ranking'): ?>
<table border="1" cellspacing="0">
    <tr style="background:#1a365d;color:#ffffff;font-weight:bold;">
        <th>Ranking</th><th>Nama Motor</th><th>Plat Nomor</th><th>Pemilik</th>
        <th>C1</th><th>C2</th><th>C3</th><th>C4</th><th>C5</th><th>C6</th><th>C7</th><th>C8</th>
        <th>D+ (S+)</th><th>D- (S-)</th><th>Nilai CI</th><th>Prioritas</th>
    </tr>
    <?php 
    $ranking_data_display = array_slice($ranking_data, 0, $limit_val);
    foreach ($ranking_data_display as $r): 
    ?>
    <tr>
        <td>#<?= $r['ranking'] ?></td>
        <td><?= e($r['nama_motor']) ?></td>
        <td><?= e($r['plat_nomor']) ?></td>
        <td><?= e($r['pemilik']) ?></td>
        <td><?= $r['c1'] ?></td><td><?= $r['c2'] ?></td><td><?= $r['c3'] ?></td><td><?= $r['c4'] ?></td>
        <td><?= $r['c5'] ?></td><td><?= $r['c6'] ?></td><td><?= $r['c7'] ?></td><td><?= $r['c8'] ?></td>
        <td><?= number_format($r['nilai_sp'], 6) ?></td>
        <td><?= number_format($r['nilai_sm'], 6) ?></td>
        <td><?= number_format($r['nilai_ci'], 6) ?></td>
        <td><?= prioritasLabel($r['ranking']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($ranking_data)): ?>
    <tr><td colspan="16">Belum ada data hasil perhitungan TOPSIS.</td></tr>
    <?php endif; ?>
</table>

<?php elseif ($jenis == 'kriteria'): ?>
<table border="1" cellspacing="0">
    <tr style="background:#1a365d;color:#ffffff;font-weight:bold;">
        <th>Kode</th><th>Nama Kriteria</th><th>Jenis</th><th>Bobot</th>
    </tr>
    <?php foreach ($kriteria_data as $k): ?>
    <tr>
        <td><?= e($k['kode']) ?></td>
        <td><?= e($k['nama_kriteria']) ?></td>
        <td><?= ucfirst($k['jenis']) ?></td>
        <td><?= number_format($k['bobot'], 2) ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<?php elseif ($jenis == 'kendaraan'): ?>
<table border="1" cellspacing="0">
    <tr style="background:#1a365d;color:#ffffff;font-weight:bold;">
        <th>No</th><th>Nama Motor</th><th>Plat Nomor</th><th>Pemilik</th>
        <th>C1</th><th>C2</th><th>C3</th><th>C4</th><th>C5</th><th>C6</th><th>C7</th><th>C8</th>
    </tr>
    <?php 
    $kendaraan_data_display = ($limit === 'all') ? $kendaraan_data : array_slice($kendaraan_data, 0, $limit_val);
    $no=1; 
    foreach ($kendaraan_data_display as $k): 
    ?>
    <tr>
        <td><?= $no++ ?></td>
        <td><?= e($k['nama_motor']) ?></td>
        <td><?= e($k['plat_nomor']) ?></td>
        <td><?= e($k['pemilik']) ?></td>
        <td><?= $k['c1'] ?></td><td><?= $k['c2'] ?></td><td><?= $k['c3'] ?></td><td><?= $k['c4'] ?></td>
        <td><?= $k['c5'] ?></td><td><?= $k['c6'] ?></td><td><?= $k['c7'] ?></td><td><?= $k['c8'] ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<?php elseif ($jenis == 'nilai'): ?>
<table border="1" cellspacing="0">
    <tr style="background:#1a365d;color:#ffffff;font-weight:bold;">
        <th>No</th><th>Alternatif (Motor)</th>
        <?php foreach ($kriteria_data as $k): ?><th><?= e($k['kode']) ?></th><?php endforeach; ?>
    </tr>
    <?php 
    $kendaraan_data_display = [];
    foreach ($kendaraan_data as $k) {
        if ($limit === 'all' || in_array($k['id'], $top_vehicle_ids)) {
            $kendaraan_data_display[] = $k;
        }
    }
    $no=1; 
    foreach ($kendaraan_data_display as $k): 
    ?>
    <tr>
        <td><?= $no++ ?></td>
        <td><?= e($k['nama_motor']) ?></td>
        <td><?= $k['c1'] ?></td><td><?= $k['c2'] ?></td><td><?= $k['c3'] ?></td><td><?= $k['c4'] ?></td>
        <td><?= $k['c5'] ?></td><td><?= $k['c6'] ?></td><td><?= $k['c7'] ?></td><td><?= $k['c8'] ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<?php elseif ($jenis == 'proses'): ?>
<table border="1" cellspacing="0">
    <tr style="background:#1a365d;color:#ffffff;font-weight:bold;">
        <th>Ranking</th><th>Nama Motor</th><th>D+ (S+)</th><th>D- (S-)</th><th>Nilai CI</th><th>Prioritas</th>
    </tr>
    <?php 
    $ranking_data_display = array_slice($ranking_data, 0, $limit_val);
    foreach ($ranking_data_display as $r): 
    ?>
    <tr>
        <td>#<?= $r['ranking'] ?></td>
        <td><?= e($r['nama_motor']) ?></td>
        <td><?= number_format($r['nilai_sp'], 6) ?></td>
        <td><?= number_format($r['nilai_sm'], 6) ?></td>
        <td><?= number_format($r['nilai_ci'], 6) ?></td>
        <td><?= prioritasLabel($r['ranking']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($ranking_data)): ?>
    <tr><td colspan="6">Belum ada data hasil perhitungan TOPSIS.</td></tr>
    <?php endif; ?>
</table>
<?php endif; ?>

<br>
<table border="0">
    <tr><td>Dicetak oleh: <?= e($_SESSION['nama_lengkap'] ?? $_SESSION['username']) ?></td></tr>
</table>
</body>
</html>
