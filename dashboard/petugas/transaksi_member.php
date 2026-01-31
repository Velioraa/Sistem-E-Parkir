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

// Handle transaksi keluar member
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['transaksi_keluar_member'])) {
    $nomor_kartu = $_POST['nomor_kartu'];
    $jenis_kendaraan = $_POST['jenis_kendaraan'];
    $no_plat = $_POST['no_plat'];
    $waktu_keluar = date('Y-m-d H:i:s');
    
    try {
        // Cek member
        $stmt = $pdo->prepare("SELECT * FROM members WHERE nomor_kartu = ?");
        $stmt->execute([$nomor_kartu]);
        $member = $stmt->fetch();
        
        if ($member) {
            // Cari transaksi yang masih aktif untuk member ini
            $stmt = $pdo->prepare("SELECT * FROM transaksi_parkir WHERE id_member = ? AND waktu_keluar IS NULL ORDER BY waktu_masuk DESC LIMIT 1");
            $stmt->execute([$member['id_member']]);
            $transaksi = $stmt->fetch();
            
            if ($transaksi) {
                $durasi_jam = $func->hitungDurasiJam($transaksi['waktu_masuk'], $waktu_keluar);
                $total_bayar = 0; // Member gratis
                $uang_bayar = 0;
                $uang_kembali = 0;
                $status_bayar = 'sudah_bayar';
                
                // Update transaksi dengan jenis kendaraan dan no plat
                $stmt = $pdo->prepare("UPDATE transaksi_parkir SET 
                    waktu_keluar = ?, 
                    durasi_jam = ?, 
                    total_bayar = ?, 
                    uang_bayar = ?, 
                    uang_kembali = ?, 
                    status_bayar = ?,
                    id_petugas = ?,
                    jenis_kendaraan = ?,
                    no_plat = ?
                    WHERE id_transaksi = ?");
                $stmt->execute([
                    $waktu_keluar, 
                    $durasi_jam, 
                    $total_bayar, 
                    $uang_bayar, 
                    $uang_kembali, 
                    $status_bayar, 
                    $petugas_id, 
                    $jenis_kendaraan,
                    $no_plat,
                    $transaksi['id_transaksi']
                ]);
                
                // Simpan ke session untuk cetak struk
                $_SESSION['struk_keluar'] = [
                    'kode_karcis' => $transaksi['kode_karcis'],
                    'waktu_masuk' => $transaksi['waktu_masuk'],
                    'waktu_keluar' => $waktu_keluar,
                    'durasi_jam' => $durasi_jam,
                    'total_bayar' => $total_bayar,
                    'uang_bayar' => $uang_bayar,
                    'uang_kembali' => $uang_kembali,
                    'jenis_pengguna' => 'member',
                    'jenis_kendaraan' => $jenis_kendaraan,
                    'no_plat' => $no_plat,
                    'nama_member' => $member['nama'],
                    'nomor_kartu' => $member['nomor_kartu'],
                    'status_bayar' => $status_bayar
                ];
                
                $_SESSION['success'] = "Transaksi keluar member berhasil!";
                header('Location: ../index.php'); // Ganti dengan invoice_parkir.php
                exit();
            } else {
                $error = "Tidak ada transaksi aktif untuk member ini! Pastikan member sudah melakukan transaksi masuk.";
            }
        } else {
            $error = "Member tidak ditemukan!";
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
    <title>Transaksi Member - Sistem e-Parkir</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* CSS styles sama seperti non-member tapi dengan warna hijau */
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

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .form-group select {
            background-color: white;
            cursor: pointer;
        }

        .form-group select:focus {
            border-color: #27ae60;
            outline: none;
            box-shadow: 0 0 0 2px rgba(39, 174, 96, 0.2);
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
            background: #27ae60;
            color: white;
            padding: 15px;
            margin: -1.5rem -1.5rem 1.5rem -1.5rem;
            border-radius: 10px 10px 0 0;
        }

        .card-header h2 {
            margin: 0;
            color: white;
        }

        .icon-motor {
            color: #e74c3c;
        }

        .icon-mobil {
            color: #3498db;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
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
                <i class="fas fa-id-card"></i> Transaksi Member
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
                <h2><i class="fas fa-id-card"></i> Form Transaksi Member</h2>
            </div>
            <form method="POST" id="formMember">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nomor Kartu Member:</label>
                        <input type="text" name="nomor_kartu" id="nomor_kartu" required placeholder="Scan atau ketik nomor kartu">
                    </div>
                    
                    <div class="form-group">
                        <label>Nama Member:</label>
                        <input type="text" id="nama_member" readonly placeholder="Akan terisi otomatis">
                    </div>
                    
                    <div class="form-group">
                        <label>Jenis Kendaraan:</label>
                        <select name="jenis_kendaraan" id="jenis_kendaraan_member" required>
                            <option value="">-- Pilih Jenis Kendaraan --</option>
                            <option value="motor">
                                <i class="fas fa-motorcycle"></i> Motor
                            </option>
                            <option value="mobil">
                                <i class="fas fa-car"></i> Mobil
                            </option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>No Plat:</label>
                        <input type="text" name="no_plat" id="no_plat_member" readonly placeholder="Akan terisi otomatis">
                    </div>
                    
                    <div class="form-group">
                        <label>Waktu Masuk:</label>
                        <input type="text" id="waktu_masuk_member" readonly placeholder="Akan terisi otomatis">
                    </div>
                    
                    <div class="form-group">
                        <label>Durasi Parkir:</label>
                        <input type="text" id="durasi_member" readonly placeholder="Akan terisi otomatis">
                    </div>
                    
                    <div class="form-group">
                        <label>Total Bayar:</label>
                        <input type="text" id="total_bayar_member" value="GRATIS" readonly style="font-weight: bold; color: green;">
                    </div>
                    
                    <div class="form-group">
                        <label>Status Pembayaran:</label>
                        <input type="text" id="status_member" readonly placeholder="Akan terisi otomatis">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="transaksi_keluar_member" class="btn btn-success">
                        <i class="fas fa-check-circle"></i> Konfirmasi Keluar
                    </button>
                </div>
            </form>
        </div>
    </div>

<script>
    // JavaScript untuk Member
    document.getElementById('nomor_kartu').addEventListener('change', function() {
        const nomorKartu = this.value.trim();
        if (nomorKartu) {
            console.log('Mencari data untuk nomor kartu:', nomorKartu);
            
            fetch('get_member_info.php?nomor_kartu=' + encodeURIComponent(nomorKartu))
                .then(response => response.text().then(text => {
                    console.log('Raw response:', text);
                    
                    try {
                        const data = JSON.parse(text);
                        console.log('Parsed data:', data);
                        
                        if (data.success) {
                            document.getElementById('nama_member').value = data.nama || '';
                            
                            // Set nilai dropdown jenis kendaraan jika ada data
                            if (data.jenis_kendaraan) {
                                document.getElementById('jenis_kendaraan_member').value = data.jenis_kendaraan;
                            } else {
                                document.getElementById('jenis_kendaraan_member').value = '';
                            }
                            
                            document.getElementById('no_plat_member').value = data.no_plat || '';
                            document.getElementById('status_member').value = data.status_pembayaran || '';
                            
                            if (data.waktu_masuk) {
                                document.getElementById('waktu_masuk_member').value = data.waktu_masuk;
                                hitungDurasiMember(data.waktu_masuk);
                            } else {
                                document.getElementById('waktu_masuk_member').value = 'Tidak ada transaksi aktif';
                                document.getElementById('durasi_member').value = '';
                            }
                        } else {
                            alert(data.message || 'Member tidak ditemukan!');
                            resetFormMember();
                        }
                    } catch (e) {
                        console.error('JSON parse error:', e);
                        alert('Terjadi kesalahan sistem. Silakan coba lagi.');
                        resetFormMember();
                    }
                }))
                .catch(error => {
                    console.error('Fetch error:', error);
                    alert('Terjadi kesalahan koneksi: ' + error.message);
                    resetFormMember();
                });
        } else {
            resetFormMember();
        }
    });

    function hitungDurasiMember(waktuMasuk) {
        try {
            const sekarang = new Date();
            const masuk = new Date(waktuMasuk.replace(/(\d{2})\/(\d{2})\/(\d{4}) (\d{2}:\d{2}:\d{2})/, '$3-$2-$1 $4'));
            const diffMs = sekarang - masuk;
            const diffHours = Math.ceil(diffMs / (1000 * 60 * 60));
            
            document.getElementById('durasi_member').value = diffHours + ' jam';
        } catch (error) {
            console.error('Error menghitung durasi:', error);
            document.getElementById('durasi_member').value = 'Error';
        }
    }

    function resetFormMember() {
        document.getElementById('nama_member').value = '';
        document.getElementById('jenis_kendaraan_member').value = '';
        document.getElementById('no_plat_member').value = '';
        document.getElementById('waktu_masuk_member').value = '';
        document.getElementById('durasi_member').value = '';
        document.getElementById('status_member').value = '';
    }

    // Validasi form sebelum submit
    document.getElementById('formMember').addEventListener('submit', function(e) {
        const jenisKendaraan = document.getElementById('jenis_kendaraan_member').value;
        const noPlat = document.getElementById('no_plat_member').value.trim();
        
        if (!jenisKendaraan) {
            e.preventDefault();
            alert('Silakan pilih jenis kendaraan!');
            document.getElementById('jenis_kendaraan_member').focus();
            return false;
        }
        
        if (!noPlat) {
            e.preventDefault();
            alert('Silakan isi nomor plat kendaraan!');
            document.getElementById('no_plat_member').focus();
            return false;
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('nomor_kartu').focus();
        
        // Auto-format untuk nomor plat (opsional)
        document.getElementById('no_plat_member').addEventListener('input', function(e) {
            let value = e.target.value.toUpperCase();
            value = value.replace(/[^A-Z0-9\s]/g, '');
            e.target.value = value;
        });
    });
</script>
</body>
</html>