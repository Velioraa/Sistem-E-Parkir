    <?php
    include '../../includes/config.php';
    include '../../includes/functions.php';

    // Check authentication & authorization
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'petugas') {
        header('Location: ../../login.php');
        exit();
    }

    $petugas_id = $_SESSION['user_id'];

    if (!isset($_GET['id'])) {
        header('Location: member.php');
        exit();
    }

    $member_id = $_GET['id'];

    // Get member details
    $stmt = $pdo->prepare("SELECT * FROM members WHERE id_member = ?");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch();

    if (!$member) {
        header('Location: member.php');
        exit();
    }

    // Generate QR Code
    function generateSimpleQR($text) {
        return "https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=" . urlencode($text);
    }

    $qr_code_url = generateSimpleQR($member['nomor_kartu']);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Kartu Member - Sistem e-Parkir</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: 'Arial', sans-serif;
                background: #f0f0f0;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                padding: 20px;
            }
            
            .card-container {
                width: 600px;
                height: 350px;
                perspective: 1000px;
            }
            
            .card-kartu {
                width: 100%;
                height: 100%;
                border-radius: 20px;
                padding: 25px 30px;
                text-align: left;
                background: linear-gradient(135deg, #2c3e50 0%, #34495e 50%, #2c3e50 100%);
                color: white;
                box-shadow: 0 15px 35px rgba(0,0,0,0.3);
                border: 2px solid rgba(255,255,255,0.1);
                position: relative;
                overflow: hidden;
                display: flex;
                align-items: center;
            }
            
            /* Background pattern */
            .card-kartu::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: 
                    radial-gradient(circle at 20% 80%, rgba(52, 152, 219, 0.1) 0%, transparent 50%),
                    radial-gradient(circle at 80% 20%, rgba(231, 76, 60, 0.1) 0%, transparent 50%);
                z-index: 1;
            }
            
            .card-content {
                position: relative;
                z-index: 2;
                display: flex;
                width: 100%;
                height: 100%;
                align-items: center;
            }
            
            .left-section {
                flex: 1;
                padding-right: 25px;
                border-right: 2px solid rgba(255,255,255,0.2);
            }
            
            .right-section {
                flex: 1;
                padding-left: 25px;
                display: flex;
                flex-direction: column;
                justify-content: center;
                height: 100%;
            }
            
            .card-header {
                margin-bottom: 20px;
            }
            
            .card-header h2 {
                font-size: 22px;
                margin-bottom: 5px;
                color: white;
                text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
                letter-spacing: 1px;
            }
            
            .card-header p {
                font-size: 12px;
                opacity: 0.8;
                letter-spacing: 0.5px;
            }
            
            .logo {
                font-size: 14px;
                font-weight: bold;
                color: #3498db;
                margin-bottom: 15px;
                text-transform: uppercase;
                letter-spacing: 2px;
            }
            
            .member-photo {
                width: 80px;
                height: 80px;
                background: rgba(255,255,255,0.1);
                border-radius: 10px;
                margin-bottom: 15px;
                display: flex;
                align-items: center;
                justify-content: center;
                border: 2px solid rgba(255,255,255,0.3);
            }
            
            .member-photo i {
                font-size: 30px;
                color: rgba(255,255,255,0.7);
            }
            
            .nama-member {
                font-size: 20px;
                font-weight: bold;
                margin-bottom: 5px;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .member-id {
                font-size: 12px;
                opacity: 0.8;
                margin-bottom: 15px;
            }
            
            .vehicle-details {
                background: rgba(255,255,255,0.1);
                padding: 12px;
                border-radius: 8px;
                margin-top: 10px;
            }
            
            .vehicle-row {
                display: flex;
                justify-content: space-between;
                margin-bottom: 8px;
            }
            
            .vehicle-row:last-child {
                margin-bottom: 0;
            }
            
            .vehicle-label {
                font-size: 11px;
                opacity: 0.8;
            }
            
            .vehicle-value {
                font-size: 12px;
                font-weight: bold;
                text-transform: uppercase;
            }
            
            .qr-section {
                text-align: center;
                margin-bottom: 20px;
            }
            
            .qr-code {
                background: white;
                padding: 8px;
                border-radius: 8px;
                display: inline-block;
                margin-bottom: 8px;
            }
            
            .qr-code img {
                display: block;
                border-radius: 4px;
            }
            
            .scan-text {
                font-size: 10px;
                opacity: 0.7;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .nomor-kartu-large {
                font-size: 16px;
                font-weight: bold;
                text-align: center;
                background: rgba(255,255,255,0.15);
                padding: 10px;
                border-radius: 8px;
                letter-spacing: 1px;
                border: 1px solid rgba(255,255,255,0.2);
            }
            
            .status-badge {
                display: inline-block;
                padding: 4px 8px;
                background: #27ae60;
                color: white;
                border-radius: 12px;
                font-size: 10px;
                font-weight: bold;
                text-transform: uppercase;
                margin-top: 10px;
            }
            
            /* Print Styles */
            @media print {
                body {
                    background: white !important;
                    padding: 0 !important;
                    margin: 0 !important;
                    display: flex !important;
                    justify-content: center !important;
                    align-items: center !important;
                    min-height: 100vh !important;
                }
                
                .no-print {
                    display: none !important;
                }
                
                .card-container {
                    width: 600px !important;
                    height: 350px !important;
                    box-shadow: none !important;
                    margin: 0 !important;
                }
                
                .card-kartu {
                    box-shadow: none !important;
                    border: 2px solid #000 !important;
                    background: linear-gradient(135deg, #2c3e50 0%, #34495e 50%, #2c3e50 100%) !important;
                    -webkit-print-color-adjust: exact !important;
                    color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
                
                /* Ensure background colors print */
                * {
                    -webkit-print-color-adjust: exact !important;
                    color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
            }
            
            .no-print {
                position: fixed;
                top: 20px;
                left: 20px;
                z-index: 1000;
            }
            
            .btn {
                padding: 10px 20px;
                background: #3498db;
                color: white;
                text-decoration: none;
                border-radius: 5px;
                border: none;
                cursor: pointer;
                font-size: 14px;
                margin-right: 10px;
            }
            
            .btn:hover {
                background: #2980b9;
            }
            
            .btn-secondary {
                background: #95a5a6;
            }
            
            .btn-secondary:hover {
                background: #7f8c8d;
            }

            /* Hologram effect */
            .hologram {
                position: absolute;
                top: 20px;
                right: 20px;
                width: 60px;
                height: 60px;
                background: linear-gradient(45deg, 
                    rgba(255,255,255,0.1) 0%, 
                    rgba(255,255,255,0.3) 50%, 
                    rgba(255,255,255,0.1) 100%);
                border-radius: 50%;
                opacity: 0.6;
                z-index: 1;
            }
        </style>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    </head>
    <body>
        <div class="no-print">
            <a href="member.php" class="btn btn-secondary">← Kembali</a>
            <button onclick="window.print()" class="btn">Print Kartu</button>
        </div>
        
        <div class="card-container">
            <div class="card-kartu">
                <div class="hologram"></div>
                <div class="card-content">
                    <!-- Left Section -->
                    <div class="left-section">
                        <div class="logo">
                            <i class="fas fa-parking"></i> e-PARKIR
                        </div>
                        
                        <div class="nama-member">
                            <?php echo htmlspecialchars($member['nama']); ?>
                        </div>
                        
                        <div class="member-id">
                            ID: <?php echo $member['id_member']; ?>
                        </div>
                        
                        <div class="vehicle-details">
                            <div class="vehicle-row">
                                <span class="vehicle-label">JENIS KENDARAAN:</span>
                                <span class="vehicle-value">
                                    <?php 
                                    if (!empty($member['jenis_kendaraan'])) {
                                        echo strtoupper($member['jenis_kendaraan']);
                                    } else {
                                        echo 'MOTOR';
                                    }
                                    ?>
                                </span>
                            </div>
                            <div class="vehicle-row">
                                <span class="vehicle-label">PLAT NOMOR:</span>
                                <span class="vehicle-value">
                                    <?php 
                                    if (!empty($member['no_plat'])) {
                                        echo strtoupper($member['no_plat']);
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Right Section -->
                    <div class="right-section">
                        <div class="qr-section">
                            <div class="qr-code">
                                <img src="<?php echo $qr_code_url; ?>" alt="QR Code" width="120" height="120">
                            </div>
                        </div>
                        
                        <div class="nomor-kartu-large">
                            <?php echo $member['nomor_kartu']; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            // Auto print jika parameter print ada di URL
            if (window.location.search.includes('print=true')) {
                setTimeout(() => {
                    window.print();
                }, 1000);
            }
            
            // Focus pada window untuk memudahkan print
            window.focus();

            // Tambahkan efek saat hover (hanya untuk tampilan di browser)
            document.addEventListener('DOMContentLoaded', function() {
                const card = document.querySelector('.card-kartu');
                if (!window.location.search.includes('print=true')) {
                    card.style.transition = 'transform 0.3s ease, box-shadow 0.3s ease';
                    card.addEventListener('mouseenter', function() {
                        this.style.transform = 'translateY(-5px)';
                        this.style.boxShadow = '0 20px 40px rgba(0,0,0,0.4)';
                    });
                    card.addEventListener('mouseleave', function() {
                        this.style.transform = 'translateY(0)';
                        this.style.boxShadow = '0 15px 35px rgba(0,0,0,0.3)';
                    });
                }
            });
        </script>
    </body>
    </html>