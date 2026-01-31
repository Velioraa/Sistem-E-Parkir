<?php
include '../../includes/config.php';
include '../../includes/functions.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'petugas') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if (!isset($_GET['kode_karcis'])) {
    echo json_encode(['success' => false, 'message' => 'Kode karcis tidak ditemukan']);
    exit();
}

$kode_karcis = $_GET['kode_karcis'];

try {
    $stmt = $pdo->prepare("SELECT * FROM transaksi_parkir WHERE kode_karcis = ? AND waktu_keluar IS NULL");
    $stmt->execute([$kode_karcis]);
    $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($transaksi) {
        echo json_encode([
            'success' => true,
            'waktu_masuk' => date('d/m/Y H:i:s', strtotime($transaksi['waktu_masuk'])),
            'jenis_kendaraan' => $transaksi['jenis_kendaraan'],
            'no_plat' => $transaksi['no_plat'],
            'jenis_pengguna' => $transaksi['jenis_pengguna']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Kode karcis tidak valid atau sudah keluar']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>