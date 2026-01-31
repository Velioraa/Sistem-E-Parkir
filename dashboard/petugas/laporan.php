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

$petugas_id = $_SESSION['user_id'];

// Konfigurasi pagination
$records_per_page = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Filter parameters
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$jenis_pengguna = isset($_GET['jenis_pengguna']) ? $_GET['jenis_pengguna'] : '';

// Build query dengan filter
$where_conditions = ["tp.id_petugas = ?"];
$params = [$petugas_id];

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

// Filter berdasarkan jenis pengguna
if (!empty($jenis_pengguna)) {
    $where_conditions[] = "tp.jenis_pengguna = ?";
    $params[] = $jenis_pengguna;
}

$where_sql = '';
if (!empty($where_conditions)) {
    $where_sql = "WHERE " . implode(" AND ", $where_conditions);
}

// Query untuk total records (untuk pagination)
$count_sql = "
    SELECT COUNT(*) as total 
    FROM transaksi_parkir tp 
    LEFT JOIN users u ON tp.id_petugas = u.id_user 
    LEFT JOIN members m ON tp.id_member = m.id_member 
    $where_sql
";

$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_records = $stmt->fetch()['total'];
$total_pages = ceil($total_records / $records_per_page);

// Query untuk data dengan pagination
$sql = "
    SELECT tp.*, u.nama as nama_petugas, m.nama as nama_member, m.nomor_kartu as kode_kartu_member
    FROM transaksi_parkir tp 
    LEFT JOIN users u ON tp.id_petugas = u.id_user 
    LEFT JOIN members m ON tp.id_member = m.id_member 
    $where_sql
    ORDER BY tp.waktu_masuk DESC 
    LIMIT $offset, $records_per_page
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transaksi = $stmt->fetchAll();

// Summary dengan filter yang sama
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

// Build URL untuk cetak PDF
$filter_params = http_build_query([
    'tahun' => $tahun,
    'bulan' => $bulan,
    'tanggal' => $tanggal,
    'status' => $status,
    'jenis_pengguna' => $jenis_pengguna
]);
$pdf_url = "cetak_laporan.php?$filter_params";

// Get filter info untuk ditampilkan
$filter_info = "";
if (!empty($tanggal)) {
    $filter_info = "Tanggal: " . $tanggal . " " . date('F Y', strtotime($tahun . '-' . $bulan . '-01'));
} elseif (!empty($bulan)) {
    $filter_info = "Bulan: " . date('F Y', strtotime($tahun . '-' . $bulan . '-01'));
} else {
    $filter_info = "Tahun: " . $tahun;
}

if (!empty($status)) {
    $filter_info .= " | Status: " . ucfirst(str_replace('_', ' ', $status));
}

