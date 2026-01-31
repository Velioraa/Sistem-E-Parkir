<?php
// Hanya start session jika belum ada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

// Environment configuration
$environment = 'development'; // development, staging, production

$host = 'localhost';
$dbname = 'parkir';
$username = 'root';
$password = '';

if ($environment == 'production') {
    $host = 'localhost';
    $dbname = 'parkir_prod';
    $username = 'parkir_user';
    $password = 'secure_password';
} elseif ($environment == 'staging') {
    $host = 'localhost';
    $dbname = 'parkir_staging';
    $username = 'parkir_staging';
    $password = 'staging_password';
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET time_zone = '+07:00'");
} catch(PDOException $e) {
    error_log("Koneksi database gagal: " . $e->getMessage());
    die("Koneksi database gagal. Silakan coba lagi nanti.");
}

// Constants
define('TARIF_NON_MEMBER', 3000);
define('TARIF_MEMBER', 150000);
define('ENVIRONMENT', $environment);

// Include functions dengan require_once
require_once 'auth.php';
require_once 'functions.php';

// Error reporting based on environment
if (ENVIRONMENT == 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
?>