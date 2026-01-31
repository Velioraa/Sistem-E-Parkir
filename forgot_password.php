<?php
session_start();

// Include file dengan require_once untuk menghindari duplicate inclusion
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth = new Auth($pdo);

// Check if already logged in
if ($auth->isLoggedIn()) {
    header('Location: dashboard/index.php');
    exit();
}

// Step 1: Kirim kode OTP ke email user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_code'])) {
    $email = trim($_POST['email']);

    // Validasi format email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Format email tidak valid';
    } else {
        // Generate kode OTP
        $otp = rand(100000, 999999);

        // Untuk development: langsung simpan OTP tanpa kirim email
        $_SESSION['reset_email'] = $email;
        $_SESSION['otp'] = $otp;
        $_SESSION['otp_time'] = time();
        $_SESSION['reset_step'] = 2;
        $_SESSION['success'] = 'Kode OTP: ' . $otp . ' (Development Mode)';
        
        // Optional: Coba kirim email, tapi tidak mandatory
        $emailSent = $auth->sendResetOTP($email, $otp);
        if ($emailSent) {
            $_SESSION['success'] = 'Kode OTP sudah dikirim ke email';
        }
    }
}

// Step 2: Verifikasi kode OTP
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify_code'])) {
    $otp_input = trim($_POST['otp']);
    $current_time = time();

    if (isset($_SESSION['otp']) && isset($_SESSION['otp_time']) && $current_time - $_SESSION['otp_time'] <= 300) {
        if ($_SESSION['otp'] == $otp_input) {
            $_SESSION['reset_step'] = 3; // lanjut ke reset password
            $_SESSION['success'] = 'Kode OTP berhasil diverifikasi';
        } else {
            $_SESSION['error'] = 'Kode OTP salah';
        }
    } else {
        $_SESSION['error'] = 'Kode OTP sudah kadaluarsa';
        session_unset();
        session_destroy();
    }
}

// Step 3: Reset Password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    $email = $_SESSION['reset_email'] ?? '';

    if (!empty($email)) {

        if ($new_password === $confirm_password) {

            // Password tidak boleh kosong
            if (strlen($new_password) < 1) {
                $_SESSION['error'] = "Password tidak boleh kosong";
            } else {

                if ($auth->resetPassword($email, $new_password)) {
                    session_unset();
                    session_destroy();
                    session_start();
                    $_SESSION['success'] = 'Password berhasil diubah';
                    header('Location: login.php');
                    exit;
                } else {
                    $_SESSION['error'] = 'Gagal mengubah password';
                }

            }

        } else {
            $_SESSION['error'] = 'Password baru dan konfirmasi tidak cocok';
        }

    } else {
        $_SESSION['error'] = 'Terjadi kesalahan. Silakan ulangi proses forgot password.';
    }
}


