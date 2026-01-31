<?php
// Start session first
session_start();

include '../../includes/config.php';
include '../../includes/functions.php';

// Turn off error display untuk production
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'petugas') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if (!isset($_GET['nomor_kartu']) || empty($_GET['nomor_kartu'])) {
    echo json_encode(['success' => false, 'message' => 'Nomor kartu tidak ditemukan']);
    exit();
}

$nomor_kartu = trim($_GET['nomor_kartu']);

try {
    // Cek koneksi database
    if (!$pdo) {
        throw new Exception('Database connection failed');
    }

    // Cek data member
    $stmt = $pdo->prepare("SELECT * FROM members WHERE nomor_kartu = ?");
    if (!$stmt) {
        throw new Exception('Prepare statement failed');
    }
    
    $stmt->execute([$nomor_kartu]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($member) {
        // Cek transaksi aktif untuk mendapatkan jenis_kendaraan dan no_plat
        $stmt = $pdo->prepare("SELECT * FROM transaksi_parkir WHERE id_member = ? AND waktu_keluar IS NULL ORDER BY waktu_masuk DESC LIMIT 1");
        $stmt->execute([$member['id_member']]);
        $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($transaksi) {
            // Jika ada transaksi aktif, ambil data dari transaksi
            $response = [
                'success' => true,
                'nama' => $member['nama'],
                'jenis_kendaraan' => $transaksi['jenis_kendaraan'] ?? 'motor',
                'no_plat' => $transaksi['no_plat'] ?? $member['no_plat'],
                'status_pembayaran' => 'GRATIS (Member)',
                'waktu_masuk' => date('d/m/Y H:i:s', strtotime($transaksi['waktu_masuk']))
            ];
        } else {
            // Jika tidak ada transaksi aktif, beri pesan error
            $response = [
                'success' => false,
                'message' => 'Tidak ada transaksi aktif untuk member ini. Pastikan member sudah melakukan transaksi masuk.'
            ];
        }
        
        echo json_encode($response);
    } else {
        echo json_encode(['success' => false, 'message' => 'Member tidak ditemukan']);
    }
} catch (Exception $e) {
    // Log error untuk debugging
    error_log("Error in get_member_info.php: " . $e->getMessage());
    
    echo json_encode([
        'success' => false, 
        'message' => 'System error: ' . $e->getMessage()
    ]);
}
?>