if (!empty($jenis_pengguna)) {
    $filter_info .= " | Jenis: " . ucfirst(str_replace('_', ' ', $jenis_pengguna));
} else {
    $filter_info .= " | Jenis: Semua Pengguna";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Sistem e-Parkir</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* CSS yang sama seperti sebelumnya */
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

        /* Header */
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

        /* Cards */
        .card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }

        .card h2 {
            color: #2c3e50;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        /* Summary Grid */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }

        .summary-card {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .summary-card h3 {
            font-size: 1rem;
            margin-bottom: 0.5rem;
            opacity: 0.9;
        }

        .big-number {
            font-size: 2rem;
            font-weight: bold;
            margin: 0;
        }

        /* Tables */
        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .table th,
        .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        /* Status */
        .status {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .status.sudah_bayar {
            background-color: #d4edda;
            color: #155724;
        }
        .status.belum_bayar {
            background-color: #f8d7da;
            color: #721c24;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1rem 0;
        }

        .page-title {
            color: #2c3e50;
            font-size: 1.8rem;
            font-weight: 700;
        }

        /* Buttons */
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            text-align: center;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid #3498db;
            color: #3498db;
        }

        .btn-outline:hover {
            background: #3498db;
            color: white;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #219a52;
            transform: translateY(-2px);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        /* Filter Section */
        .filter-section {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid #e9ecef;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #2c3e50;
        }

        .filter-group input,
        .filter-group select {
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 0.9rem;
        }

        .filter-info {
            background: #e3f2fd;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 1rem;
            border-left: 4px solid #2196f3;
        }

        .filter-info strong {
            color: #1976d2;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 2rem;
            gap: 0.5rem;
        }

        .pagination-info {
            margin: 0 1rem;
            color: #666;
            font-weight: 500;
        }

        .page-link {
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-decoration: none;
            color: #3498db;
            transition: all 0.3s ease;
        }

        .page-link:hover {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }

        .page-link.active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }

        .page-link.disabled {
            color: #ccc;
            cursor: not-allowed;
            border-color: #eee;
        }

        .page-link.disabled:hover {
            background: transparent;
            color: #ccc;
            border-color: #eee;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 1rem;
            flex-wrap: wrap;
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

        /* New Styles for Compact Table */
        .compact-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .info-label {
            font-size: 0.75rem;
            color: #666;
            font-weight: 500;
        }

        .info-value {
            font-size: 0.875rem;
            font-weight: 600;
        }

        .member-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .kode-kartu {
            font-size: 0.75rem;
            color: #e74c3c;
            background: #fdf2f2;
            padding: 2px 6px;
            border-radius: 3px;
            display: inline-block;
            margin-top: 2px;
        }

        .time-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .time-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.8rem;
        }

        .time-item i {
            color: #3498db;
            width: 12px;
        }

        /* Badge untuk jenis pengguna */
        .jenis-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }
        .jenis-badge.member {
            background-color: #e1f8e6;
            color: #27ae60;
        }
        .jenis-badge.non_member {
            background-color: #e3f2fd;
            color: #3498db;
        }

        /* Responsive */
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
            
            .summary-grid {
                grid-template-columns: 1fr;
            }
            
            .table {
                font-size: 0.875rem;
            }
            
            .table th,
            .table td {
                padding: 0.5rem;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .pagination {
                flex-wrap: wrap;
            }

            .action-buttons {
                flex-direction: column;
            }

            /* Responsive table adjustments */
            .compact-info,
            .member-info,
            .time-info {
                gap: 1px;
            }

            .info-label {
                font-size: 0.7rem;
            }

            .info-value {
                font-size: 0.8rem;
            }

            .kode-kartu {
                font-size: 0.7rem;
                padding: 1px 4px;
            }

            .time-item {
                font-size: 0.75rem;
            }
        }

        @media (max-width: 480px) {
            .table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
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
    
    <!-- Konten Laporan -->
    <div class="container">
        <!-- Page Header dengan Tombol Kembali -->
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-chart-bar"></i> Laporan Transaksi
            </h1>
            <div style="display: flex; gap: 10px; align-items: center;">
                <a href="<?php echo $pdf_url; ?>" target="_blank" class="btn btn-success">
                    <i class="fas fa-file-pdf"></i> Cetak Laporan
                </a>
                <a href="../index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" class="filter-form" id="filterForm">
                <input type="hidden" name="page" value="1">
                
                <div class="filter-group">
                    <label for="tahun">Tahun:</label>
                    <select id="tahun" name="tahun">
                        <?php for ($i = date('Y'); $i >= 2020; $i--): ?>
                            <option value="<?php echo $i; ?>" <?php echo $tahun == $i ? 'selected' : ''; ?>>
                                <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="bulan">Bulan:</label>
                    <select id="bulan" name="bulan">
                        <option value="">Semua Bulan</option>
                        <?php 
                        $bulan_names = [
                            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
                            '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
                            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
                        ];
                        foreach ($bulan_names as $key => $name): ?>
                            <option value="<?php echo $key; ?>" <?php echo $bulan == $key ? 'selected' : ''; ?>>
                                <?php echo $name; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="tanggal">Tanggal:</label>
                    <select id="tanggal" name="tanggal">
                        <option value="">Semua Tanggal</option>
                        <?php for ($i = 1; $i <= 31; $i++): ?>
                            <option value="<?php echo sprintf('%02d', $i); ?>" <?php echo $tanggal == sprintf('%02d', $i) ? 'selected' : ''; ?>>
                                <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="status">Status Pembayaran:</label>
                    <select id="status" name="status">
                        <option value="">Semua Status</option>
                        <option value="sudah_bayar" <?php echo $status == 'sudah_bayar' ? 'selected' : ''; ?>>Sudah Bayar</option>
                        <option value="belum_bayar" <?php echo $status == 'belum_bayar' ? 'selected' : ''; ?>>Belum Bayar</option>
                    </select>
                </div>

                <!-- TAMBAHAN: Filter Jenis Pengguna -->
                <div class="filter-group">
                    <label for="jenis_pengguna">Jenis Pengguna:</label>
                    <select id="jenis_pengguna" name="jenis_pengguna">
                        <option value="">Semua Pengguna</option>
                        <option value="member" <?php echo $jenis_pengguna == 'member' ? 'selected' : ''; ?>>
                            <i class="fas fa-id-card"></i> Member
                        </option>
                        <option value="non_member" <?php echo $jenis_pengguna == 'non_member' ? 'selected' : ''; ?>>
                            <i class="fas fa-user"></i> Non-Member
                        </option>
                    </select>
                </div>

                <div class="filter-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </div>
            </form>
        </div>
        
        <div class="card">
            <h2><i class="fas fa-chart-pie"></i> Summary Transaksi</h2>
            <div class="summary-grid">
                <div class="summary-card">
                    <h3>Total Transaksi</h3>
                    <p class="big-number"><?php echo $summary['total_transaksi']; ?></p>
                </div>
                <div class="summary-card">
                    <h3>Total Pendapatan</h3>
                    <p class="big-number"><?php echo formatRupiah($summary['total_pendapatan']); ?></p>
                </div>
                <div class="summary-card">
                    <h3>Total Petugas</h3>
                    <p class="big-number"><?php echo $summary['total_petugas']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2><i class="fas fa-list"></i> Detail Transaksi 
                <small style="font-size: 0.8rem; color: #666; font-weight: normal;">
                    (Menampilkan <?php echo count($transaksi); ?> dari <?php echo $total_records; ?> transaksi)
                </small>
            </h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Jenis</th>
                        <th>Petugas</th>
                        <th>Member</th>
                        <th>Waktu</th>
                        <th>Total Bayar</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transaksi)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: #666; padding: 2rem;">
                            <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; display: block; opacity: 0.5;"></i>
                            Tidak ada data transaksi
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($transaksi as $index => $t): ?>
                    <tr>
                        <td><?php echo $offset + $index + 1; ?></td>
                        <td>
                            <?php 
                            if ($t['jenis_pengguna'] == 'member') {
                                echo '<span class="kode-kartu">' . ($t['kode_kartu_member'] ?? '-') . '</span>';
                            } else {
                                echo $t['kode_karcis'] ?? '-';
                            }
                            ?>
                        </td>
                        <td>
                            <span class="jenis-badge <?php echo $t['jenis_pengguna']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $t['jenis_pengguna'])); ?>
                            </span>
                        </td>
                        <td>
                            <div class="compact-info">
                                <div class="info-value"><?php echo $t['nama_petugas']; ?></div>
                            </div>
                        </td>
                        <td>
                            <div class="member-info">
                                <div class="info-value"><?php echo $t['nama_member'] ?: '-'; ?></div>
                            </div>
                        </td>
                        <td>
                            <div class="time-info">
                                <div class="time-item">
                                    <i class="fas fa-sign-in-alt"></i>
                                    <span><?php echo date('d/m/Y H:i', strtotime($t['waktu_masuk'])); ?></span>
                                </div>
                                <div class="time-item">
                                    <i class="fas fa-sign-out-alt"></i>
                                    <span><?php echo $t['waktu_keluar'] ? date('d/m/Y H:i', strtotime($t['waktu_keluar'])) : '-'; ?></span>
                                </div>
                            </div>
                        </td>
                        <td><?php echo $t['total_bayar'] ? formatRupiah($t['total_bayar']) : '-'; ?></td>
                        <td>
                            <span class="status <?php echo $t['status_bayar']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $t['status_bayar'])); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <!-- Previous Button -->
                <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i> Prev
                    </a>
                <?php else: ?>
                    <span class="page-link disabled">
                        <i class="fas fa-chevron-left"></i> Prev
                    </span>
                <?php endif; ?>

                <!-- Page Numbers -->
                <?php 
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                
                for ($i = $start_page; $i <= $end_page; $i++): 
                ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                       class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <!-- Next Button -->
                <?php if ($page < $total_pages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="page-link">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php else: ?>
                    <span class="page-link disabled">
                        Next <i class="fas fa-chevron-right"></i>
                    </span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animasi untuk cards dan table
            const summaryCards = document.querySelectorAll('.summary-card');
            summaryCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 200);
            });

            const tableRows = document.querySelectorAll('.table tbody tr');
            tableRows.forEach((row, index) => {
                row.style.opacity = '0';
                row.style.transform = 'translateX(-20px)';
                
                setTimeout(() => {
                    row.style.transition = 'all 0.3s ease';
                    row.style.opacity = '1';
                    row.style.transform = 'translateX(0)';
                }, index * 100);
            });

            // Reset form ketika tombol reset diklik
            document.querySelector('a[href="laporan.php"]').addEventListener('click', function(e) {
                e.preventDefault();
                window.location.href = 'laporan.php';
            });
        });
    </script>
</body>
</html>