// Tampilkan pesan error/success
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success']);
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Sistem e-Parkir</title>
    <link rel="stylesheet" href="assets/css/style.css">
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

        .forgot-container {
            width: 100%;
            max-width: 450px;
        }

        .forgot-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            text-align: center;
        }

        .forgot-card h2 {
            color: #2c3e50;
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
        }

        .logo {
            font-size: 3rem;
            color: #3498db;
            margin-bottom: 1rem;
        }

        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 14px;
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

        .form-group {
            margin-bottom: 1rem;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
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
            transition: all 0.3s ease;
            font-weight: 600;
            width: 100%;
            margin-top: 10px;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        .back-link {
            font-size: 0.9rem;
            color: #3498db;
            text-align: center;
            margin-top: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
        }

        .back-link:hover {
            color: #2980b9;
        }

        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
            align-items: center;
        }
        
        .step {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #ddd;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 5px;
            font-weight: bold;
            font-size: 14px;
        }
        
        .step.active {
            background: #3498db;
            color: white;
        }
        
        .step.completed {
            background: #27ae60;
            color: white;
        }
        
        .step-line {
            flex: 1;
            height: 3px;
            background: #ddd;
            margin: 0 5px;
            max-width: 50px;
        }
        
        .step-line.completed {
            background: #27ae60;
        }

        .form-step {
            display: none;
        }
        
        .form-step.active {
            display: block;
        }

        .form-text {
            font-size: 0.75rem;
            color: #666;
            margin-top: 5px;
        }

        .timer {
            color: #e74c3c;
            font-weight: bold;
            margin: 10px 0;
            font-size: 14px;
            text-align: center;
        }

        .resend-otp {
            margin-top: 15px;
            text-align: center;
        }

        .btn-link {
            background: none;
            border: none;
            color: #3498db;
            text-decoration: underline;
            cursor: pointer;
            padding: 0;
            font-size: 14px;
        }

        .btn-link:hover {
            color: #2980b9;
        }

        @media (max-width: 480px) {
            .forgot-container {
                padding: 10px;
            }
            
            .forgot-card {
                padding: 1.5rem;
            }
            
            .step-indicator {
                margin-bottom: 15px;
            }
            
            .step {
                width: 30px;
                height: 30px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="forgot-container">
        <div class="forgot-card">
            <div class="logo">
                <i class="fas fa-key"></i>
            </div>
            <h2>Reset Password</h2>
            
            <!-- Alert Messages -->
            <?php if ($success): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Step Indicator -->
            <div class="step-indicator">
                <div class="step <?php echo (!isset($_SESSION['reset_step']) || $_SESSION['reset_step'] == 1) ? 'active' : ''; ?>">1</div>
                <div class="step-line <?php echo (isset($_SESSION['reset_step']) && $_SESSION['reset_step'] >= 2) ? 'completed' : ''; ?>"></div>
                <div class="step <?php echo (isset($_SESSION['reset_step']) && $_SESSION['reset_step'] == 2) ? 'active' : ((isset($_SESSION['reset_step']) && $_SESSION['reset_step'] >= 2) ? 'completed' : ''); ?>">2</div>
                <div class="step-line <?php echo (isset($_SESSION['reset_step']) && $_SESSION['reset_step'] >= 3) ? 'completed' : ''; ?>"></div>
                <div class="step <?php echo (isset($_SESSION['reset_step']) && $_SESSION['reset_step'] == 3) ? 'active' : ''; ?>">3</div>
            </div>
            
            <!-- Step 1: Request OTP -->
            <form method="POST" class="form-step <?php echo (!isset($_SESSION['reset_step']) || $_SESSION['reset_step'] == 1) ? 'active' : ''; ?>" id="step1">
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email:</label>
                    <input type="email" name="email" value="<?php echo $_SESSION['reset_email'] ?? ''; ?>" required placeholder="Masukkan email terdaftar">
                    <div class="form-text">Kami akan mengirim kode OTP ke email ini</div>
                </div>
                <button type="submit" name="send_code" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> Kirim Kode OTP
                </button>
                <div class="back-login">
                    <a href="login.php" class="back-link">
                        <i class="fas fa-arrow-left"></i> Kembali ke Login
                    </a>
                </div>
            </form>
            
            <!-- Step 2: Verify OTP -->
            <form method="POST" class="form-step <?php echo (isset($_SESSION['reset_step']) && $_SESSION['reset_step'] == 2) ? 'active' : ''; ?>" id="step2">
                <div class="form-group">
                    <label><i class="fas fa-shield-alt"></i> Kode OTP:</label>
                    <input type="text" name="otp" maxlength="6" pattern="[0-9]{6}" placeholder="123456" required>
                    <div class="form-text">Kode OTP 6 digit telah dikirim ke email Anda</div>
                </div>
                <div id="otpTimer" class="timer"></div>
                <button type="submit" name="verify_code" class="btn btn-primary">
                    <i class="fas fa-check-circle"></i> Verifikasi OTP
                </button>
                <div class="resend-otp">
                    <button type="button" class="btn-link" onclick="resendOTP()">
                        <i class="fas fa-redo"></i> Kirim Ulang OTP
                    </button>
                </div>
            </form>
            
            <!-- Step 3: New Password -->
            <form method="POST" class="form-step <?php echo (isset($_SESSION['reset_step']) && $_SESSION['reset_step'] == 3) ? 'active' : ''; ?>" id="step3">
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Password Baru:</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Konfirmasi Password:</label>
                    <input type="password" name="confirm_password" required>
                    <div class="form-text">Pastikan password baru dan konfirmasi sama</div>
                </div>
                <button type="submit" name="reset_password" class="btn btn-primary">
                    <i class="fas fa-sync-alt"></i> Reset Password
                </button>
                <div class="back-login">
                    <a href="login.php" class="back-link">
                        <i class="fas fa-arrow-left"></i> Kembali ke Login
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function resendOTP() {
            // Trigger form submit untuk request OTP lagi
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            const emailInput = document.createElement('input');
            emailInput.name = 'email';
            emailInput.value = '<?php echo $_SESSION['reset_email'] ?? ''; ?>';
            
            const submitInput = document.createElement('input');
            submitInput.name = 'send_code';
            submitInput.value = '1';
            
            form.appendChild(emailInput);
            form.appendChild(submitInput);
            document.body.appendChild(form);
            form.submit();
        }

        // Timer untuk OTP
        <?php if (isset($_SESSION['reset_step']) && $_SESSION['reset_step'] == 2 && isset($_SESSION['otp_time'])): ?>
        function startOTPTimer() {
            const expiryTime = <?php echo $_SESSION['otp_time'] + 300; ?>; // 5 menit
            
            const timer = setInterval(function() {
                const now = Math.floor(Date.now() / 1000);
                const distance = expiryTime - now;
                
                if (distance < 0) {
                    clearInterval(timer);
                    document.getElementById('otpTimer').innerHTML = "❌ Kode OTP telah kedaluwarsa!";
                    document.querySelector('button[name="verify_code"]').disabled = true;
                } else {
                    const minutes = Math.floor(distance / 60);
                    const seconds = distance % 60;
                    document.getElementById('otpTimer').innerHTML = `⏰ Kode OTP berlaku: ${minutes}:${seconds.toString().padStart(2, '0')}`;
                }
            }, 1000);
        }
        document.addEventListener('DOMContentLoaded', startOTPTimer);
        <?php endif; ?>

        // Auto-focus OTP input di step 2
        document.addEventListener('DOMContentLoaded', function() {
            const otpInput = document.querySelector('input[name="otp"]');
            if (otpInput && otpInput.closest('.form-step.active')) {
                otpInput.focus();
            }
        });
    </script>
</body>
</html>