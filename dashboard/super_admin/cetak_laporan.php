<?php
include '../../includes/config.php';
include '../../includes/functions.php';

// Check authentication & authorization
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'super_admin') {
    header('Location: ../../login.php');
    exit();
}

// Filter parameters
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Build query dengan filter
$where_conditions = [];
$params = [];

// Filter berdasarkan tahun
if (!empty($tahun)) {
    $where_conditions[] = "YEAR(tp.waktu_masuk) = ?";
    $params[] = $tahun;
}

// Filter berdasarkan bulan
if (!empty($bulan)) {
    $where_conditions[] = "MONTH(tp.waktu_masuk) = ?";
    $params[] = $bulan;
}

// Filter berdasarkan tanggal
if (!empty($tanggal)) {
    $where_conditions[] = "DAY(tp.waktu_masuk) = ?";
    $params[] = $tanggal;
}

// Filter berdasarkan status
if (!empty($status)) {
    $where_conditions[] = "tp.status_bayar = ?";
    $params[] = $status;
}

$where_sql = '';
if (!empty($where_conditions)) {
    $where_sql = "WHERE " . implode(" AND ", $where_conditions);
}

// Query untuk data laporan
$sql = "
    SELECT tp.*, u.nama as nama_petugas, m.nama as nama_member 
    FROM transaksi_parkir tp 
    LEFT JOIN users u ON tp.id_petugas = u.id_user 
    LEFT JOIN members m ON tp.id_member = m.id_member 
    $where_sql
    ORDER BY tp.waktu_masuk DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transaksi = $stmt->fetchAll();

// Summary
$summary_sql = "
    SELECT 
        COUNT(*) as total_transaksi,
        COALESCE(SUM(total_bayar), 0) as total_pendapatan,
        COUNT(DISTINCT id_petugas) as total_petugas
    FROM transaksi_parkir tp
    WHERE status_bayar = 'sudah_bayar'
    " . (!empty($where_conditions) ? " AND " . implode(" AND ", $where_conditions) : "");

$stmt = $pdo->prepare($summary_sql);
$stmt->execute($params);
$summary = $stmt->fetch();

// Generate keterangan periode untuk PDF
$periode_info = "";
if (!empty($tanggal)) {
    $periode_info = "Tanggal: " . $tanggal . " " . date('F Y', strtotime($tahun . '-' . $bulan . '-01'));
} elseif (!empty($bulan)) {
    $periode_info = "Bulan: " . date('F Y', strtotime($tahun . '-' . $bulan . '-01'));
} else {
    $periode_info = "Tahun: " . $tahun;
}

if (!empty($status)) {
    $periode_info .= " | Status: " . ucfirst(str_replace('_', ' ', $status));
}

// Generate HTML untuk PDF
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi e-Parkir</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .header h1 { margin: 0; color: #2c3e50; font-size: 24px; }
        .header h2 { margin: 5px 0; color: #666; font-size: 16px; font-weight: normal; }
        .periode-info { text-align: center; margin-bottom: 15px; padding: 10px; background: #f8f9fa; border-radius: 5px; }
        .periode-info strong { color: #2c3e50; }
        .summary { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .summary-card { background: #f8f9fa; padding: 15px; border-radius: 5px; text-align: center; flex: 1; margin: 0 10px; border: 1px solid #ddd; }
        .summary-card h3 { margin: 0 0 10px 0; font-size: 14px; color: #666; }
        .summary-card p { margin: 0; font-size: 18px; font-weight: bold; color: #2c3e50; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 12px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .status { padding: 4px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; }
        .status.sudah_bayar { background-color: #d4edda; color: #155724; }
        .status.belum_bayar { background-color: #f8d7da; color: #721c24; }
        .footer { margin-top: 30px; text-align: right; color: #666; font-size: 12px; border-top: 1px solid #ddd; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>LAPORAN TRANSAKSI e-PARKIR</h1>
        <h2>Sistem e-Parkir - Super Admin</h2>
    </div>

    <div class="periode-info">
        <strong>Periode Laporan:</strong> ' . $periode_info . '
    </div>

    <div class="summary">
        <div class="summary-card">
            <h3>Total Transaksi</h3>
            <p>' . $summary['total_transaksi'] . '</p>
        </div>
        <div class="summary-card">
            <h3>Total Pendapatan</h3>
            <p>' . formatRupiah($summary['total_pendapatan']) . '</p>
        </div>
        <div class="summary-card">
            <h3>Total Petugas</h3>
            <p>' . $summary['total_petugas'] . '</p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Jenis</th>
                <th>Petugas</th>
                <th>Member</th>
                <th>Waktu Masuk</th>
                <th>Waktu Keluar</th>
                <th>Total Bayar</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>';

if (empty($transaksi)) {
    $html .= '<tr><td colspan="9" style="text-align: center;">Tidak ada data transaksi</td></tr>';
} else {
    foreach ($transaksi as $index => $t) {
        $html .= '
            <tr>
                <td>' . ($index + 1) . '</td>
                <td>' . $t['kode_karcis'] . '</td>
                <td>' . ucfirst(str_replace('_', ' ', $t['jenis_pengguna'])) . '</td>
                <td>' . $t['nama_petugas'] . '</td>
                <td>' . ($t['nama_member'] ?: '-') . '</td>
                <td>' . date('d/m/Y H:i', strtotime($t['waktu_masuk'])) . '</td>
                <td>' . ($t['waktu_keluar'] ? date('d/m/Y H:i', strtotime($t['waktu_keluar'])) : '-') . '</td>
                <td>' . ($t['total_bayar'] ? formatRupiah($t['total_bayar']) : '-') . '</td>
                <td><span class="status ' . $t['status_bayar'] . '">' . ucfirst(str_replace('_', ' ', $t['status_bayar'])) . '</span></td>
            </tr>';
    }
}

$html .= '
        </tbody>
    </table>

    <div class="footer">
        <p>Dicetak pada: ' . date('d/m/Y H:i:s') . '</p>
        <p>Oleh: ' . $_SESSION['nama'] . ' (Super Admin)</p>
    </div>
</body>
</html>';

// Output HTML untuk testing (bisa dihapus setelah testing)
// echo $html; exit;

// Gunakan library Dompdf
require_once '../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

try {
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'Arial');
    
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    
    $dompdf->stream('laporan_transaksi_' . date('Y-m-d') . '.pdf', [
        'Attachment' => true
    ]);
    
} catch (Exception $e) {
    echo "Error generating PDF: " . $e->getMessage();
}
?>