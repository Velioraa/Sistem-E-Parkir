<?php
include '../../includes/config.php';
include '../../includes/functions.php';

// Check authentication & authorization
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'petugas') {
    header('Location: ../../login.php');
    exit();
}

// Check if there's struk data in session
if (!isset($_SESSION['struk_keluar'])) {
    header('Location: transaksi.php');
    exit();
}

$struk = $_SESSION['struk_keluar'];
$func = new ParkirFunctions($pdo);

// Clear session after use
unset($_SESSION['struk_keluar']);

// Handle null values safely
$jenis_pengguna = $struk['jenis_pengguna'] ?? 'non_member';
$jenis_kendaraan = $struk['jenis_kendaraan'] ?? 'motor';
$no_plat = $struk['no_plat'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Struk - Sistem e-Parkir</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Courier New', monospace;
            background: white;
            color: black;
            line-height: 1.2;
            font-size: 11px;
            width: 80mm;
            margin: 0 auto;
            padding: 2mm;
        }

        .struk-container {
            width: 100%;
            text-align: center;
        }

        .header-struk {
            margin-bottom: 3mm;
            padding-bottom: 2mm;
            border-bottom: 1px dashed #000;
        }

        .header-struk h1 {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 1mm;
            letter-spacing: 1px;
        }

        .header-struk .alamat {
            font-size: 9px;
            margin-bottom: 1mm;
        }

        .header-struk .divider {
            border-top: 1px dashed #000;
            margin: 2mm 0;
        }

        .info-transaksi {
            margin-bottom: 3mm;
            text-align: left;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1mm;
        }

        .info-label {
            font-weight: bold;
            width: 45%;
        }

        .info-value {
            text-align: right;
            width: 55%;
        }

        .divider {
            border-top: 1px dashed #000;
            margin: 2mm 0;
        }

        .double-divider {
            border-top: 2px dashed #000;
            margin: 3mm 0;
        }

        .total-section {
            margin: 3mm 0;
            padding: 2mm;
            border: 1px solid #000;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            margin-bottom: 1mm;
        }

        .barcode-area {
            margin: 3mm 0;
            padding: 2mm;
        }

        .barcode {
            font-family: 'Libre Barcode 39 Text', cursive;
            font-size: 32px;
            margin: 1mm 0;
        }

        .barcode-number {
            font-family: 'Courier New', monospace;
            font-size: 10px;
            letter-spacing: 1px;
            margin-top: 1mm;
        }

        .footer-struk {
            margin-top: 3mm;
            padding-top: 2mm;
            border-top: 1px dashed #000;
            font-size: 9px;
        }

        .thank-you {
            font-weight: bold;
            margin: 2mm 0;
            font-size: 11px;
        }

        .warning-text {
            font-weight: bold;
            margin: 1mm 0;
            font-size: 9px;
        }

        .info-text {
            margin: 1mm 0;
            line-height: 1.1;
        }

        .center {
            text-align: center;
        }

        /* Print Styles */
        @media print {
            @page {
                margin: 0;
                size: 80mm auto;
            }
            
            body {
                width: 80mm;
                margin: 0;
                padding: 2mm;
                font-size: 11px;
            }
            
            .no-print {
                display: none !important;
            }
        }

        /* Fallback barcode font */
        @font-face {
            font-family: 'Libre Barcode 39 Text';
            font-style: normal;
            font-weight: 400;
            src: url(https://fonts.gstatic.com/s/librebarcode39text/v17/sJoa3KhViNKANw_E3LwoDXvs5Un0HQ1vT-031RRL.woff2) format('woff2');
        }

        /* Jika font barcode tidak tersedia */
        .barcode-fallback {
            font-family: 'Courier New', monospace;
            font-size: 18px;
            letter-spacing: 2px;
        }
    </style>
</head>
<body>
    <div class="struk-container">
        <!-- Header Struk -->
        <div class="header-struk">
            <h1>PARKIR MALL</h1>
            <div class="alamat">Jln. Parkir Mall No. 123</div>
            <div class="alamat">Telp: (021) 123-4567</div>
            <div class="divider"></div>
        </div>

        <!-- Info Transaksi -->
        <div class="info-transaksi">
            <div class="info-row">
                <span class="info-label">TIKET NO:</span>
                <span class="info-value"><?php echo htmlspecialchars($struk['kode_karcis'] ?? ''); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">MASUK:</span>
                <span class="info-value"><?php echo isset($struk['waktu_masuk']) ? date('d/m/y H:i', strtotime($struk['waktu_masuk'])) : ''; ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">KELUAR:</span>
                <span class="info-value"><?php echo isset($struk['waktu_keluar']) ? date('d/m/y H:i', strtotime($struk['waktu_keluar'])) : ''; ?></span>
            </div>
            
            <div class="divider"></div>
            
            <div class="info-row">
                <span class="info-label">JENIS:</span>
                <span class="info-value"><?php echo ($jenis_pengguna == 'member') ? 'MEMBER' : 'NON-MEMBER'; ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">KENDARAAN:</span>
                <span class="info-value"><?php echo strtoupper($jenis_kendaraan); ?></span>
            </div>
            <?php if (!empty($no_plat)): ?>
            <div class="info-row">
                <span class="info-label">NO. POLISI:</span>
                <span class="info-value"><?php echo htmlspecialchars($no_plat); ?></span>
            </div>
            <?php endif; ?>
            
            <div class="divider"></div>
            
            <div class="info-row">
                <span class="info-label">LAMA PARKIR:</span>
                <span class="info-value"><?php echo isset($struk['durasi_jam']) ? $struk['durasi_jam'] . ' JAM' : '0 JAM'; ?></span>
            </div>
        </div>

        <!-- Total Pembayaran -->
        <div class="total-section">
            <div class="total-row">
                <span>TARIF:</span>
                <span><?php echo isset($struk['total_bayar']) ? $func->formatRupiah($struk['total_bayar']) : 'Rp 0'; ?></span>
            </div>
            <?php if ($jenis_pengguna == 'non_member'): ?>
            <div class="info-row">
                <span>TUNAI:</span>
                <span><?php echo isset($struk['uang_bayar']) ? $func->formatRupiah($struk['uang_bayar']) : 'Rp 0'; ?></span>
            </div>
            <div class="total-row">
                <span>KEMBALI:</span>
                <span><?php echo isset($struk['uang_kembali']) ? $func->formatRupiah($struk['uang_kembali']) : 'Rp 0'; ?></span>
            </div>
            <?php else: ?>
            <div class="total-row">
                <span>STATUS:</span>
                <span>GRATIS</span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Barcode Area -->
        <div class="barcode-area">
            <div class="barcode">
            <?php echo htmlspecialchars($struk['kode_karcis'] ?? ''); ?>
            </div>
            <div class="barcode-number">
                <?php echo htmlspecialchars($struk['kode_karcis'] ?? ''); ?>
            </div>
        </div>

        <!-- Footer Struk -->
        <div class="footer-struk">
            <div class="thank-you">TERIMA KASIH</div>
            <div class="warning-text">STRUK INI SEBAGAI BUKTI BAYAR</div>
            <div class="info-text">Kehilangan struk tidak dapat diklaim</div>
            <div class="info-text"><?php echo date('d/m/Y H:i:s'); ?></div>
            <div class="info-text">SELAMAT JALAN</div>
        </div>
    </div>

    <script>
        // Auto print ketika halaman loaded
        window.addEventListener('load', function() {
            // Tunggu sebentar agar konten terload sempurna
            setTimeout(function() {
                window.print();
            }, 500);
        });

        // Redirect setelah print (baik berhasil atau tidak)
        window.onafterprint = function() {
            setTimeout(function() {
                window.location.href = '../index.php';
            }, 1000);
        };

        // Fallback: Redirect setelah 5 detik jika print dialog tidak muncul
        setTimeout(function() {
            window.location.href = '../index.php';
        }, 5000);
    </script>
</body>
</html>