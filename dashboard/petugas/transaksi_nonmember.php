<?php
include '../../includes/config.php';
include '../../includes/functions.php';

// Check authentication & authorization
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'petugas') {
    header('Location: ../../login.php');
    exit();
}

$func = new ParkirFunctions($pdo);
$petugas_id = $_SESSION['user_id'];
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';

// Clear session messages
unset($_SESSION['success']);
unset($_SESSION['error']);

// Handle transaksi keluar non-member
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['transaksi_keluar_nonmember'])) {
    $kode_karcis = $_POST['kode_karcis'];
    $jenis_kendaraan = $_POST['jenis_kendaraan'];
    $no_plat = $_POST['no_plat'];
    $uang_bayar = $_POST['uang_bayar'];
    $waktu_keluar = date('Y-m-d H:i:s');
    
    try {
        // Ambil data transaksi
        $stmt = $pdo->prepare("SELECT * FROM transaksi_parkir WHERE kode_karcis = ? AND waktu_keluar IS NULL");
        $stmt->execute([$kode_karcis]);
        $transaksi = $stmt->fetch();
        
        if ($transaksi) {
            $durasi_jam = $func->hitungDurasiJam($transaksi['waktu_masuk'], $waktu_keluar);
            $total_bayar = $func->hitungTotalBayar($durasi_jam, 'non_member', $jenis_kendaraan);
            $uang_kembali = $func->hitungKembalian($uang_bayar, $total_bayar);
            $status_bayar = 'sudah_bayar';
            
            // Update transaksi
            $stmt = $pdo->prepare("UPDATE transaksi_parkir SET 
                waktu_keluar = ?, 
                durasi_jam = ?, 
                total_bayar = ?, 
                uang_bayar = ?, 
                uang_kembali = ?, 
                status_bayar = ?,
                jenis_kendaraan = ?,
                no_plat = ?,
                id_petugas = ?
                WHERE kode_karcis = ?");
            $stmt->execute([$waktu_keluar, $durasi_jam, $total_bayar, $uang_bayar, $uang_kembali, $status_bayar, $jenis_kendaraan, $no_plat, $petugas_id, $kode_karcis]);
            
            // Simpan ke session untuk cetak struk
            $_SESSION['struk_keluar'] = [
                'kode_karcis' => $kode_karcis,
                'waktu_masuk' => $transaksi['waktu_masuk'],
                'waktu_keluar' => $waktu_keluar,
                'durasi_jam' => $durasi_jam,
                'total_bayar' => $total_bayar,
                'uang_bayar' => $uang_bayar,
                'uang_kembali' => $uang_kembali,
                'jenis_pengguna' => 'non_member',
                'jenis_kendaraan' => $jenis_kendaraan,
                'no_plat' => $no_plat,
                'status_bayar' => $status_bayar
            ];
            
            $_SESSION['success'] = "Transaksi keluar non-member berhasil!";
            header('Location: cetak_struk_keluar.php');
            exit();
        } else {
            $error = "Kode karcis tidak valid atau sudah keluar!";
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Non-Member - Sistem e-Parkir</title>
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

        .form-group input {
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

        .btn-warning {
            background: #f39c12;
            color: white;
        }

        .btn-warning:hover {
            background: #e67e22;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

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

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .card-header {
            background: #e74c3c;
            color: white;
            padding: 15px;
            margin: -1.5rem -1.5rem 1.5rem -1.5rem;
            border-radius: 10px 10px 0 0;
        }

        .card-header h2 {
            margin: 0;
            color: white;
        }

        .form-actions {
            margin-top: 1.5rem;
            text-align: center;
        }

        @media (max-width: 768px) {
            .form-grid {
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
            
            .page-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
        }

        input[readonly] {
            background-color: #f8f9fa;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-parking"></i> Sistem e-Parkir</h1>
            <div class="user-info">
                <div class="user-profile">
                    <span class="role-badge"><?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'])); ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-user"></i> Transaksi Non-Member
            </h1>
            <div>
                <a href="transaksi.php" class="btn btn-secondary">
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
        
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-user"></i> Form Transaksi Non-Member</h2>
            </div>
            <form method="POST" id="formNonMember">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Kode Karcis:</label>
                        <input type="text" name="kode_karcis" id="kode_karcis" required placeholder="Scan atau ketik kode karcis">
                    </div>
                    
                    <div class="form-group">
                        <label>Waktu Masuk:</label>
                        <input type="text" id="waktu_masuk_nonmember" readonly placeholder="Akan terisi otomatis">
                    </div>
                    
                    <div class="form-group">
                        <label>Jenis Kendaraan:</label>
                        <select name="jenis_kendaraan" id="jenis_kendaraan" required>
                            <option value="">Pilih Jenis</option>
                            <option value="motor">Motor</option>
                            <option value="mobil">Mobil</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>No Plat:</label>
                        <input type="text" name="no_plat" id="no_plat" required placeholder="Contoh: B 1234 ABC">
                    </div>
                    
                    <div class="form-group">
                        <label>Waktu Keluar:</label>
                        <input type="text" id="waktu_keluar_nonmember" readonly value="<?php echo date('d/m/Y H:i:s'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Durasi Parkir:</label>
                        <input type="text" id="durasi_nonmember" readonly placeholder="Akan terisi otomatis">
                    </div>
                    
                    <div class="form-group">
                        <label>Total Bayar:</label>
                        <input type="text" id="total_bayar_nonmember" readonly placeholder="Akan terisi otomatis">
                    </div>
                    
                    <div class="form-group">
                        <label>Uang Tunai:</label>
                        <input type="number" name="uang_bayar" id="uang_bayar_nonmember" required placeholder="Masukkan jumlah uang" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label>Kembalian:</label>
                        <input type="text" id="uang_kembali_nonmember" readonly placeholder="Akan terisi otomatis">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="transaksi_keluar_nonmember" class="btn btn-warning">
                        <i class="fas fa-print"></i> Bayar & Cetak Invoice
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // JavaScript untuk Non-Member
        document.getElementById('kode_karcis').addEventListener('change', function() {
            const kodeKarcis = this.value;
            if (kodeKarcis) {
                console.log('Mencari data untuk kode karcis:', kodeKarcis);
                
                fetch('get_transaksi_info.php?kode_karcis=' + kodeKarcis)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        console.log('Data diterima:', data);
                        
                        if (data.success) {
                            document.getElementById('waktu_masuk_nonmember').value = data.waktu_masuk;
                            document.getElementById('jenis_kendaraan').value = data.jenis_kendaraan;
                            document.getElementById('no_plat').value = data.no_plat;
                            hitungTotalNonMember(data.waktu_masuk);
                        } else {
                            alert(data.message || 'Kode karcis tidak ditemukan atau sudah keluar!');
                            resetFormNonMember();
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Terjadi kesalahan saat mengambil data transaksi: ' + error.message);
                        resetFormNonMember();
                    });
            } else {
                resetFormNonMember();
            }
        });

        document.getElementById('uang_bayar_nonmember').addEventListener('input', function() {
            hitungKembalianNonMember();
        });

        function hitungTotalNonMember(waktuMasuk) {
            const sekarang = new Date();
            const masuk = new Date(waktuMasuk.replace(/(\d{2})\/(\d{2})\/(\d{4}) (\d{2}:\d{2}:\d{2})/, '$3-$2-$1 $4'));
            const diffMs = sekarang - masuk;
            const diffHours = Math.ceil(diffMs / (1000 * 60 * 60));
            
            document.getElementById('durasi_nonmember').value = diffHours + ' jam';
            
            // Hitung total bayar: 1 jam pertama 3000, jam berikutnya 2000
            let totalBayar = 3000; // 1 jam pertama
            if (diffHours > 1) {
                totalBayar += (diffHours - 1) * 2000; // jam berikutnya
            }
            
            document.getElementById('total_bayar_nonmember').value = 'Rp ' + totalBayar.toLocaleString('id-ID');
            hitungKembalianNonMember();
        }

        function hitungKembalianNonMember() {
            const totalBayarText = document.getElementById('total_bayar_nonmember').value;
            const uangBayar = parseFloat(document.getElementById('uang_bayar_nonmember').value) || 0;
            
            if (totalBayarText && uangBayar > 0) {
                const totalBayar = parseFloat(totalBayarText.replace('Rp ', '').replace(/\./g, '').replace(',', '.'));
                const kembalian = uangBayar - totalBayar;
                
                if (kembalian >= 0) {
                    document.getElementById('uang_kembali_nonmember').value = 'Rp ' + kembalian.toLocaleString('id-ID');
                } else {
                    document.getElementById('uang_kembali_nonmember').value = 'Uang kurang: Rp ' + Math.abs(kembalian).toLocaleString('id-ID');
                }
            } else {
                document.getElementById('uang_kembali_nonmember').value = '';
            }
        }

        function resetFormNonMember() {
            document.getElementById('waktu_masuk_nonmember').value = '';
            document.getElementById('jenis_kendaraan').value = '';
            document.getElementById('no_plat').value = '';
            document.getElementById('durasi_nonmember').value = '';
            document.getElementById('total_bayar_nonmember').value = '';
            document.getElementById('uang_kembali_nonmember').value = '';
            document.getElementById('uang_bayar_nonmember').value = '';
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('kode_karcis').focus();
        });
    </script>
</body>
</html>