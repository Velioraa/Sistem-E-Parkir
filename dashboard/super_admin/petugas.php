<?php
include '../../includes/config.php';
include '../../includes/functions.php';

// Check authentication & authorization
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'super_admin') {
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

$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';

// Clear session messages
unset($_SESSION['success']);
unset($_SESSION['error']);

// Handle tambah petugas
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_petugas'])) {
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $konfirmasi_password = $_POST['konfirmasi_password'];
    $role = 'petugas';
    
    // Validasi konfirmasi password
    if ($password !== $konfirmasi_password) {
        $error = "Konfirmasi password tidak cocok!";
    } else {
        try {
            // Cek apakah email sudah digunakan
            $stmt = $pdo->prepare("SELECT id_user FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Email sudah digunakan!";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nama, $email, $hashed_password, $role]);
                $_SESSION['success'] = "Petugas berhasil ditambahkan!";
                header('Location: petugas.php');
                exit();
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Handle update petugas (data dan password)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_petugas'])) {
    $id = $_POST['id'];
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $new_password = $_POST['new_password'];
    $konfirmasi_password = $_POST['konfirmasi_password'];
    
    try {
        // Cek apakah email sudah digunakan oleh user lain
        $stmt = $pdo->prepare("SELECT id_user FROM users WHERE email = ? AND id_user != ?");
        $stmt->execute([$email, $id]);
        if ($stmt->fetch()) {
            $error = "Email sudah digunakan!";
        } else {
            // Validasi password jika diisi
            if (!empty($new_password)) {
                if ($new_password !== $konfirmasi_password) {
                    $error = "Konfirmasi password tidak cocok!";
                } else {
                    // Update data dan password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ?, password = ? WHERE id_user = ? AND role = 'petugas'");
                    $stmt->execute([$nama, $email, $hashed_password, $id]);
                    $_SESSION['success'] = "Data petugas dan password berhasil diupdate!";
                    header('Location: petugas.php');
                    exit();
                }
            } else {
                // Update data saja (tanpa ubah password)
                $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ? WHERE id_user = ? AND role = 'petugas'");
                $stmt->execute([$nama, $email, $id]);
                $_SESSION['success'] = "Data petugas berhasil diupdate!";
                header('Location: petugas.php');
                exit();
            }
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle hapus petugas
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id_user = ? AND role = 'petugas'");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Petugas berhasil dihapus!";
        header('Location: petugas.php');
        exit();
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// SEARCH FUNCTIONALITY
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// PAGINATION - Ambil data petugas dengan pagination
$limit = 5; // Jumlah data per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Build query dengan search
$where_conditions = ["role = 'petugas'"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "email LIKE ?";
    $params[] = "%$search%";
}

$where_sql = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Hitung total data dengan search
$count_sql = "SELECT COUNT(*) as total FROM users $where_sql";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_data = $stmt->fetch()['total'];
$total_pages = ceil($total_data / $limit);

// PERBAIKAN: Query untuk ambil data petugas - gunakan string concatenation untuk LIMIT
$sql = "SELECT * FROM users $where_sql ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);

// PERBAIKAN: Execute hanya dengan search parameters
$stmt->execute($params);
$petugas = $stmt->fetchAll();

// Ambil data petugas untuk edit
$petugas_edit = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id_user = ? AND role = 'petugas'");
    $stmt->execute([$id]);
    $petugas_edit = $stmt->fetch();
}

// Ambil data petugas untuk view (modal)
$petugas_view = null;
if (isset($_GET['view'])) {
    $id = $_GET['view'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id_user = ? AND role = 'petugas'");
    $stmt->execute([$id]);
    $petugas_view = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Petugas - Sistem e-Parkir</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* CSS Konsisten dengan Member */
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

        /* Forms */
        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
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

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .btn-warning {
            background: #f39c12;
            color: white;
        }

        .btn-warning:hover {
            background: #e67e22;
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

        .btn-info {
            background: #17a2b8;
            color: white;
        }

        .btn-info:hover {
            background: #138496;
            transform: translateY(-2px);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        /* Alerts */
        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            font-weight: 500;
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

        /* PERBAIKAN: Password Display - Tampilkan bintang saja */
        .password-display {
            font-family: 'Courier New', monospace;
            letter-spacing: 3px;
            color: #666;
            font-size: 14px;
            font-weight: 600;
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

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 1rem;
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

        /* Tabs */
        .tabs {
            display: flex;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #e9ecef;
        }

        .tab {
            padding: 0.75rem 1.5rem;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            color: #6c757d;
            border-bottom: 2px solid transparent;
            transition: all 0.3s ease;
        }

        .tab.active {
            color: #3498db;
            border-bottom-color: #3498db;
        }

        .tab:hover {
            color: #3498db;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Password Section */
        .password-section {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 5px;
            padding: 1rem;
            margin: 1rem 0;
        }

        .password-section h3 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .password-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 10px;
            margin: 10px 0;
            font-size: 14px;
            color: #856404;
        }

        /* PERBAIKAN: MODAL STYLES - Lebih Kecil */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: none; 
            justify-content: center; /* Horizontal center */
            align-items: center;     /* Vertical center */
            z-index: 9999;
        }

        .modal-content {
            background-color: white;
            margin: 0 auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 400px; /* PERBAIKAN: Lebih kecil */
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            animation: slideIn 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .modal-header {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 1.2rem; /* PERBAIKAN: Padding lebih kecil */
            text-align: center;
            position: relative;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.3rem; /* PERBAIKAN: Font lebih kecil */
            font-weight: 700;
        }

        .close {
            position: absolute;
            right: 1rem;
            top: 1rem;
            color: white;
            font-size: 1.3rem; /* PERBAIKAN: Font lebih kecil */
            font-weight: bold;
            cursor: pointer;
            background: rgba(255,255,255,0.2);
            width: 28px; /* PERBAIKAN: Lebih kecil */
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .close:hover {
            background: rgba(255,255,255,0.3);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 1.5rem; /* PERBAIKAN: Padding lebih kecil */
        }

        /* PERBAIKAN: Petugas Card dalam Modal - Lebih Kecil */
        .petugas-card {
            text-align: center;
        }

        .petugas-avatar {
            width: 80px; /* PERBAIKAN: Lebih kecil */
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3498db, #2980b9);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem; /* PERBAIKAN: Font lebih kecil */
            font-weight: bold;
            margin: 0 auto 1rem; /* PERBAIKAN: Margin lebih kecil */
            border: 4px solid #f8f9fa; /* PERBAIKAN: Border lebih kecil */
            box-shadow: 0 3px 10px rgba(0,0,0,0.1); /* PERBAIKAN: Shadow lebih kecil */
        }

        .petugas-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .petugas-name {
            font-size: 1.3rem; /* PERBAIKAN: Font lebih kecil */
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 0.3rem; /* PERBAIKAN: Margin lebih kecil */
        }

        .petugas-email {
            color: #6c757d;
            font-size: 0.9rem; /* PERBAIKAN: Font lebih kecil */
            margin-bottom: 0.8rem; /* PERBAIKAN: Margin lebih kecil */
        }

        .petugas-role {
            background: #e3f2fd;
            color: #1976d2;
            padding: 6px 16px; /* PERBAIKAN: Padding lebih kecil */
            border-radius: 20px;
            font-size: 0.8rem; /* PERBAIKAN: Font lebih kecil */
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
            margin-bottom: 1.5rem; /* PERBAIKAN: Margin lebih kecil */
        }

        .petugas-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem; /* PERBAIKAN: Padding lebih kecil */
            margin: 1rem 0; /* PERBAIKAN: Margin lebih kecil */
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.8rem; /* PERBAIKAN: Margin lebih kecil */
            padding-bottom: 0.8rem; /* PERBAIKAN: Padding lebih kecil */
            border-bottom: 1px solid #e9ecef;
        }

        .detail-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .detail-label {
            font-weight: 600;
            color: #6c757d;
            font-size: 0.85rem; /* PERBAIKAN: Font lebih kecil */
        }

        .detail-value {
            color: #2c3e50;
            font-weight: 500;
            text-align: right;
            font-size: 0.85rem; /* PERBAIKAN: Font lebih kecil */
        }

        .password-stars {
            font-family: 'Courier New', monospace;
            letter-spacing: 2px; /* PERBAIKAN: Letter spacing lebih kecil */
            color: #666;
            font-size: 0.9rem; /* PERBAIKAN: Font lebih kecil */
        }

        /* PERBAIKAN: Hapus tombol Edit dari modal */
        .modal-actions {
            display: flex;
            gap: 10px;
            margin-top: 1.5rem; /* PERBAIKAN: Margin lebih kecil */
        }

        .modal-actions .btn {
            flex: 1;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideIn {
            from { 
                opacity: 0;
                transform: translateY(-30px); /* PERBAIKAN: Animasi lebih kecil */
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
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

        /* NEW: Search Box Styles */
        .search-section {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid #e9ecef;
        }

        .search-form {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-group {
            flex: 1;
            min-width: 300px;
        }

        .search-group input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .search-group input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        }

        .search-info {
            background: #e3f2fd;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 1rem;
            border-left: 4px solid #2196f3;
            font-size: 14px;
        }

        .search-info strong {
            color: #1976d2;
        }

        .no-results {
            text-align: center;
            padding: 2rem;
            color: #666;
        }

        .no-results i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
            display: block;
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
            
            .action-buttons {
                flex-direction: column;
            }
            
            .table {
                font-size: 0.875rem;
            }
            
            .table th,
            .table td {
                padding: 0.5rem;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                text-align: center;
                border-bottom: none;
                border-left: 2px solid transparent;
            }
            
            .tab.active {
                border-left-color: #3498db;
                border-bottom-color: transparent;
            }
            
            .modal-content {
                width: 95%;
                margin: 15% auto; /* PERBAIKAN: Margin lebih kecil di mobile */
            }
            
            .modal-actions {
                flex-direction: column;
            }
            
            .pagination { 
                flex-direction: column; 
            }
            
            .pagination-numbers { 
                margin: 10px 0; 
            }

            .search-group {
                min-width: 100%;
            }

            .search-form {
                flex-direction: column;
                align-items: stretch;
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
    
    <!-- Konten Petugas -->
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-users-cog"></i> Kelola Petugas
            </h1>
            <a href="../index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        
        <?php if ($success): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab <?php echo !isset($_GET['edit']) ? 'active' : ''; ?>" onclick="showTab('tambah')">
                <i class="fas fa-plus"></i> Tambah Petugas
            </button>
        </div>

        <!-- Tab Content - Tambah Petugas -->
        <div id="tambah" class="tab-content <?php echo !isset($_GET['edit']) ? 'active' : ''; ?>">
            <div class="card">
                <h2><i class="fas fa-user-plus"></i> Tambah Petugas Baru</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Nama Petugas:</label>
                        <input type="text" name="nama" required placeholder="Masukkan nama petugas">
                    </div>
                    
                    <div class="form-group">
                        <label>Email:</label>
                        <input type="email" name="email" required placeholder="Masukkan email petugas">
                    </div>
                    
                    <div class="form-group">
                        <label>Password:</label>
                        <input type="password" name="password" id="password" required placeholder="Masukkan password">
                    </div>
                    
                    <div class="form-group">
                        <label>Konfirmasi Password:</label>
                        <input type="password" name="konfirmasi_password" id="konfirmasi_password" required placeholder="Konfirmasi password">
                        <small style="color: #666; font-size: 12px;">Pastikan password dan konfirmasi password sama</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="tambah_petugas" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Tambah Petugas
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tab Content - Edit Petugas -->
        <?php if ($petugas_edit): ?>
        <div id="edit" class="tab-content active">
            <div class="card">
                <h2><i class="fas fa-edit"></i> Edit Petugas - <?php echo htmlspecialchars($petugas_edit['nama']); ?></h2>
                
                <!-- Form Edit Data Petugas -->
                <form method="POST">
                    <input type="hidden" name="id" value="<?php echo $petugas_edit['id_user']; ?>">
                    
                    <div class="form-group">
                        <label>Nama Petugas:</label>
                        <input type="text" name="nama" value="<?php echo htmlspecialchars($petugas_edit['nama']); ?>" required placeholder="Masukkan nama petugas">
                    </div>
                    
                    <div class="form-group">
                        <label>Email:</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($petugas_edit['email']); ?>" required placeholder="Masukkan email petugas">
                    </div>

                    <!-- Section Ubah Password -->
                    <div class="password-section">
                        <h3><i class="fas fa-key"></i> Ubah Password</h3>
                        <div class="password-info">
                            <i class="fas fa-info-circle"></i> 
                            <strong>Ubah Password:</strong> Isi field di bawah hanya jika ingin mengubah password. Kosongkan jika tidak ingin mengubah password.
                        </div>
                        
                        <div class="form-group">
                            <label>Password Baru:</label>
                            <input type="password" name="new_password" id="new_password" placeholder="Masukkan password baru (jika ingin mengubah)">
                        </div>
                        
                        <div class="form-group">
                            <label>Konfirmasi Password Baru:</label>
                            <input type="password" name="konfirmasi_password" id="konfirmasi_new_password" placeholder="Konfirmasi password baru">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_petugas" class="btn btn-primary" onclick="return validateForm()">
                            <i class="fas fa-save"></i> Update Data Petugas
                        </button>
                        
                        <a href="petugas.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Search Section -->
        <div class="search-section">
            <form method="GET" class="search-form">
                <input type="hidden" name="page" value="1">
                
                <div class="search-group">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Cari berdasarkan email petugas...">
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Cari
                </button>
                
                <?php if (!empty($search)): ?>
                    <a href="petugas.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (!empty($search)): ?>
        <div class="search-info">
            <strong><i class="fas fa-info-circle"></i> Hasil Pencarian:</strong> 
            Menampilkan <?php echo count($petugas); ?> dari <?php echo $total_data; ?> petugas 
            dengan email mengandung "<strong><?php echo htmlspecialchars($search); ?></strong>"
        </div>
        <?php endif; ?>
        
        <div class="card">
            <h2><i class="fas fa-list"></i> Daftar Petugas</h2>
            
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Password</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($petugas)): ?>
                    <tr>
                        <td colspan="6" class="no-results">
                            <i class="fas fa-search"></i>
                            <?php if (!empty($search)): ?>
                                Tidak ditemukan petugas dengan email mengandung "<?php echo htmlspecialchars($search); ?>"
                            <?php else: ?>
                                Tidak ada data petugas
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php 
                    $start_number = ($page - 1) * $limit + 1;
                    foreach ($petugas as $index => $p): 
                    ?>
                    <tr>
                        <td><?php echo $start_number + $index; ?></td>
                        <td><?php echo htmlspecialchars($p['nama']); ?></td>
                        <td><?php echo htmlspecialchars($p['email']); ?></td>
                        <td>
                            <!-- PERBAIKAN: Tampilkan bintang saja untuk password -->
                            <span class="password-display">••••••••••</span>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($p['created_at'])); ?></td>
                        <td class="action-buttons">
                            <!-- Tombol View (Mata) -->
                            <a href="?view=<?php echo $p['id_user']; ?>" 
                               class="btn btn-info btn-sm"
                               onclick="event.preventDefault(); showPetugasModal(<?php echo $p['id_user']; ?>)">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <a href="?hapus=<?php echo $p['id_user']; ?>" 
                               class="btn btn-danger btn-sm" 
                               onclick="return confirm('Yakin hapus petugas <?php echo htmlspecialchars($p['nama']); ?>?')">
                                <i class="fas fa-trash"></i> Hapus
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- PAGINATION -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <!-- Previous Button -->
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i> Sebelumnya
                    </a>
                <?php else: ?>
                    <span class="page-link disabled">
                        <i class="fas fa-chevron-left"></i> Sebelumnya
                    </span>
                <?php endif; ?>

                <!-- Page Numbers -->
                <div class="pagination-numbers">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="page-link active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="page-link"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>

                <!-- Next Button -->
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="page-link">
                        Selanjutnya <i class="fas fa-chevron-right"></i>
                    </a>
                <?php else: ?>
                    <span class="page-link disabled">
                        Selanjutnya <i class="fas fa-chevron-right"></i>
                    </span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- PERBAIKAN: Modal untuk View Petugas - Lebih Kecil dan tanpa tombol Edit -->
    <div id="petugasModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <span class="close" onclick="closeModal()">&times;</span>
                <h2><i class="fas fa-user"></i> Detail Petugas</h2>
            </div>
            <div class="modal-body">
                <div class="petugas-card">
                    <div class="petugas-avatar" id="modalAvatar">
                        <!-- Avatar akan diisi oleh JavaScript -->
                    </div>
                    
                    <div class="petugas-name" id="modalName"></div>
                    <div class="petugas-email" id="modalEmail"></div>
                    <div class="petugas-role" id="modalRole">Petugas</div>
                    
                    <div class="petugas-details">
                        <div class="detail-item">
                            <span class="detail-label">ID Petugas:</span>
                            <span class="detail-value" id="modalId"></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Password:</span>
                            <span class="detail-value password-stars">••••••••••</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Bergabung:</span>
                            <span class="detail-value" id="modalCreated"></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Terakhir Update:</span>
                            <span class="detail-value" id="modalUpdated"></span>
                        </div>
                    </div>                    
                </div>
            </div>
        </div>
    </div>

    <script>
        // Data petugas untuk modal
        const petugasData = {
            <?php foreach ($petugas as $p): ?>
            <?php echo $p['id_user']; ?>: {
                id: <?php echo $p['id_user']; ?>,
                nama: "<?php echo htmlspecialchars($p['nama']); ?>",
                email: "<?php echo htmlspecialchars($p['email']); ?>",
                foto_profil: "<?php echo $p['foto_profil']; ?>",
                created_at: "<?php echo date('d/m/Y H:i', strtotime($p['created_at'])); ?>",
                updated_at: "<?php echo date('d/m/Y H:i', strtotime($p['updated_at'])); ?>"
            },
            <?php endforeach; ?>
        };

        // Fungsi untuk menampilkan modal
        function showPetugasModal(id) {
            const petugas = petugasData[id];
            if (!petugas) return;

            // Isi data ke modal
            document.getElementById('modalName').textContent = petugas.nama;
            document.getElementById('modalEmail').textContent = petugas.email;
            document.getElementById('modalId').textContent = petugas.id;
            document.getElementById('modalCreated').textContent = petugas.created_at;
            document.getElementById('modalUpdated').textContent = petugas.updated_at;

            // Set avatar
            const avatar = document.getElementById('modalAvatar');
            if (petugas.foto_profil) {
                avatar.innerHTML = `<img src="../../assets/profiles/${petugas.foto_profil}" alt="${petugas.nama}">`;
            } else {
                avatar.textContent = petugas.nama.charAt(0).toUpperCase();
            }

            // Tampilkan modal
            document.getElementById('petugasModal').style.display = 'block';
        }

        // Fungsi untuk menutup modal
        function closeModal() {
            document.getElementById('petugasModal').style.display = 'none';
        }

        // Tutup modal ketika klik di luar konten
        window.onclick = function(event) {
            const modal = document.getElementById('petugasModal');
            if (event.target == modal) {
                closeModal();
            }
        }

        // Fungsi untuk menampilkan tab
        function showTab(tabName) {
            // Sembunyikan semua tab content
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Tampilkan tab yang dipilih
            document.getElementById(tabName).classList.add('active');
            
            // Update tab aktif
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.currentTarget.classList.add('active');
        }

        // Validasi untuk form update
        function validateForm() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('konfirmasi_new_password').value;
            
            // Jika password diisi, pastikan konfirmasi juga diisi dan cocok
            if (newPassword) {
                if (!confirmPassword) {
                    alert('Silakan konfirmasi password baru!');
                    return false;
                }
                
                if (newPassword !== confirmPassword) {
                    alert('Konfirmasi password tidak cocok!');
                    return false;
                }
            }
            
            // Jika konfirmasi password diisi tapi password baru tidak
            if (confirmPassword && !newPassword) {
                alert('Silakan masukkan password baru!');
                return false;
            }
            
            return confirm('Yakin ingin mengupdate data petugas?');
        }

        // Auto focus pada search input
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) {
                searchInput.focus();
            }

            // Animasi sederhana untuk form
            const formInputs = document.querySelectorAll('input, select, textarea');
            formInputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.style.transform = 'scale(1.02)';
                    this.style.boxShadow = '0 0 0 3px rgba(52, 152, 219, 0.1)';
                });
                
                input.addEventListener('blur', function() {
                    this.style.transform = 'scale(1)';
                    this.style.boxShadow = '';
                });
            });

            // Validasi konfirmasi password untuk form tambah
            const password = document.getElementById('password');
            const konfirmasiPassword = document.getElementById('konfirmasi_password');
            
            function validatePassword() {
                if (password && konfirmasiPassword && password.value && konfirmasiPassword.value) {
                    if (password.value !== konfirmasiPassword.value) {
                        konfirmasiPassword.style.borderColor = '#e74c3c';
                        konfirmasiPassword.style.boxShadow = '0 0 0 2px rgba(231, 76, 60, 0.2)';
                    } else {
                        konfirmasiPassword.style.borderColor = '#2ecc71';
                        konfirmasiPassword.style.boxShadow = '0 0 0 2px rgba(46, 204, 113, 0.2)';
                    }
                }
            }
            
            if (password && konfirmasiPassword) {
                password.addEventListener('input', validatePassword);
                konfirmasiPassword.addEventListener('input', validatePassword);
            }

            // Validasi konfirmasi password untuk form edit
            const newPassword = document.getElementById('new_password');
            const konfirmasiNewPassword = document.getElementById('konfirmasi_new_password');
            
            function validateNewPassword() {
                if (newPassword && konfirmasiNewPassword) {
                    if (newPassword.value && konfirmasiNewPassword.value) {
                        if (newPassword.value !== konfirmasiNewPassword.value) {
                            konfirmasiNewPassword.style.borderColor = '#e74c3c';
                            konfirmasiNewPassword.style.boxShadow = '0 0 0 2px rgba(231, 76, 60, 0.2)';
                        } else {
                            konfirmasiNewPassword.style.borderColor = '#2ecc71';
                            konfirmasiNewPassword.style.boxShadow = '0 0 0 2px rgba(46, 204, 113, 0.2)';
                        }
                    } else {
                        konfirmasiNewPassword.style.borderColor = '';
                        konfirmasiNewPassword.style.boxShadow = '';
                    }
                }
            }
            
            if (newPassword && konfirmasiNewPassword) {
                newPassword.addEventListener('input', validateNewPassword);
                konfirmasiNewPassword.addEventListener('input', validateNewPassword);
            }

            // Animasi untuk tombol
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                });
                
                button.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>