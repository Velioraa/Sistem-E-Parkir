<?php
include '../../includes/config.php';
include '../../includes/functions.php';

// Cek jika session belum dimulai
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$error = '';

// Handle cetak struk non-member
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cetak_struk'])) {
    $kode_karcis = generateKodeKarcis();
    $waktu_masuk = date('Y-m-d H:i:s');
    
    // Simpan ke database untuk non-member
    try {
        $stmt = $pdo->prepare("INSERT INTO transaksi_parkir 
                              (kode_karcis, waktu_masuk, jenis_pengguna, status_bayar) 
                              VALUES (?, ?, 'non_member', 'belum_bayar')");
        $result = $stmt->execute([$kode_karcis, $waktu_masuk]);
        
        if ($result) {
            // Simpan ke session untuk cetak struk
            $_SESSION['struk'] = [
                'kode_karcis' => $kode_karcis,
                'waktu_masuk' => $waktu_masuk,
                'jenis' => 'non_member'
            ];

            header('Location: cetak_struk.php');
            exit();
        } else {
            $error = "❌ Error: Gagal menyimpan data transaksi non-member";
        }
    } catch (PDOException $e) {
        $error = "❌ Error Database: " . $e->getMessage();
    }
}

// Handle scan member
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['scan_member'])) {
    $nomor_kartu = $_POST['nomor_kartu'];

    // Cek member aktif & sudah bayar
    try {
        $stmt = $pdo->prepare("SELECT * FROM members WHERE nomor_kartu = ?");
        $stmt->execute([$nomor_kartu]);
        $member = $stmt->fetch();

        if ($member) {
            // Cek status pembayaran member
            if ($member['status_pembayaran'] == 'lunas') {
                
                // VALIDASI 1: Cek apakah member masih dalam status parkir (belum tap out)
                $stmt_check_parking = $pdo->prepare("
                    SELECT * FROM transaksi_parkir 
                    WHERE id_member = ? AND waktu_keluar IS NULL
                ");
                $stmt_check_parking->execute([$member['id_member']]);
                $active_parking = $stmt_check_parking->fetch();
                
                if ($active_parking) {
                    $error = "❌ Anda masih dalam status parkir! Silakan tap out terlebih dahulu.";
                } else {
                    // VALIDASI 2: Cek jumlah tap in hari ini (maksimal 3 kali)
                    $today_start = date('Y-m-d 00:00:00');
                    $today_end = date('Y-m-d 23:59:59');
                    
                    $stmt_check_daily = $pdo->prepare("
                        SELECT COUNT(*) as total_tap_in 
                        FROM transaksi_parkir 
                        WHERE id_member = ? 
                        AND waktu_masuk BETWEEN ? AND ?
                    ");
                    $stmt_check_daily->execute([$member['id_member'], $today_start, $today_end]);
                    $daily_usage = $stmt_check_daily->fetch();
                    
                    if ($daily_usage['total_tap_in'] >= 3) {
                        $error = "❌ Anda sudah mencapai batas maksimal parkir 3 kali sehari.";
                    } else {
                        $waktu_masuk = date('Y-m-d H:i:s');
                        
                        // Simpan ke database untuk member - kode_karcis NULL, nomor_kartu_member diisi
                        $stmt = $pdo->prepare("INSERT INTO transaksi_parkir 
                                              (kode_karcis, id_member, nomor_kartu_member, waktu_masuk, jenis_pengguna, status_bayar) 
                                              VALUES (NULL, ?, ?, ?, 'member', 'lunas')");
                        $result = $stmt->execute([$member['id_member'], $member['nomor_kartu'], $waktu_masuk]);
                        
                        if ($result) {
                            $error = "✅ Member berhasil masuk parkir (Nomor kartu: {$nomor_kartu}) — Status: LUNAS";
                        } else {
                            $error = "❌ Error: Gagal menyimpan data transaksi member";
                        }
                    }
                }
            } else {
                $error = "❌ Anda belum memperpanjang atau belum melakukan pembayaran untuk member!";
            }
        } else {
            $error = "❌ Member tidak ditemukan!";
        }
    } catch (PDOException $e) {
        $error = "❌ Error Database: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User - Sistem e-Parkir</title>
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
            background: #2c3e50;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .user-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
            width: 90%;
            max-width: 900px;
            padding: 40px 30px;
            position: relative;
            overflow: hidden;
        }

        .user-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #3498db, #2980b9);
        }

        .user-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .user-header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: #2c3e50;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
        }

        .user-header h1 i {
            color: #3498db;
            margin-right: 15px;
        }

        .user-header p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 600;
            border: 1px solid;
        }

        .alert.success {
            background: #e1f8e6;
            color: #27ae60;
            border-color: #27ae60;
        }

        .alert.warning {
            background: #fff3cd;
            color: #856404;
            border-color: #ffeaa7;
        }

        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }

        .user-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
        }

        .option-card {
            background: white;
            padding: 30px 25px;
            border-radius: 15px;
            text-align: center;
            border: 2px solid #ecf0f1;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }

        .option-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #3498db, #2980b9);
        }

        .option-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.15);
            border-color: #3498db;
        }

        .option-card h2 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 1.5rem;
        }

        .option-card h2 i {
            margin-right: 12px;
            color: #3498db;
        }

        .option-card p {
            color: #7f8c8d;
            margin-bottom: 25px;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .btn {
            padding: 14px 28px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 15px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            min-width: 160px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2980b9, #1f618d);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.3);
        }

        .btn-success:hover {
            background: linear-gradient(135deg, #27ae60, #219a52);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 204, 113, 0.4);
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 14px;
        }

        input[type="text"] {
            width: 100%;
            padding: 14px;
            border-radius: 8px;
            border: 2px solid #ecf0f1;
            font-size: 15px;
            transition: all 0.3s ease;
            background: white;
            color: #2c3e50;
        }

        input[type="text"]::placeholder {
            color: #bdc3c7;
        }

        input[type="text"]:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
            transform: scale(1.02);
        }

        .info-box {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
            text-align: left;
        }

        .info-box h4 {
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .info-box ul {
            list-style: none;
            padding-left: 0;
        }

        .info-box li {
            padding: 5px 0;
            font-size: 13px;
            color: #6c757d;
            display: flex;
            align-items: center;
        }

        .info-box li i {
            margin-right: 8px;
            color: #3498db;
            font-size: 12px;
        }
        /* Responsive */
        @media (max-width: 768px) {
            body {
                padding: 15px;
                display: block;
            }
            
            .user-options {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .user-container {
                padding: 30px 20px;
                margin: 0;
            }
            
            .user-header h1 {
                font-size: 2rem;
            }
            
            .option-card {
                padding: 25px 20px;
            }
        }

        @media (max-width: 480px) {
            .user-container {
                padding: 25px 15px;
            }
            
            .user-header h1 {
                font-size: 1.8rem;
            }
            
            .btn {
                padding: 12px 20px;
                font-size: 14px;
                min-width: 140px;
            }
            
            .option-card {
                padding: 20px 15px;
            }
        }
    </style>
</head>
<body>
    <div class="user-container">
        <div class="user-header">
            <h1><i class="fas fa-parking"></i> Sistem e-Parkir</h1>
            <p>Selamat datang di sistem parkir digital</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert <?php 
                echo strpos($error, '✅') !== false ? 'success' : 
                    (strpos($error, '⚠️') !== false ? 'warning' : 'error'); 
            ?>">
                <?= $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="user-options">
            <div class="option-card">
                <h2><i class="fas fa-user"></i> Non-Member</h2>
                <p>Cetak struk parkir untuk pengguna non-member. Data akan tersimpan di sistem.</p>
                <form method="POST">
                    <button type="submit" name="cetak_struk" class="btn btn-primary">
                        <i class="fas fa-print"></i> Cetak Struk
                    </button>
                </form>
            </div>
            
            <div class="option-card">
                <h2><i class="fas fa-id-card"></i> Member</h2>
                <p>Scan kartu member untuk parkir. Hanya member dengan status lunas yang dapat masuk.</p>
                <form method="POST">
                    <div class="form-group">
                        <label>Nomor Kartu Member:</label>
                        <input type="text" name="nomor_kartu" placeholder="Scan atau ketik nomor kartu" required>
                    </div>
                    <button type="submit" name="scan_member" class="btn btn-success">
                        <i class="fas fa-qrcode"></i> Scan & Masuk
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const buttons = document.querySelectorAll('.btn');
            const inputs = document.querySelectorAll('input');
            const optionCards = document.querySelectorAll('.option-card');
            
            buttons.forEach(button => {
                button.addEventListener('click', function() {
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => this.style.transform = '', 150);
                });
            });
            
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.style.transform = 'scale(1.02)';
                });
                input.addEventListener('blur', function() {
                    this.style.transform = 'scale(1)';
                });
            });

            optionCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Auto focus pada input nomor kartu
            const nomorKartuInput = document.querySelector('input[name="nomor_kartu"]');
            if (nomorKartuInput) {
                setTimeout(() => {
                    nomorKartuInput.focus();
                }, 500);
            }
        });
    </script>
</body>
</html>