<?php
include '../../includes/config.php';
include '../../includes/functions.php';

// Check authentication & authorization
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'petugas') {
    header('Location: ../../login.php');
    exit();
}

// PERBAIKAN: Ambil data user untuk foto profil
$stmt = $pdo->prepare("SELECT foto_profil FROM users WHERE id_user = ?");
$stmt->execute([$_SESSION['user_id']]);
$user_data = $stmt->fetch();

// PERBAIKAN: Pastikan foto profil ada di session
if (!isset($_SESSION['foto_profil'])) {
    $_SESSION['foto_profil'] = $user_data['foto_profil'] ?? null;
}

$func = new ParkirFunctions($pdo);
$petugas_id = $_SESSION['user_id'];
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';

// Clear session messages
unset($_SESSION['success']);
unset($_SESSION['error']);

// Handle tambah member dengan pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_member'])) {
    $nama = $_POST['nama'];
    $no_plat = $_POST['no_plat'];
    $jenis_kendaraan = $_POST['jenis_kendaraan'];
    $nomor_kartu = $func->generateNomorKartu();
    
    // Set tanggal tagihan menggunakan tanggal hari ini + 1 bulan
    $tanggal_tagihan = date('Y-m-d', strtotime('+1 month'));
    
    // Status otomatis LUNAS karena sudah bayar
    $tagihan_bulan_ini = 0; // Sudah dibayar
    $status_pembayaran = 'lunas';
    $created_by_petugas_id = $petugas_id;

    // Data pembayaran
    $metode_pembayaran = $_POST['metode_pembayaran'];
    $uang_bayar = $_POST['uang_bayar'];
    $total_bayar = 150000;
    $uang_kembalian = $uang_bayar - $total_bayar;

    // Validasi pembayaran
    if ($uang_bayar < $total_bayar) {
        $error = "Uang bayar tidak cukup! Minimal Rp " . number_format($total_bayar, 0, ',', '.');
    } else {
        try {
            $pdo->beginTransaction();

            // Insert member - Status langsung LUNAS
            $stmt = $pdo->prepare("INSERT INTO members 
                (nama, nomor_kartu, no_plat, jenis_kendaraan, tanggal_tagihan, tagihan_bulan_ini, status_pembayaran, created_by_petugas_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nama, $nomor_kartu, $no_plat, $jenis_kendaraan, $tanggal_tagihan, $tagihan_bulan_ini, $status_pembayaran, $created_by_petugas_id]);
            
            $member_id = $pdo->lastInsertId();

            // Catat pembayaran ke riwayat
            try {
                $stmt = $pdo->prepare("INSERT INTO riwayat_pembayaran 
                    (member_id, jumlah_bayar, metode_pembayaran, uang_bayar, uang_kembalian, tanggal_bayar, petugas_id) 
                    VALUES (?, ?, ?, ?, ?, NOW(), ?)");
                $stmt->execute([$member_id, $total_bayar, $metode_pembayaran, $uang_bayar, $uang_kembalian, $petugas_id]);
            } catch (PDOException $e) {
                // Jika tabel riwayat_pembayaran tidak ada, skip saja
            }

            $pdo->commit();
            
            $tanggal_sekarang = date('d/m/Y');
            $tanggal_tagihan_format = date('d/m/Y', strtotime($tanggal_tagihan));
            
            $_SESSION['success'] = "Member berhasil ditambahkan!<br>" .
                                 "Nomor Kartu: <strong>" . $nomor_kartu . "</strong><br>" .
                                 "Plat Nomor: <strong>" . $no_plat . "</strong><br>" .
                                 "Jenis Kendaraan: <strong>" . ucfirst($jenis_kendaraan) . "</strong><br>" .
                                 "Status: <strong class='status-lunas'>LUNAS</strong><br>" .
                                 "Pembayaran: Rp " . number_format($total_bayar, 0, ',', '.') . 
                                 " | Kembalian: Rp " . number_format($uang_kembalian, 0, ',', '.') . "<br>" .
                                 "Jatuh tempo sampai: <strong>" . $tanggal_tagihan_format . "</strong>";
            header('Location: member.php');
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    }
}

// PERBAIKAN: Handle edit member - BISA EDIT MESKIPUN SUDAH LUNAS
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_member'])) {
    $id = $_POST['id'];
    $nama = $_POST['nama'];
    $no_plat = $_POST['no_plat'];
    $jenis_kendaraan = $_POST['jenis_kendaraan'];
    
    try {
        // PERBAIKAN: Hapus pengecekan status lunas, biarkan semua data bisa diupdate
        $stmt = $pdo->prepare("UPDATE members SET nama = ?, no_plat = ?, jenis_kendaraan = ? WHERE id_member = ?");
        $stmt->execute([$nama, $no_plat, $jenis_kendaraan, $id]);
        $_SESSION['success'] = "Data member berhasil diupdate!";
        header('Location: member.php');
        exit();
        
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle pelunasan untuk member yang sudah ada (belum lunas)
if (isset($_POST['bayar_tagihan'])) {
    $id = $_POST['id'];
    $jumlah_bayar = $_POST['jumlah_bayar'];
    
    try {
        // Update status menjadi lunas dengan tanggal hari ini + 1 bulan
        $stmt = $pdo->prepare("UPDATE members SET 
            status_pembayaran = 'lunas', 
            tagihan_bulan_ini = 0, 
            tanggal_tagihan = DATE_ADD(CURDATE(), INTERVAL 1 MONTH) 
            WHERE id_member = ?");
        $stmt->execute([$id]);
        
        // Catat pembayaran ke riwayat (jika tabel riwayat_pembayaran ada)
        try {
            $stmt = $pdo->prepare("INSERT INTO riwayat_pembayaran (member_id, jumlah_bayar, tanggal_bayar, petugas_id) VALUES (?, ?, NOW(), ?)");
            $stmt->execute([$id, $jumlah_bayar, $petugas_id]);
        } catch (PDOException $e) {
            // Jika tabel riwayat_pembayaran tidak ada, skip saja
        }
        
        $tanggal_tagihan_baru = date('d/m/Y', strtotime('+1 month'));
        $_SESSION['success'] = "Pembayaran berhasil! Status member menjadi lunas.<br>" .
                             "Jatuh tempo sampai: <strong>" . $tanggal_tagihan_baru . "</strong>";
        header('Location: member.php');
        exit();
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// PERBAIKAN: Handle bayar kartu hilang
if (isset($_POST['bayar_kartu_hilang'])) {
    $id = $_POST['id'];
    $uang_bayar_kartu = $_POST['uang_bayar_kartu'];
    $total_bayar_kartu = 20000;
    $uang_kembalian_kartu = $uang_bayar_kartu - $total_bayar_kartu;

    // Validasi pembayaran kartu hilang
    if ($uang_bayar_kartu < $total_bayar_kartu) {
        $error = "Uang bayar tidak cukup! Minimal Rp " . number_format($total_bayar_kartu, 0, ',', '.');
    } else {
        try {
            // Catat pembayaran kartu hilang ke riwayat
            try {
                $stmt = $pdo->prepare("INSERT INTO riwayat_pembayaran 
                    (member_id, jumlah_bayar, metode_pembayaran, uang_bayar, uang_kembalian, tanggal_bayar, petugas_id, jenis_pembayaran) 
                    VALUES (?, ?, 'tunai', ?, ?, NOW(), ?, 'kartu_hilang')");
                $stmt->execute([$id, $total_bayar_kartu, $uang_bayar_kartu, $uang_kembalian_kartu, $petugas_id]);
            } catch (PDOException $e) {
                // Jika tabel riwayat_pembayaran tidak ada, buat yang sederhana
                try {
                    $stmt = $pdo->prepare("INSERT INTO riwayat_pembayaran 
                        (member_id, jumlah_bayar, tanggal_bayar, petugas_id) 
                        VALUES (?, ?, NOW(), ?)");
                    $stmt->execute([$id, $total_bayar_kartu, $petugas_id]);
                } catch (PDOException $e2) {
                    // Skip jika tetap error
                }
            }

            $_SESSION['success'] = "Pembayaran kartu hilang berhasil!<br>" .
                                 "Biaya: Rp " . number_format($total_bayar_kartu, 0, ',', '.') . 
                                 " | Kembalian: Rp " . number_format($uang_kembalian_kartu, 0, ',', '.') . "<br>" .
                                 "Silakan print kartu member yang baru.";
            header('Location: member.php');
            exit();
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Handle hapus member
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    try {
        // Cek status sebelum hapus
        $stmt = $pdo->prepare("SELECT status_pembayaran FROM members WHERE id_member = ?");
        $stmt->execute([$id]);
        $member = $stmt->fetch();
        
        if ($member && $member['status_pembayaran'] == 'lunas') {
            $error = "Tidak bisa menghapus member yang sudah lunas!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM members WHERE id_member = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = "Member berhasil dihapus!";
            header('Location: member.php');
            exit();
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get member details for edit
$member_edit = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM members WHERE id_member = ?");
    $stmt->execute([$id]);
    $member_edit = $stmt->fetch();
}

// Handle search by nomor kartu
$search = '';
$search_results = [];
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = trim($_GET['search']);
    
    // Search by nomor kartu
    $stmt = $pdo->prepare("SELECT * FROM members WHERE nomor_kartu LIKE ? ORDER BY tanggal_tagihan ASC");
    $stmt->execute(["%$search%"]);
    $search_results = $stmt->fetchAll();
}

// PAGINATION - Ambil data member dengan pagination
$limit = 5; // Jumlah data per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Hitung total data
if (!empty($search)) {
    // Jika sedang search, gunakan data search results
    $total_data = count($search_results);
    $members = $search_results;
} else {
    // Jika tidak search, ambil data normal dengan pagination
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM members");
    $stmt->execute();
    $total_data = $stmt->fetch()['total'];
    
    // Ambil data member dengan limit dan offset
    $stmt = $pdo->prepare("SELECT * FROM members ORDER BY tanggal_tagihan ASC LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $members = $stmt->fetchAll();
}

$total_pages = ceil($total_data / $limit);

// Hitung tanggal untuk info display
$tanggal_sekarang = date('d/m/Y');
$tanggal_bulan_depan = date('d/m/Y', strtotime('+1 month'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Member - Sistem e-Parkir</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f4f4f4;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: #2c3e50;
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }

        .header h1 {
            font-size: 1.5rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .role-badge {
            background: #3498db;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.875rem;
        }

        /* Profile Dropdown */
        .user-profile {
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }

        .profile-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 10px 0;
            min-width: 150px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .user-profile:hover .profile-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(5px);
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            padding: 8px 15px;
            color: #333;
            text-decoration: none;
            transition: background-color 0.3s ease;
        }

        .dropdown-item:hover {
            background: #f8f9fa;
        }

        .dropdown-item i {
            margin-right: 8px;
            width: 16px;
            color: #3498db;
        }

        /* PERBAIKAN: Profile Image dengan foto profil */
        .profile-img {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #3498db;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            overflow: hidden;
        }

        .profile-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            text-align: center;
            font-size: 1rem;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .btn-primary { background: #3498db; color: white; }
        .btn-primary:hover { background: #2980b9; }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-secondary:hover { background: #7f8c8d; }
        .btn-warning { background: #f39c12; color: white; }
        .btn-warning:hover { background: #e67e22; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-danger:hover { background: #c0392b; }
        .btn-info { background: #17a2b8; color: white; }
        .btn-info:hover { background: #138496; }
        .btn-success { background: #2ecc71; color: white; }
        .btn-success:hover { background: #27ae60; }

        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        .alert.success { 
            background: #d4edda; 
            color: #155724; 
            border: 1px solid #c3e6cb; 
        }
        .alert.error { 
            background: #f8d7da; 
            color: #721c24; 
            border: 1px solid #f5c6cb; 
        }
        
        /* .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .table th, .table td { padding: 1rem; text-align: left; border-bottom: 1px solid #eee; }
        .table th { background: #f8f9fa; font-weight: 600; }
        .table tr:hover { background: #f8f9fa; } */

        .table-container {
    overflow-x: auto;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    background: white;
}

.table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    min-width: 900px; /* Pastikan semua kolom muat */
}

.table th, .table td { 
    padding: 0.75rem 1rem;
    text-align: left; 
    border-bottom: 1px solid #eee;
    white-space: nowrap; /* INI YANG UTAMA */
    overflow: hidden;
    text-overflow: ellipsis;
}

.table th { 
    background: #f8f9fa; 
    font-weight: 600;
    position: sticky;
    top: 0;
}

/* Beri lebar minimum untuk kolom tertentu */
.table th:nth-child(2),  /* Nama */
.table td:nth-child(2) {
    min-width: 200px;
    max-width: 300px;
}

.table th:nth-child(1), .table td:nth-child(1) { min-width: 50px; } /* No */
.table th:nth-child(3), .table td:nth-child(3) { min-width: 120px; } /* Nomor Kartu */
.table th:nth-child(4), .table td:nth-child(4) { min-width: 100px; } /* Plat */
.table th:nth-child(5), .table td:nth-child(5) { min-width: 80px; } /* Jenis */
.table th:nth-child(6), .table td:nth-child(6) { min-width: 90px; } /* Status */
.table th:nth-child(7), .table td:nth-child(7) { min-width: 100px; } /* Tanggal */
.table th:nth-child(8), .table td:nth-child(8) { min-width: 180px; } /* Aksi */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        .page-title { color: #2c3e50; font-size: 1.8rem; }

        .status {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .status.lunas { background-color: #d4edda; color: #155724; }
        .status.belum_lunas { background-color: #f8d7da; color: #721c24; }

        .action-buttons { display: flex; gap: 5px; }
        .btn-sm { padding: 4px 8px; font-size: 12px; }
        .form-actions { display: flex; gap: 10px; margin-top: 1rem; }

        .payment-section {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-top: 2rem;
            border-left: 4px solid #17a2b8;
        }
        .payment-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .payment-info {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #2196f3;
        }

        /* Style untuk form pembayaran baru */
        .payment-new-member {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-top: 1rem;
            border-left: 4px solid #28a745;
        }

        .uang-kurang {
            color: #dc3545;
            font-weight: bold;
        }

        .uang-cukup {
            color: #28a745;
            font-weight: bold;
        }

        .status-lunas {
            color: #155724;
            font-weight: bold;
            background: #d4edda;
            padding: 2px 6px;
            border-radius: 3px;
        }

        .tanggal-info {
            background: #fff3cd;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 4px solid #ffc107;
            font-size: 14px;
        }

        /* STYLE PAGINATION */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 2rem;
            gap: 10px;
            flex-wrap: wrap;
        }

        .pagination-info {
            text-align: center;
            margin-bottom: 1rem;
            color: #6c757d;
            font-size: 14px;
        }

        .page-link {
            display: inline-block;
            padding: 8px 16px;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            text-decoration: none;
            color: #007bff;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .page-link:hover {
            background: #e9ecef;
            border-color: #007bff;
        }

        .page-link.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }

        .page-link.disabled {
            color: #6c757d;
            pointer-events: none;
            background: #f8f9fa;
            border-color: #dee2e6;
        }

        .pagination-numbers {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
            justify-content: center;
        }

        /* STYLE SEARCH BOX */
        .search-container {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #17a2b8;
        }

        .search-box {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .search-input {
            flex: 1;
            position: relative;
        }

        .search-input input {
            width: 100%;
            padding: 12px 45px 12px 15px;
            border: 2px solid #17a2b8;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .search-input input:focus {
            outline: none;
            border-color: #138496;
            box-shadow: 0 0 0 3px rgba(23, 162, 184, 0.1);
        }

        .search-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        .scanner-info {
            background: #e7f3ff;
            padding: 10px 15px;
            border-radius: 5px;
            margin-top: 10px;
            font-size: 14px;
            color: #17a2b8;
            border-left: 3px solid #17a2b8;
        }

        .search-results-info {
            background: #fff3cd;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 14px;
            color: #856404;
            border-left: 3px solid #ffc107;
        }

        .clear-search {
            margin-top: 10px;
            text-align: center;
        }

        /* Style untuk form kendaraan */
        .vehicle-section {
            background: #f0f8ff;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 1rem 0;
            border-left: 4px solid #3498db;
        }

        .vehicle-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        /* PERBAIKAN: Layout untuk edit member dalam 1 baris */
        .edit-member-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-top: 1rem;
        }

        .edit-member-form {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }

        .edit-payment-form {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid #17a2b8;
        }

        .print-card-section {
            background: #e7f3ff;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
            text-align: center;
            border-left: 4px solid #2196f3;
        }

        /* PERBAIKAN: Style untuk form kartu hilang */
        .kartu-hilang-section {
            background: #fff3cd;
            padding: 1.5rem;
            border-radius: 8px;
            margin-top: 1rem;
            border-left: 4px solid #ffc107;
        }

        .kartu-hilang-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 1rem;
        }

        .kartu-hilang-info {
            background: #fff8e1;
            padding: 12px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 3px solid #ffa000;
        }

        @media (max-width: 768px) {
            .header-content { 
                flex-direction: column; 
                gap: 1rem; 
                text-align: center; 
            }
            
            .user-info { 
                flex-direction: column; 
                gap: 0.5rem; 
            }
            
            .page-header { 
                flex-direction: column; 
                gap: 1rem; 
                text-align: center; 
            }
            
            .action-buttons { 
                flex-direction: column; 
            }
            
            .table { 
                font-size: 0.875rem; 
            }
            
            .table th, .table td { 
                padding: 0.5rem; 
            }
            
            .payment-grid { 
                grid-template-columns: 1fr; 
            }
            
            .vehicle-grid { 
                grid-template-columns: 1fr; 
            }
            
            .pagination { 
                flex-direction: column; 
            }
            
            .pagination-numbers { 
                margin: 10px 0; 
            }
            
            .search-box { 
                flex-direction: column; 
            }
            
            .edit-member-container { 
                grid-template-columns: 1fr; 
            }
            
            .kartu-hilang-grid { 
                grid-template-columns: 1fr; 
            }
        }
    </style>
</head>
<body>
    <!-- PERBAIKAN: Header dengan Profile di Navbar yang konsisten -->
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-parking"></i> Sistem e-Parkir</h1>
            <div class="user-info">
                <div class="user-profile">
                    <!-- PERBAIKAN: Tampilkan foto profil di navbar -->
                    <div class="profile-img">
                        <?php if (!empty($_SESSION['foto_profil'])): ?>
                            <img src="../../assets/profiles/<?php echo $_SESSION['foto_profil']; ?>" 
                                 alt="Profile" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="profile-img" style="display: none;">
                                <?php echo strtoupper(substr($_SESSION['nama'], 0, 1)); ?>
                            </div>
                        <?php else: ?>
                            <?php echo strtoupper(substr($_SESSION['nama'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <span class="role-badge"><?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'])); ?></span>

                    <!-- Dropdown Menu untuk Profile -->
                    <div class="profile-dropdown">
                        <a href="profile.php" class="dropdown-item">
                            <i class="fas fa-user-edit"></i> Profile
                        </a>
                        <a href="../../logout.php" class="dropdown-item">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="page-header">
            <h1 class="page-title"><i class="fas fa-id-card"></i> Kelola Member</h1>
            <a href="../index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
        </div>
        
        <?php if ($success): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!$member_edit): ?>
        <!-- Form Tambah Member -->
        <div class="card">
            <h2><i class="fas fa-plus"></i> Tambah Member Baru</h2>
            <form method="POST" id="formTambahMember">
                <div class="form-group">
                    <label>Nama Member:</label>
                    <input type="text" name="nama" required placeholder="Masukkan nama member">
                </div>
                
                <!-- Section Data Kendaraan -->
                <div class="vehicle-section">
                    <h3><i class="fas fa-car"></i> Data Kendaraan</h3>
                    
                    <div class="vehicle-grid">
                        <div class="form-group">
                            <label>Plat Nomor:</label>
                            <input type="text" name="no_plat" required placeholder="Contoh: B 1234 ABC" 
                                   style="text-transform: uppercase;" maxlength="12">
                            <small style="color: #666; font-size: 12px;">Format: B 1234 ABC</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Jenis Kendaraan:</label>
                            <select name="jenis_kendaraan" required>
                                <option value="">-- Pilih Jenis Kendaraan --</option>
                                <option value="motor">Motor</option>
                                <option value="mobil">Mobil</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Form Pembayaran untuk Member Baru -->
                <div class="payment-new-member">
                    <h3><i class="fas fa-credit-card"></i> Pembayaran Member Baru</h3>
                    
                    <div class="tanggal-info">
                        <strong><i class="fas fa-calendar-alt"></i> Informasi Masa Jatuh tempo:</strong><br>
                        • Tanggal hari ini: <strong><?php echo $tanggal_sekarang; ?></strong><br>
                        • Jatuh tempo sampai: <strong><?php echo $tanggal_bulan_depan; ?></strong> (1 bulan dari sekarang)
                    </div>

                    <div class="payment-info">
                        <strong>Informasi Biaya:</strong><br>
                        • Biaya membership: <strong>Rp 150.000</strong> per bulan<br>
                        • Pembayaran pertama wajib lunas<br>
                        • Status akan otomatis <strong class='status-lunas'>LUNAS</strong> setelah pembayaran
                    </div>

                    <div class="payment-grid">
                        <div class="form-group">
                            <label>Total Bayar:</label>
                            <input type="text" id="total_bayar_new" value="Rp 150.000" readonly 
                                   style="font-weight: bold; background-color: #e9ecef; color: #28a745; text-align: center;">
                        </div>
                        
                        <div class="form-group">
                            <label>Metode Pembayaran:</label>
                            <select name="metode_pembayaran" required style="background-color: #f8f9fa;">
                                <option value="tunai">Tunai</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Uang Bayar:</label>
                            <input type="number" name="uang_bayar" id="uang_bayar_new" required 
                                   placeholder="Masukkan jumlah uang" min="150000" value="150000"
                                   style="border: 2px solid #28a745;">
                        </div>
                        
                        <div class="form-group">
                            <label>Uang Kembalian:</label>
                            <input type="text" id="uang_kembalian_new" readonly 
                                   placeholder="Akan terisi otomatis" 
                                   style="background-color: #f8f9fa; font-weight: bold; text-align: center;">
                        </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="tambah_member" class="btn btn-success">
                        <i class="fas fa-check-circle"></i> Tambah Member & Proses Pembayaran
                    </button>
                </div>
            </form>
        </div>
        <?php else: ?>
        <!-- PERBAIKAN: Layout Edit Member dalam 1 baris -->
        <div class="card">
            <h2><i class="fas fa-edit"></i> Edit Member - <?php echo htmlspecialchars($member_edit['nama']); ?></h2>
            
            <div class="edit-member-container">
                <!-- Form Edit Data Member -->
                <div class="edit-member-form">
                    <h3><i class="fas fa-user-edit"></i> Update Data Member</h3>
                    <form method="POST">
                        <input type="hidden" name="id" value="<?php echo $member_edit['id_member']; ?>">
                        
                        <div class="form-group">
                            <label>Nama Member:</label>
                            <input type="text" name="nama" value="<?php echo htmlspecialchars($member_edit['nama']); ?>" required>
                        </div>
                        
                        <!-- Section Data Kendaraan untuk Edit -->
                        <div class="vehicle-section">
                            <h4><i class="fas fa-car"></i> Data Kendaraan</h4>
                            
                            <div class="vehicle-grid">
                                <div class="form-group">
                                    <label>Plat Nomor:</label>
                                    <input type="text" name="no_plat" value="<?php echo htmlspecialchars($member_edit['no_plat'] ?? ''); ?>" 
                                           required placeholder="Contoh: B 1234 ABC" style="text-transform: uppercase;" maxlength="12">
                                </div>
                                
                                <div class="form-group">
                                    <label>Jenis Kendaraan:</label>
                                    <select name="jenis_kendaraan" required>
                                        <option value="">-- Pilih Jenis Kendaraan --</option>
                                        <option value="motor" <?php echo ($member_edit['jenis_kendaraan'] ?? '') == 'motor' ? 'selected' : ''; ?>>Motor</option>
                                        <option value="mobil" <?php echo ($member_edit['jenis_kendaraan'] ?? '') == 'mobil' ? 'selected' : ''; ?>>Mobil</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Nomor Kartu:</label>
                            <input type="text" value="<?php echo $member_edit['nomor_kartu']; ?>" readonly style="background-color: #f8f9fa; font-weight: bold;">
                        </div>
                        
                        <div class="form-group">
                            <label>Status Pembayaran:</label>
                            <input type="text" value="<?php echo ucfirst(str_replace('_', ' ', $member_edit['status_pembayaran'])); ?>" readonly 
                                   style="background-color: <?php echo $member_edit['status_pembayaran'] == 'lunas' ? '#d4edda' : '#f8d7da'; ?>; 
                                          color: <?php echo $member_edit['status_pembayaran'] == 'lunas' ? '#155724' : '#721c24'; ?>; 
                                          font-weight: bold; width: 100%;">
                        </div>
                        
                        <?php if ($member_edit['tanggal_tagihan']): ?>
                        <div class="form-group">
                            <label>Tanggal Tagihan Berikutnya:</label>
                            <input type="text" value="<?php echo date('d/m/Y', strtotime($member_edit['tanggal_tagihan'])); ?>" readonly style="background-color: #f8f9fa;">
                        </div>
                        <?php endif; ?>
                        
                        <div class="form-actions">
                            <button type="submit" name="edit_member" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Member
                            </button>
                            <a href="member.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>

                <!-- PERBAIKAN: Tampilkan form pembayaran untuk yang belum lunas, dan print card untuk semua status -->
                <div class="edit-payment-form">
                    <?php if ($member_edit['status_pembayaran'] == 'belum_lunas'): ?>
                    <!-- Form Pembayaran untuk Member yang belum lunas -->
                    <h3><i class="fas fa-credit-card"></i> Pelunasan Kartu Member</h3>
                    
                    <div class="tanggal-info">
                        <strong><i class="fas fa-calendar-alt"></i> Informasi Masa Jatuh tempo:</strong><br>
                        • Tanggal hari ini: <strong><?php echo $tanggal_sekarang; ?></strong><br>
                        • Jatuh tempo sampai: <strong><?php echo $tanggal_bulan_depan; ?></strong> (1 bulan dari sekarang)
                    </div>
                    
                    <div class="payment-info">
                        <strong>Informasi Pembayaran:</strong><br>
                        • Biaya membership: Rp 150.000 per bulan<br>
                        • Tagihan saat ini: Rp <?php echo number_format($member_edit['tagihan_bulan_ini'], 0, ',', '.'); ?><br>
                        • Status: <strong class="status belum_lunas">Belum Lunas</strong><br>
                        <?php if ($member_edit['tanggal_tagihan']): ?>
                            • Tagihan berikutnya: <?php echo date('d/m/Y', strtotime($member_edit['tanggal_tagihan'])); ?>
                        <?php endif; ?>
                    </div>

                    <form method="POST" id="formPembayaran">
                        <input type="hidden" name="id" value="<?php echo $member_edit['id_member']; ?>">
                        
                        <div class="payment-grid">
                            <div class="form-group">
                                <label>Total Bayar:</label>
                                <input type="text" id="total_bayar" value="Rp 150.000" readonly style="font-weight: bold; background-color: #e9ecef;">
                            </div>
                            
                            <div class="form-group">
                                <label>Uang Bayar:</label>
                                <input type="number" name="jumlah_bayar" id="uang_bayar" required 
                                       placeholder="Masukkan jumlah uang" min="150000" value="150000">
                            </div>
                            
                            <div class="form-group">
                                <label>Kembalian:</label>
                                <input type="text" id="uang_kembali" readonly placeholder="Akan terisi otomatis" style="background-color: #f8f9fa;">
                            </div>
                            
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" name="bayar_tagihan" class="btn btn-success" style="width: 100%;">
                                    <i class="fas fa-check-circle"></i> Konfirmasi Pembayaran
                                </button>
                            </div>
                        </div>
                    </form>
                    <?php else: ?>
                    <!-- Informasi untuk member yang sudah lunas -->
                    <h3><i class="fas fa-check-circle" style="color: #28a745;"></i> Status Member LUNAS</h3>
                    
                    <div class="payment-info">
                        <strong>Informasi Member:</strong><br>
                        • Status: <strong class="status-lunas">LUNAS</strong><br>
                        • Nomor Kartu: <strong><?php echo $member_edit['nomor_kartu']; ?></strong><br>
                        <?php if ($member_edit['tanggal_tagihan']): ?>
                            • Jatuh tempo: <strong><?php echo date('d/m/Y', strtotime($member_edit['tanggal_tagihan'])); ?></strong><br>
                        <?php endif; ?>
                        • Jenis Kendaraan: <strong><?php echo ucfirst($member_edit['jenis_kendaraan'] ?? 'Motor'); ?></strong><br>
                        • Plat Nomor: <strong><?php echo htmlspecialchars($member_edit['no_plat'] ?? '-'); ?></strong>
                    </div>
                    <?php endif; ?>

                    <!-- PERBAIKAN: Form Bayar Kartu Hilang untuk semua status -->
                    <div class="kartu-hilang-section">
                        <h4><i class="fas fa-exclamation-triangle"></i> Kartu Hilang/Rusak</h4>
                        <p>Jika kartu member hilang atau rusak, bayar biaya penggantian untuk mencetak kartu baru.</p>
                        
                        <div class="kartu-hilang-info">
                            <strong>Informasi Biaya:</strong><br>
                            • Biaya penggantian kartu: <strong>Rp 20.000</strong><br>
                            • Setelah pembayaran, silakan print kartu yang baru
                        </div>

                        <form method="POST" id="formKartuHilang">
                            <input type="hidden" name="id" value="<?php echo $member_edit['id_member']; ?>">
                            
                            <div class="kartu-hilang-grid">
                                <div class="form-group">
                                    <label>Total Bayar:</label>
                                    <input type="text" id="total_bayar_kartu" value="Rp 20.000" readonly 
                                           style="font-weight: bold; background-color: #e9ecef; color: #ff9800; text-align: center;">
                                </div>
                                
                                <div class="form-group">
                                    <label>Uang Bayar:</label>
                                    <input type="number" name="uang_bayar_kartu" id="uang_bayar_kartu" required 
                                           placeholder="Masukkan jumlah uang" min="20000" value="20000"
                                           style="border: 2px solid #ff9800;">
                                </div>
                                
                                <div class="form-group">
                                    <label>Kembalian:</label>
                                    <input type="text" id="uang_kembalian_kartu" readonly 
                                           placeholder="Akan terisi otomatis" 
                                           style="background-color: #f8f9fa; font-weight: bold; text-align: center;">
                                </div>
                                
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="submit" name="bayar_kartu_hilang" class="btn btn-warning" style="width: 100%;">
                                        <i class="fas fa-credit-card"></i> Bayar Kartu Hilang
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Search Box -->
        <div class="search-container">
            <form method="GET" action="">
                <div class="search-box">
                    <div class="search-input">
                        <input type="text" 
                               name="search" 
                               id="searchInput"
                               value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Ketik atau scan nomor kartu member..."
                               autocomplete="off">
                        <div class="search-icon">
                            <i class="fas fa-search"></i>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Cari
                    </button>
                    <?php if (!empty($search)): ?>
                    <a href="member.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                    <?php endif; ?>
                </div>
            </form>
            
            <?php if (!empty($search)): ?>
            <div class="search-results-info">
                <i class="fas fa-info-circle"></i>
                <strong>Hasil pencarian untuk:</strong> "<?php echo htmlspecialchars($search); ?>"
                <br><strong>Ditemukan:</strong> <?php echo count($search_results); ?> member
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Daftar Member -->
        <div class="card">
            <h2><i class="fas fa-list"></i> Daftar Member 
                <?php if (!empty($search)): ?>
                <span style="font-size: 1rem; color: #6c757d;">(Hasil Pencarian)</span>
                <?php else: ?>
                <?php endif; ?>
            </h2>
            
            <?php if (!empty($search) && empty($members)): ?>
            <div class="alert error" style="text-align: center;">
                <i class="fas fa-exclamation-triangle"></i> 
                Tidak ditemukan member dengan nomor kartu "<?php echo htmlspecialchars($search); ?>"
            </div>
            <?php endif; ?>
            
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Member</th>
                            <th>Nomor Kartu</th>
                            <th>Plat Nomor</th>
                            <th>Jenis Kendaraan</th>
                            <th>Status</th>
                            <th>Tanggal Tagihan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($members)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center;">Tidak ada data member</td>
                        </tr>
                        <?php else: ?>
                        <?php 
                        $start_number = ($page - 1) * $limit + 1;
                        foreach ($members as $index => $m): 
                        ?>
                        <tr>
                            <td><?php echo $start_number + $index; ?></td>
                            <td style>
                                <strong><?php echo htmlspecialchars($m['nama']); ?></strong>
                            </td>
                            <td>
                                <strong style="color: #007bff;"><?php echo $m['nomor_kartu']; ?></strong>
                                <?php if (!empty($search)): ?>
                                <div style="color: #28a745; font-size: 11px; margin-top: 2px;">
                                    <i class="fas fa-check-circle"></i> Cocok dengan pencarian
                                </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($m['no_plat'] ?? '-'); ?></strong>
                            </td>
                            <td>
                                <span class="status <?php echo $m['jenis_kendaraan'] ?? 'motor'; ?>">
                                    <?php echo ucfirst($m['jenis_kendaraan'] ?? 'Motor'); ?>
                                </span>
                            </td>
                            <td>
                                <span class="status <?php echo $m['status_pembayaran']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $m['status_pembayaran'])); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo $m['tanggal_tagihan'] ? date('d/m/Y', strtotime($m['tanggal_tagihan'])) : '-'; ?>
                            </td>
                            <td class="action-buttons">
                                <!-- PERBAIKAN: Hapus target="_blank" agar tidak buka tab baru -->
                                <a href="detail_member.php?id=<?php echo $m['id_member']; ?>" class="btn btn-info btn-sm">
                                    <i class="fas fa-print"></i> Print
                                </a>
                                <!-- PERBAIKAN: Hapus kondisi disabled untuk tombol edit -->
                                <a href="?edit=<?php echo $m['id_member']; ?>" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="?hapus=<?php echo $m['id_member']; ?>" 
                                class="btn btn-danger btn-sm" 
                                onclick="return confirm('Yakin hapus member?')"
                                <?php echo ($m['status_pembayaran'] == 'lunas') ? 'disabled style="opacity:0.5; cursor:not-allowed;" title="Member sudah lunas, tidak bisa dihapus"' : ''; ?>>
                                    <i class="fas fa-trash"></i> Hapus
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION - Hanya tampil jika tidak sedang search -->
            <?php if ($total_pages > 1 && empty($search)): ?>
            <div class="pagination">
                <!-- Previous Button -->
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i> Prev
                    </a>
                <?php else: ?>
                    <span class="page-link disabled">
                        <i class="fas fa-chevron-left"></i> Prev
                    </span>
                <?php endif; ?>

                <!-- Page Numbers -->
                <div class="pagination-numbers">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="page-link active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>" class="page-link"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>

                <!-- Next Button -->
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>" class="page-link">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php else: ?>
                    <span class="page-link disabled">
                        Next <i class="fas fa-chevron-right"></i>
                    </span>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($search)): ?>
            <div class="clear-search">
                <a href="member.php" class="btn btn-secondary">
                    <i class="fas fa-list"></i> Tampilkan Semua Member
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // JavaScript untuk menghitung kembalian pembayaran member baru
            const uangBayarInputNew = document.getElementById('uang_bayar_new');
            const uangKembalianInputNew = document.getElementById('uang_kembalian_new');

            if (uangBayarInputNew && uangKembalianInputNew) {
                uangBayarInputNew.addEventListener('input', hitungKembalianMemberBaru);
                hitungKembalianMemberBaru(); // Hitung awal
            }

            function hitungKembalianMemberBaru() {
                const totalBayar = 150000;
                const uangBayar = parseFloat(uangBayarInputNew.value) || 0;
                const kembalian = uangBayar - totalBayar;
                
                if (uangBayar >= totalBayar) {
                    uangKembalianInputNew.value = 'Rp ' + kembalian.toLocaleString('id-ID');
                    uangKembalianInputNew.style.color = 'green';
                    uangKembalianInputNew.style.fontWeight = 'bold';
                    uangKembalianInputNew.style.border = '2px solid #28a745';
                } else {
                    uangKembalianInputNew.value = 'Uang kurang: Rp ' + Math.abs(kembalian).toLocaleString('id-ID');
                    uangKembalianInputNew.style.color = 'red';
                    uangKembalianInputNew.style.fontWeight = 'bold';
                    uangKembalianInputNew.style.border = '2px solid #dc3545';
                }
            }

            // JavaScript untuk menghitung kembalian pembayaran member yang sudah ada
            const uangBayarInput = document.getElementById('uang_bayar');
            const uangKembaliInput = document.getElementById('uang_kembali');

            if (uangBayarInput && uangKembaliInput) {
                uangBayarInput.addEventListener('input', hitungKembalianMember);
                hitungKembalianMember();
            }

            function hitungKembalianMember() {
                const totalBayar = 150000;
                const uangBayar = parseFloat(uangBayarInput.value) || 0;
                const kembalian = uangBayar - totalBayar;
                
                if (uangBayar >= totalBayar) {
                    uangKembaliInput.value = 'Rp ' + kembalian.toLocaleString('id-ID');
                    uangKembaliInput.style.color = 'green';
                    uangKembaliInput.style.fontWeight = 'bold';
                } else {
                    uangKembaliInput.value = 'Uang kurang: Rp ' + Math.abs(kembalian).toLocaleString('id-ID');
                    uangKembaliInput.style.color = 'red';
                    uangKembaliInput.style.fontWeight = 'bold';
                }
            }

            // PERBAIKAN: JavaScript untuk menghitung kembalian pembayaran kartu hilang
            const uangBayarKartuInput = document.getElementById('uang_bayar_kartu');
            const uangKembalianKartuInput = document.getElementById('uang_kembalian_kartu');

            if (uangBayarKartuInput && uangKembalianKartuInput) {
                uangBayarKartuInput.addEventListener('input', hitungKembalianKartuHilang);
                hitungKembalianKartuHilang(); // Hitung awal
            }

            function hitungKembalianKartuHilang() {
                const totalBayar = 20000;
                const uangBayar = parseFloat(uangBayarKartuInput.value) || 0;
                const kembalian = uangBayar - totalBayar;
                
                if (uangBayar >= totalBayar) {
                    uangKembalianKartuInput.value = 'Rp ' + kembalian.toLocaleString('id-ID');
                    uangKembalianKartuInput.style.color = 'green';
                    uangKembalianKartuInput.style.fontWeight = 'bold';
                    uangKembalianKartuInput.style.border = '2px solid #28a745';
                } else {
                    uangKembalianKartuInput.value = 'Uang kurang: Rp ' + Math.abs(kembalian).toLocaleString('id-ID');
                    uangKembalianKartuInput.style.color = 'red';
                    uangKembalianKartuInput.style.fontWeight = 'bold';
                    uangKembalianKartuInput.style.border = '2px solid #dc3545';
                }
            }

            // JavaScript untuk Scanner Support
            const searchInput = document.getElementById('searchInput');
            
            if (searchInput) {
                // Focus pada input search ketika halaman dimuat
                searchInput.focus();
                
                // Handle scanner input (biasanya scanner mengirimkan Enter setelah scan)
                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        // Submit form ketika Enter ditekan
                        this.form.submit();
                    }
                });

                // Auto-submit ketika input panjang (untuk scanner yang tidak mengirim Enter)
                let scannerTimeout;
                searchInput.addEventListener('input', function() {
                    clearTimeout(scannerTimeout);
                    
                    // Jika input panjang (lebih dari 5 karakter), anggap dari scanner
                    if (this.value.length >= 6) {
                        scannerTimeout = setTimeout(() => {
                            this.form.submit();
                        }, 500); // Delay 500ms untuk memastikan input selesai
                    }
                });

                // Clear input ketika halaman dimuat (untuk menghindari cache)
                if (!searchInput.value) {
                    searchInput.value = '';
                }
            }

            // Auto-format plat nomor
            const platInput = document.querySelector('input[name="no_plat"]');
            if (platInput) {
                platInput.addEventListener('input', function(e) {
                    let value = e.target.value.toUpperCase();
                    // Hanya izinkan huruf, angka, dan spasi
                    value = value.replace(/[^A-Z0-9\s]/g, '');
                    e.target.value = value;
                });
            }

            // Keyboard shortcut untuk focus ke search box
            document.addEventListener('keydown', function(e) {
                // Ctrl + F atau / untuk focus ke search
                if ((e.ctrlKey && e.key === 'f') || e.key === '/') {
                    e.preventDefault();
                    if (searchInput) {
                        searchInput.focus();
                        searchInput.select();
                    }
                }
            });
        });
    </script>
</body>
</html>