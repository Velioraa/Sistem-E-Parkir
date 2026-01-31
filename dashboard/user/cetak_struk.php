<?php
include '../../includes/config.php';
include '../../includes/functions.php';

// Cek jika session belum dimulai
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['struk'])) {
    header('Location: index.php');
    exit();
}

$struk = $_SESSION['struk'];
unset($_SESSION['struk']);

$kode_karcis = $struk['kode_karcis'];
$waktu_masuk = $struk['waktu_masuk'];
$jenis = $struk['jenis'];

// Generate QR Code menggunakan API sederhana
function generateSimpleQR($text) {
    return "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($text);
}

$qr_url = generateSimpleQR($kode_karcis);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-PARKIR SYSTEM - Struk Parkir</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Courier New', monospace;
            background-color: #f0f0f0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .ticket {
            width: 320px;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            position: relative;
        }

        .ticket::before {
            content: '';
            position: absolute;
            top: 0;
            left: 20px;
            right: 20px;
            height: 3px;
            background: linear-gradient(90deg, #ff6b6b, #4ecdc4, #45b7d1, #96ceb4, #ffeaa7);
        }

        .header {
            background: linear-gradient(135deg, #2c3e50, #3498db);
            color: white;
            padding: 20px;
            text-align: center;
            position: relative;
        }

        .header h1 {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 5px;
            letter-spacing: 1px;
        }

        .header .subtitle {
            font-size: 12px;
            opacity: 0.9;
        }

        .logo {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .content {
            padding: 25px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
        }

        .info-label {
            font-size: 10px;
            color: #7f8c8d;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .info-value {
            font-size: 13px;
            font-weight: bold;
            color: #2c3e50;
        }

        .qr-section {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            border: 2px dashed #bdc3c7;
        }

        .qr-code {
            width: 150px;
            height: 150px;
            margin: 0 auto 10px;
            border: 3px solid #2c3e50;
            border-radius: 10px;
            padding: 5px;
            background: white;
        }

        .qr-code img {
            width: 100%;
            height: 100%;
            display: block;
        }

        .kode-text {
            font-family: 'Courier New', monospace;
            font-size: 14px;
            font-weight: bold;
            color: #2c3e50;
            letter-spacing: 1px;
        }

        .tarif-info {
            background: linear-gradient(135deg, #ffeaa7, #fab1a0);
            padding: 12px;
            border-radius: 8px;
            text-align: center;
            margin: 15px 0;
        }

        .tarif-label {
            font-size: 11px;
            color: #2d3436;
            margin-bottom: 3px;
        }

        .tarif-value {
            font-size: 16px;
            font-weight: bold;
            color: #e17055;
        }

        .instructions {
            font-size: 10px;
            color: #636e72;
            text-align: center;
            line-height: 1.4;
            margin: 15px 0;
            padding: 0 10px;
        }

        .footer {
            background: #ecf0f1;
            padding: 15px;
            text-align: center;
            border-top: 2px dashed #bdc3c7;
        }

        .footer-note {
            font-size: 9px;
            color: #7f8c8d;
            line-height: 1.3;
        }

        .contact {
            font-size: 10px;
            color: #3498db;
            margin-top: 5px;
            font-weight: bold;
        }

        /* Perforation effect */
        .perforation {
            position: relative;
            height: 10px;
            background: repeating-linear-gradient(
                90deg,
                transparent,
                transparent 5px,
                #bdc3c7 5px,
                #bdc3c7 10px
            );
            margin: 10px 0;
        }

        /* Print styles */
        @media print {
            body {
                background: none;
                padding: 0;
                margin: 0;
            }
            
            .ticket {
                width: 100%;
                box-shadow: none;
                border-radius: 0;
                margin: 0;
            }
        }

        /* Animation for better UX */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .ticket {
            animation: fadeIn 0.5s ease-in-out;
        }

        /* Loading indicator untuk QR code */
        .qr-loading {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 150px;
            color: #7f8c8d;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="ticket">
        <div class="header">
            <div class="logo">
                <i class="fas fa-parking"></i>
            </div>
            <h1>E-PARKIR SYSTEM</h1>
            <div class="subtitle">Smart Parking Solution</div>
        </div>

        <div class="content">
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Kode Karcis</span>
                    <span class="info-value"><?= htmlspecialchars($kode_karcis) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Jenis</span>
                    <span class="info-value"><?= strtoupper(str_replace('_', ' ', $jenis)) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Tanggal</span>
                    <span class="info-value"><?= date('d/m/Y', strtotime($waktu_masuk)) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Jam Masuk</span>
                    <span class="info-value"><?= date('H:i:s', strtotime($waktu_masuk)) ?></span>
                </div>
            </div>

            <div class="perforation"></div>

            <div class="qr-section">
                <div class="qr-code">
                    <img src="<?= $qr_url ?>" alt="QR Code Karcis Parkir" id="qrImage" onload="qrCodeLoaded()">
                    <div id="qrLoading" class="qr-loading" style="display: none;">
                        <i class="fas fa-spinner fa-spin"></i> Loading QR Code...
                    </div>
                </div>
                <div class="kode-text"><?= $kode_karcis ?></div>
                <div style="font-size: 9px; color: #7f8c8d; margin-top: 5px;">
                    Scan QR Code saat keluar
                </div>
            </div>

            <div class="tarif-info">
                <div class="tarif-label">TARIF PARKIR</div>
                <div class="tarif-value"><?= formatRupiah(TARIF_NON_MEMBER) ?> / JAM</div>
            </div>

            <div class="instructions">
                <strong>PERHATIAN:</strong> Simpan struk ini dengan baik. 
                Kehilangan struk dikenakan denda administrasi.
            </div>
        </div>

        <div class="perforation"></div>

        <div class="footer">
            <div class="footer-note">
                Struk ini merupakan bukti resmi masuk kendaraan.<br>
                Berlaku hingga kendaraan keluar dari area parkir.
            </div>
            <div class="contact">
                <i class="fas fa-phone"></i> 1500-123 | www.eparkir-system.com
            </div>
        </div>
    </div>

    <script>
        let qrLoaded = false;
        let printTriggered = false;

        // Fungsi dipanggil ketika QR code selesai load
        function qrCodeLoaded() {
            console.log('QR Code loaded successfully');
            qrLoaded = true;
            document.getElementById('qrLoading').style.display = 'none';
            
            // Tunggu sebentar lalu trigger print
            if (!printTriggered) {
                printTriggered = true;
                setTimeout(() => {
                    triggerPrint();
                }, 500);
            }
        }

        // Fungsi untuk trigger print
        function triggerPrint() {
            console.log('Triggering print...');
            window.print();
        }

        // Cek jika QR code gagal load
        document.getElementById('qrImage').onerror = function() {
            console.log('QR Code failed to load, proceeding with print anyway');
            document.getElementById('qrLoading').style.display = 'none';
            qrLoaded = true;
            
            if (!printTriggered) {
                printTriggered = true;
                setTimeout(() => {
                    triggerPrint();
                }, 500);
            }
        };

        // Tampilkan loading indicator setelah 1 detik jika QR belum load
        setTimeout(() => {
            if (!qrLoaded) {
                document.getElementById('qrLoading').style.display = 'flex';
            }
        }, 1000);

        // Fallback: Jika setelah 5 detik QR belum load, tetap print
        setTimeout(() => {
            if (!printTriggered) {
                console.log('Fallback: QR loading timeout, forcing print');
                printTriggered = true;
                triggerPrint();
            }
        }, 5000);

        // Redirect setelah print selesai
        window.onafterprint = function() {
            console.log('Print completed/dismissed, redirecting...');
            setTimeout(() => {
                window.location.href = "index.php";
            }, 500);
        };

        // Fallback redirect setelah 15 detik
        setTimeout(() => {
            console.log('Fallback redirect after 15 seconds');
            window.location.href = "index.php";
        }, 15000);

        // Tambahkan event listener untuk tombol keyboard
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                console.log('Escape pressed, redirecting...');
                window.location.href = "index.php";
            }
        });

        // Juga redirect jika user menutup window
        window.addEventListener('beforeunload', function() {
            // Trigger redirect ke index.php
            window.location.href = "index.php";
        });
    </script>
</body>
</html>