<?php
// Hanya start session jika belum ada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Pastikan path vendor sesuai dengan struktur project Anda
require_once __DIR__ . '/../vendor/autoload.php';

class Auth {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Kirim OTP untuk reset password dengan email sebenarnya
     */
    public function sendResetOTP($email, $otp) {
        try {
            // Cek apakah email terdaftar
            if (!$this->isEmailRegistered($email)) {
                error_log("Email tidak terdaftar: " . $email);
                return false;
            }

            // Ambil nama user
            $stmt = $this->pdo->prepare("SELECT nama FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                error_log("User tidak ditemukan untuk email: " . $email);
                return false;
            }

            // Kirim email menggunakan PHPMailer
            return $this->sendEmail($email, $user['nama'], $otp);

        } catch (Exception $e) {
            error_log("Error sending OTP: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Kirim email menggunakan PHPMailer dengan Gmail SMTP
     */
    private function sendEmail($email, $name, $otp) {
        $mail = new PHPMailer(true);
        
        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'smknhumas1@gmail.com'; 
            $mail->Password = 'uywz wjnk qpfc nkxs'; 
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            
            // Debug settings (ubah ke 0 untuk production)
            $mail->SMTPDebug = 2; // Untuk troubleshooting
            $mail->Debugoutput = function($str, $level) {
                error_log("PHPMailer: $str");
            };

            // Recipients
            $mail->setFrom('smknhumas1@gmail.com', 'Sistem e-Parkir');
            $mail->addAddress($email, $name);
            $mail->addReplyTo('smknhumas1@gmail.com', 'Sistem e-Parkir');

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Kode OTP Reset Password - Sistem e-Parkir';
            $mail->Body = $this->getEmailTemplate($name, $otp);
            $mail->AltBody = $this->getPlainTextTemplate($name, $otp);

            // Kirim email
            $mail->send();
            error_log("Email berhasil dikirim ke: " . $email);
            return true;

        } catch (Exception $e) {
            error_log("Gagal mengirim email ke " . $email . ": " . $mail->ErrorInfo);
            return false;
        }
    }

    /**
     * Template email HTML
     */
    private function getEmailTemplate($name, $otp) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { 
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
                    margin: 0; 
                    padding: 0; 
                    background: #f4f4f4; 
                }
                .container { 
                    max-width: 600px; 
                    margin: 0 auto; 
                    background: white; 
                    border-radius: 10px;
                    overflow: hidden;
                    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                }
                .header { 
                    background: linear-gradient(135deg, #3498db, #2980b9); 
                    padding: 30px; 
                    text-align: center; 
                    color: white; 
                }
                .header h1 { 
                    margin: 0; 
                    font-size: 28px;
                }
                .content { 
                    padding: 30px; 
                }
                .otp-box { 
                    background: #f8f9fa; 
                    border: 2px dashed #3498db; 
                    border-radius: 10px; 
                    padding: 25px; 
                    text-align: center; 
                    margin: 25px 0; 
                }
                .otp-code { 
                    font-size: 42px; 
                    font-weight: bold; 
                    color: #3498db; 
                    letter-spacing: 8px;
                    font-family: 'Courier New', monospace;
                }
                .footer { 
                    background: #34495e; 
                    padding: 20px; 
                    text-align: center; 
                    color: white; 
                    font-size: 12px; 
                }
                .warning { 
                    background: #fff3cd; 
                    border: 1px solid #ffeaa7; 
                    border-radius: 8px; 
                    padding: 15px; 
                    margin: 20px 0; 
                    font-size: 14px;
                }
                .info-box {
                    background: #d1ecf1;
                    border: 1px solid #bee5eb;
                    border-radius: 8px;
                    padding: 15px;
                    margin: 15px 0;
                }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🅿️ Sistem e-Parkir</h1>
                    <p>Reset Password</p>
                </div>
                <div class='content'>
                    <h2>Halo, {$name}!</h2>
                    <p>Anda telah meminta reset password untuk akun Sistem e-Parkir.</p>
                    
                    <div class='info-box'>
                        <p><strong>Gunakan kode OTP berikut untuk melanjutkan proses reset password:</strong></p>
                    </div>
                    
                    <div class='otp-box'>
                        <div class='otp-code'>{$otp}</div>
                    </div>
                    
                    <div class='warning'>
                        <strong>🛡️ Keamanan & Informasi Penting:</strong><br><br>
                        • Kode OTP berlaku selama <strong>5 menit</strong><br>
                        • Jangan berikan kode ini kepada siapapun<br>
                        • Kode ini hanya untuk reset password akun e-Parkir<br>
                        • Jika Anda tidak meminta reset password, abaikan email ini
                    </div>
                    
                    <p>Jika Anda mengalami kesulitan atau tidak meminta reset password, 
                    segera hubungi administrator sistem.</p>
                    
                    <p>Salam,<br><strong>Tim Sistem e-Parkir</strong></p>
                </div>
                <div class='footer'>
                    <p>© " . date('Y') . " Sistem e-Parkir. Email ini dikirim secara otomatis.</p>
                    <p>Jangan balas email ini.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    /**
     * Template email plain text
     */
    private function getPlainTextTemplate($name, $otp) {
        return "
SISTEM E-PARKIR - RESET PASSWORD
=================================

Halo {$name},

Anda telah meminta reset password untuk akun Sistem e-Parkir.

KODE OTP ANDA: {$otp}

Kode OTP ini berlaku selama 5 menit.

🔒 KEAMANAN PENTING:
- Jangan berikan kode ini kepada siapapun
- Kode ini hanya untuk reset password akun e-Parkir  
- Jika Anda tidak meminta reset password, abaikan email ini

Jika Anda mengalami kesulitan atau tidak meminta reset password,
segera hubungi administrator sistem.

Salam,
Tim Sistem e-Parkir

=================================
© " . date('Y') . " Sistem e-Parkir
Email ini dikirim secara otomatis. Jangan balas email ini.
        ";
    }

    /**
     * Cek apakah email terdaftar di database
     */
    public function isEmailRegistered($email) {
        try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $result = $stmt->fetch();
            return $result['count'] > 0;
        } catch (PDOException $e) {
            error_log("Email check error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Reset password user
     */
    public function resetPassword($email, $newPassword) {
        try {
            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
            $result = $stmt->execute([$hashed, $email]);
            return $result;
        } catch (PDOException $e) {
            error_log("Reset password error: " . $e->getMessage());
            return false;
        }
    }

    // ... (fungsi lainnya tetap sama)

    /**
     * Login user dengan email dan password
     */
    public function login($email, $password) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id_user'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['logged_in'] = true;
                return $user;
            }
            return false;
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Cek apakah user sudah login
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && $_SESSION['logged_in'] === true;
    }
}
?>