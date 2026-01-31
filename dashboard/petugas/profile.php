<?php
// TAMBAHKAN DI AWAL
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include '../../includes/config.php';

// Check authentication & authorization
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'petugas') {
    header('Location: ../../login.php');
    exit();
}

// PERBAIKI: Gunakan session untuk messages
$success = '';
$error = '';

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// PERBAIKI: Ambil data user - sesuaikan dengan nama kolom di database
// PERBAIKAN: Gunakan nama kolom yang konsisten (id_user atau id)
$stmt = $pdo->prepare("SELECT * FROM users WHERE id_user = ?");
$stmt->execute([$_SESSION['user_id']]);
$user_data = $stmt->fetch();

// PERBAIKAN: Pastikan foto profil ada di session
if (!isset($_SESSION['foto_profil'])) {
    $_SESSION['foto_profil'] = $user_data['foto_profil'] ?? null;
}

// Handle update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $current_email = $_SESSION['email'];
    
    try {
        // Check if email already exists (excluding current user)
        $stmt = $pdo->prepare("SELECT id_user FROM users WHERE email = ? AND email != ?");
        $stmt->execute([$email, $current_email]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = "Email sudah digunakan!";
            header('Location: profile.php');
            exit();
        }
        
        // Handle photo upload
        $foto_profil = $user_data['foto_profil']; // Keep existing photo
        
        // PERBAIKAN: Handle photo upload untuk petugas juga
        $uploadDir = '../../assets/profiles/';
        
        if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
                // Create directory if not exists
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $fileExtension = strtolower(pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION));
                $fileName = 'profile_' . $_SESSION['user_id'] . '_' . time() . '.' . $fileExtension;
                $uploadFile = $uploadDir . $fileName;
                
                // Validasi file type
                $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
                if (!in_array($fileExtension, $allowedTypes)) {
                    $_SESSION['error'] = "Hanya file JPG, JPEG, PNG, dan GIF yang diizinkan.";
                    header('Location: profile.php');
                    exit();
                }
                
                // Validasi file size (2MB max)
                if ($_FILES['foto_profil']['size'] > 2 * 1024 * 1024) {
                    $_SESSION['error'] = "Ukuran file maksimal 2MB.";
                    header('Location: profile.php');
                    exit();
                }
                
                // Validasi gambar dengan getimagesize
                $imageInfo = getimagesize($_FILES['foto_profil']['tmp_name']);
                if (!$imageInfo) {
                    $_SESSION['error'] = "File yang diupload bukan gambar yang valid.";
                    header('Location: profile.php');
                    exit();
                }
                
                // Delete old photo if exists
                if (!empty($user_data['foto_profil']) && file_exists($uploadDir . $user_data['foto_profil'])) {
                    unlink($uploadDir . $user_data['foto_profil']);
                }
                
                // Upload new photo
                if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $uploadFile)) {
                    $foto_profil = $fileName;
                } else {
                    $_SESSION['error'] = "Gagal mengupload foto profil.";
                    header('Location: profile.php');
                    exit();
                }
            } else {
                // Handle upload errors
                $uploadErrors = [
                    UPLOAD_ERR_INI_SIZE => 'File terlalu besar (melebihi ukuran maksimal server).',
                    UPLOAD_ERR_FORM_SIZE => 'File terlalu besar (melebihi ukuran maksimal form).',
                    UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan.',
                    UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk.',
                    UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP.'
                ];
                
                $errorMsg = $uploadErrors[$_FILES['foto_profil']['error']] ?? 'Error upload tidak diketahui.';
                $_SESSION['error'] = "Error upload foto: " . $errorMsg;
                header('Location: profile.php');
                exit();
            }
        }
        
        // Handle remove photo request
        if (isset($_POST['remove_photo']) && $_POST['remove_photo'] == '1') {
            if (!empty($user_data['foto_profil']) && file_exists($uploadDir . $user_data['foto_profil'])) {
                unlink($uploadDir . $user_data['foto_profil']);
            }
            $foto_profil = null;
        }
        
        // PERBAIKAN: Logika update password yang benar
        $updatePassword = !empty($_POST['new_password']);
        
        if ($updatePassword) {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id_user = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
                // Update with new password
                $hashed_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ?, password = ?, foto_profil = ? WHERE id_user = ?");
                $stmt->execute([$nama, $email, $hashed_password, $foto_profil, $_SESSION['user_id']]);
                
                $_SESSION['success'] = "Profile dan password berhasil diupdate!";
        } else {
            // Update without changing password
            $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ?, foto_profil = ? WHERE id_user = ?");
            $stmt->execute([$nama, $email, $foto_profil, $_SESSION['user_id']]);
            
            $_SESSION['success'] = "Profile berhasil diupdate!";
        }
        
        // Update session
        $_SESSION['nama'] = $nama;
        $_SESSION['email'] = $email;
        $_SESSION['foto_profil'] = $foto_profil;
        
        header('Location: profile.php');
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header('Location: profile.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Sistem e-Parkir</title>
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
        }

        /* Forms */
        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #74b9ff;
            box-shadow: 0 0 0 2px rgba(116, 185, 255, 0.2);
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

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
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

        /* Profile Specific Styles */
        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .profile-title {
            color: #2c3e50;
            font-size: 1.8rem;
        }

        .profile-card {
            max-width: 600px;
            margin: 0 auto;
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

        /* Password section styling */
        .password-section {
            border-top: 1px solid #eee;
            padding-top: 1.5rem;
            margin-top: 1.5rem;
        }

        .password-note {
            font-size: 0.875rem;
            color: #666;
            margin-bottom: 1rem;
            font-style: italic;
        }

        /* Foto Profil Styles */
        .profile-picture-container {
            text-align: center;
            margin-bottom: 2rem;
            padding: 1rem;
            border: 2px dashed #ddd;
            border-radius: 10px;
            background: #fafafa;
        }
        
        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #3498db;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .profile-picture:hover {
            transform: scale(1.05);
            border-color: #2980b9;
        }
        
        .profile-picture-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: #3498db;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            margin: 0 auto;
            border: 3px solid #3498db;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .profile-picture-placeholder:hover {
            transform: scale(1.05);
            background: #2980b9;
        }
        
        .photo-upload-btn {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 15px;
            background: #3498db;
            color: white;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        
        .photo-upload-btn:hover {
            background: #2980b9;
        }
        
        .file-input {
            display: none;
        }
        
        .photo-preview {
            display: none;
            max-width: 150px;
            max-height: 150px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto;
            border: 3px solid #3498db;
        }
        
        .remove-photo {
            display: block;
            margin-top: 10px;
            color: #e74c3c;
            cursor: pointer;
            text-decoration: underline;
            font-size: 0.9rem;
        }
        
        .remove-photo:hover {
            color: #c0392b;
        }
        
        .photo-info {
            font-size: 0.8rem;
            color: #666;
            margin-top: 5px;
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
            
            .profile-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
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
                    <!-- Tampilkan foto profil di navbar -->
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
    
    <!-- Konten Profile -->
    <div class="container">
        <div class="profile-header">
            <h1 class="profile-title">
                <i class="fas fa-user-edit"></i> Edit Profile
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
        
        <div class="card profile-card">
            <form method="POST" enctype="multipart/form-data">
                <!-- Foto Profil Section -->
                <div class="profile-picture-container">
                    <?php if (!empty($user_data['foto_profil'])): ?>
                        <img src="../../assets/profiles/<?php echo $user_data['foto_profil']; ?>" 
                             alt="Foto Profil" class="profile-picture" id="profilePicture"
                             onerror="this.style.display='none'; document.getElementById('profilePlaceholder').style.display='flex';">
                        <div class="profile-picture-placeholder" id="profilePlaceholder" style="display: none;">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="remove-photo" id="removePhoto">
                            <i class="fas fa-trash"></i> Hapus Foto
                        </div>
                        <input type="hidden" name="remove_photo" id="removePhotoInput" value="0">
                    <?php else: ?>
                        <div class="profile-picture-placeholder" id="profilePlaceholder">
                            <i class="fas fa-user"></i>
                        </div>
                        <img src="" alt="Preview" class="photo-preview" id="photoPreview">
                        <div class="remove-photo" id="removePhoto" style="display: none;">
                            <i class="fas fa-trash"></i> Hapus Foto
                        </div>
                        <input type="hidden" name="remove_photo" id="removePhotoInput" value="0">
                    <?php endif; ?>
                    
                    <div>
                        <label for="foto_profil" class="photo-upload-btn">
                            <i class="fas fa-camera"></i> <?php echo empty($user_data['foto_profil']) ? 'Upload Foto' : 'Ganti Foto'; ?>
                        </label>
                        <input type="file" id="foto_profil" name="foto_profil" class="file-input" accept="image/*">
                    </div>
                    <div class="photo-info">
                        Format: JPG, PNG, GIF (Maks. 2MB)
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="nama">Nama:</label>
                    <input type="text" id="nama" name="nama" value="<?php echo htmlspecialchars($user_data['nama']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
                </div>
                
                <div class="password-section">
                    <h3 style="margin-bottom: 1rem; color: #2c3e50;">
                        <i class="fas fa-lock"></i> Ubah Password
                    </h3>
                    <p class="password-note">
                        * Kosongkan field password jika tidak ingin mengubah password
                    </p>
    
                    <div class="form-group">
                        <label for="new_password">Password Baru:</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Masukkan password baru">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Konfirmasi Password Baru:</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Konfirmasi password baru">
                    </div>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                    <a href="../index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Preview foto sebelum upload
        document.getElementById('foto_profil').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Tampilkan preview
                    const preview = document.getElementById('photoPreview');
                    const placeholder = document.getElementById('profilePlaceholder');
                    const existingPhoto = document.getElementById('profilePicture');
                    const removePhoto = document.getElementById('removePhoto');
                    
                    if (preview) {
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                    }
                    
                    if (placeholder) {
                        placeholder.style.display = 'none';
                    }
                    
                    if (existingPhoto) {
                        existingPhoto.src = e.target.result;
                    }
                    
                    if (removePhoto) {
                        removePhoto.style.display = 'block';
                    }
                }
                reader.readAsDataURL(file);
            }
        });

        // Hapus foto
        document.getElementById('removePhoto')?.addEventListener('click', function() {
            if (confirm('Yakin ingin menghapus foto profil?')) {
                document.getElementById('removePhotoInput').value = '1';
                
                // Sembunyikan foto yang ada
                const existingPhoto = document.getElementById('profilePicture');
                const preview = document.getElementById('photoPreview');
                const placeholder = document.getElementById('profilePlaceholder');
                const removePhoto = document.getElementById('removePhoto');
                
                if (existingPhoto) {
                    existingPhoto.style.display = 'none';
                }
                
                if (preview) {
                    preview.style.display = 'none';
                }
                
                if (placeholder) {
                    placeholder.style.display = 'flex';
                    placeholder.innerHTML = '<i class="fas fa-user"></i>';
                }
                
                if (removePhoto) {
                    removePhoto.style.display = 'none';
                }
                
                // Reset file input
                document.getElementById('foto_profil').value = '';
            }
        });

        // Klik placeholder untuk trigger file input
        document.getElementById('profilePlaceholder')?.addEventListener('click', function() {
            document.getElementById('foto_profil').click();
        });

        // Klik foto profil untuk trigger file input
        document.getElementById('profilePicture')?.addEventListener('click', function() {
            document.getElementById('foto_profil').click();
        });

        // Animasi sederhana untuk form
        document.addEventListener('DOMContentLoaded', function() {
            const formInputs = document.querySelectorAll('input');
            formInputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.style.transform = 'scale(1.02)';
                    this.style.transition = 'transform 0.2s ease';
                });
                
                input.addEventListener('blur', function() {
                    this.style.transform = 'scale(1)';
                });
            });

            // Auto-hide alerts setelah 5 detik
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => {
                        alert.remove();
                    }, 500);
                }, 5000);
            });

            // Validasi form sebelum submit
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const currentPassword = document.getElementById('current_password').value;
                const newPassword = document.getElementById('new_password').value;
                const confirmPassword = document.getElementById('confirm_password').value;
                
                // Jika ada input password baru, pastikan password saat ini juga diisi
                if (newPassword || confirmPassword) {                
                    if (!newPassword) {
                        e.preventDefault();
                        alert('Harap masukkan password baru!');
                        document.getElementById('new_password').focus();
                        return false;
                    }
                    
                    if (!confirmPassword) {
                        e.preventDefault();
                        alert('Harap konfirmasi password baru!');
                        document.getElementById('confirm_password').focus();
                        return false;
                    }
                    
                    if (newPassword !== confirmPassword) {
                        e.preventDefault();
                        alert('Konfirmasi password tidak cocok!');
                        document.getElementById('confirm_password').focus();
                        return false;
                    }
                }
            });
        });
    </script>
</body>
</html>