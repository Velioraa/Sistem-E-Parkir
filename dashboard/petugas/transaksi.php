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

$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';

// Clear session messages
unset($_SESSION['success']);
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Parkir - Sistem e-Parkir</title>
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
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .card-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-top: 2rem;
        }

        .card-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            text-align: center;
        }

        .card-title {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            text-align: center;
            color: #2c3e50;
        }

        .card-description {
            text-align: center;
            color: #666;
            margin-bottom: 1.5rem;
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

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #219a52;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        /* Alerts */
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

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-title {
            color: #2c3e50;
            font-size: 1.8rem;
        }

        /* PERBAIKAN: Profile Dropdown yang konsisten */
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
            
            .card-grid {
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
            <h1 class="page-title">
                <i class="fas fa-cash-register"></i> Transaksi Parkir
            </h1>
            <div>
                <a href="../index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
        
        <?php if ($success): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="card-grid">
            <!-- Card untuk Non-Member -->
            <div class="card" onclick="window.location.href='transaksi_nonmember.php'">
                <div class="card-icon">
                    <i class="fas fa-user" style="color: #e74c3c;"></i>
                </div>
                <h2 class="card-title">Transaksi Non-Member</h2>
                <p class="card-description">
                    Untuk pengunjung biasa tanpa keanggotaan. Proses dengan kode karcis dan pembayaran tunai.
                </p>
                <a href="transaksi_nonmember.php" class="btn btn-primary">
                    <i class="fas fa-play-circle"></i> Mulai Transaksi
                </a>
            </div>
            
            <!-- Card untuk Member -->
            <div class="card" onclick="window.location.href='transaksi_member.php'">
                <div class="card-icon">
                    <i class="fas fa-id-card" style="color: #27ae60;"></i>
                </div>
                <h2 class="card-title">Transaksi Member</h2>
                <p class="card-description">
                    Untuk member terdaftar. Proses dengan nomor kartu member dan gratis biaya parkir.
                </p>
                <a href="transaksi_member.php" class="btn btn-success">
                    <i class="fas fa-play-circle"></i> Mulai Transaksi
                </a>
            </div>
        </div>
    </div>
</body>
</html>