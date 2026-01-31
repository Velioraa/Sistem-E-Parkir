<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include '../includes/config.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$role = $_SESSION['role'];
$allowed_roles = ['super_admin', 'petugas'];

// Hanya super_admin dan petugas yang boleh akses
if (!in_array($role, $allowed_roles)) {
    // Jika user, redirect ke halaman user mereka
    if ($role == 'user') {
        header('Location: user/index.php');
        exit();
    } else {
        // Role lain redirect ke login
        header('Location: ../login.php');
        exit();
    }
}

// PERBAIKAN: Ambil data user untuk foto profil
$stmt = $pdo->prepare("SELECT foto_profil FROM users WHERE id_user = ?");
$stmt->execute([$_SESSION['user_id']]);
$user_data = $stmt->fetch();

// PERBAIKAN: Pastikan foto profil ada di session
if (!isset($_SESSION['foto_profil'])) {
    $_SESSION['foto_profil'] = $user_data['foto_profil'] ?? null;
}

// Tampilkan pesan sukses login jika ada
if (isset($_SESSION['success_login'])) {
    echo "<script>alert('" . $_SESSION['success_login'] . "');</script>";
    unset($_SESSION['success_login']);
}
?>  
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem e-Parkir</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* CSS dari file yang diberikan */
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

        /* Dashboard Welcome */
        .dashboard-welcome {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            text-align: center;
        }

        /* Menu Grid */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .menu-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            text-decoration: none;
            color: inherit;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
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
            transition: background-color 0.3s ease;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .menu-grid {
                grid-template-columns: 1fr;
            }
            
            .header-content {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .user-info {
                flex-direction: column;
                gap: 0.5rem;
            }
        }

        /* Additional CSS untuk profile dropdown */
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

        /* PERBAIKAN: Styling untuk menu cards yang lebih menarik */
        .menu-card h3 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
            font-size: 1.3rem;
        }

        .menu-card p {
            color: #666;
            font-size: 0.9rem;
        }

        .menu-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #3498db;
        }

        /* PERBAIKAN: Warna khusus untuk menu petugas */
        .petugas-special i {
            color: #e74c3c;
        }

        .menu-card:hover h3 {
            color: #3498db;
        }

        .menu-card:hover i {
            transform: scale(1.1);
            transition: transform 0.3s ease;
        }
    </style>
</head>
<body>
    <!-- Header dengan Profile di Navbar -->
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-parking"></i> Sistem e-Parkir</h1>
            <div class="user-info">
                <div class="user-profile">
                    <!-- PERBAIKAN: Tampilkan foto profil di navbar -->
                    <div class="profile-img">
                        <?php if (!empty($_SESSION['foto_profil'])): ?>
                            <img src="../assets/profiles/<?php echo $_SESSION['foto_profil']; ?>" 
                                 alt="Profile" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="profile-img" style="display: none;">
                                <?php echo strtoupper(substr($_SESSION['nama'], 0, 1)); ?>
                            </div>
                        <?php else: ?>
                            <?php echo strtoupper(substr($_SESSION['nama'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <span class="role-badge"><?php echo ucfirst(str_replace('_', ' ', $role)); ?></span>

                    <!-- Dropdown Menu untuk Profile -->
                    <div class="profile-dropdown">
                        <a href="<?php echo $role == 'super_admin' ? 'super_admin/profile.php' : 'petugas/profile.php'; ?>" class="dropdown-item">
                            <i class="fas fa-user-edit"></i> Profile
                        </a>
                        <a href="../logout.php" class="dropdown-item">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Konten Dashboard -->
    <div class="container">
        <div class="dashboard-welcome">
            <h1>Selamat Datang, <?php echo $_SESSION['nama']; ?></h1>
            <p>Role: <?php echo ucfirst(str_replace('_', ' ', $role)); ?></p>
            <p style="margin-top: 10px; color: #666; font-size: 0.9rem;">
                <i class="fas fa-calendar-alt"></i> 
                <?php 
                    date_default_timezone_set('Asia/Jakarta');
                    echo date('l, d F Y | H:i:s'); 
                ?>
            </p>
        </div>
        
        <div class="dashboard-menu">
            <?php if ($role == 'super_admin'): ?>
                <div class="menu-grid">
                    <a href="super_admin/petugas.php" class="menu-card">
                        <i class="fas fa-users-cog"></i>
                        <h3>Kelola Petugas</h3>
                        <p>Manage data petugas dan staff</p>
                    </a>
                    <a href="super_admin/laporan.php" class="menu-card">
                        <i class="fas fa-chart-bar"></i>
                        <h3>Laporan</h3>
                        <p>Laporan semua transaksi parkir</p>
                    </a>
                </div>
            <?php elseif ($role == 'petugas'): ?>
                <div class="menu-grid">
                    <a href="petugas/transaksi.php" class="menu-card">
                        <i class="fas fa-car"></i>
                        <h3>Transaksi Parkir</h3>
                        <p>Kelola masuk/keluar kendaraan</p>
                    </a>
                    <a href="petugas/member.php" class="menu-card">
                        <i class="fas fa-id-card"></i>
                        <h3>Kelola Member</h3>
                        <p>Manage member parkir</p>
                    </a>
                    <a href="petugas/laporan.php" class="menu-card petugas-special">
                        <i class="fas fa-file-alt"></i>
                        <h3>Laporan</h3>
                        <p>Lihat laporan transaksi</p>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const menuCards = document.querySelectorAll('.menu-card');
            menuCards.forEach(card => {
                card.addEventListener('click', function(e) {
                    this.style.transform = 'scale(0.98)';
                    setTimeout(() => {
                        this.style.transform = '';
                    }, 150);
                });
            });

            // PERBAIKAN: Update waktu real-time
            function updateTime() {
                const now = new Date();
                const options = { 
                    weekday: 'long', 
                    year: 'numeric', 
                    month: 'long', 
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    timeZone: 'Asia/Jakarta'
                };
                
                // Format manual untuk kontrol lebih baik
                const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                
                const day = days[now.getDay()];
                const date = now.getDate();
                const month = months[now.getMonth()];
                const year = now.getFullYear();
                const time = now.toLocaleTimeString('id-ID');
                
                const timeElement = document.querySelector('.dashboard-welcome p:last-child');
                if (timeElement) {
                    timeElement.innerHTML = `<i class="fas fa-calendar-alt"></i> ${day}, ${date} ${month} ${year} | ${time}`;
                }
            }

            // Update waktu setiap detik
            setInterval(updateTime, 1000);
            updateTime(); // Panggil sekali saat load

            // PERBAIKAN: Animasi hover yang lebih smooth untuk menu cards
            menuCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transition = 'all 0.3s ease';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transition = 'all 0.3s ease';
                });
            });
        });
    </script>
</body>
</html>