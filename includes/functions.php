<?php
// Cegah deklarasi ulang class
if (!class_exists('ParkirFunctions')) {

class ParkirFunctions {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    // Generate nomor kartu member
    public function generateNomorKartu() {
        $prefix = 'MEM';
        $date = date('ymd');
        $random = mt_rand(1000, 9999);
        return $prefix . $date . $random;
    }

    // Generate kode karcis (untuk non-member)
    public function generateKodeKarcis() {
        $prefix = 'KRC';
        $date = date('ymd');
        $random = mt_rand(10000, 99999);
        return $prefix . $date . $random;
    }

    // Hitung durasi parkir (dalam jam)
    public function hitungDurasiJam($waktu_masuk, $waktu_keluar) {
        $masuk = strtotime($waktu_masuk);
        $keluar = strtotime($waktu_keluar);
        $selisih_detik = $keluar - $masuk;
        $durasi_jam = ceil($selisih_detik / 3600); // dibulatkan ke atas
        return max($durasi_jam, 1);
    }

    // Hitung total bayar berdasarkan durasi dan jenis kendaraan
    public function hitungTotalBayar($durasi_jam, $jenis_pengguna, $jenis_kendaraan = 'motor') {
        // Tarif dasar
        $tarif = 3000;
        
        $biaya_per_jam = $tarif ?? 2000;
        $total = $biaya_per_jam * $durasi_jam;

        return $total;
    }

    // Hitung kembalian
    public function hitungKembalian($uang_bayar, $total_bayar) {
        return $uang_bayar - $total_bayar;
    }

    // Format angka ke format rupiah
    public function formatRupiah($angka) {
        if ($angka === null || $angka === '') return 'Rp 0';
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }

    // Nama bulan dalam Bahasa Indonesia
    public function getBulanName($bulan) {
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
            4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September',
            10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        return $namaBulan[intval($bulan)] ?? '-';
    }
}
}

// ====== Fungsi Global (backward compatibility) ======

if (!function_exists('generateKodeKarcis')) {
    function generateKodeKarcis() {
        global $pdo;
        $func = new ParkirFunctions($pdo);
        return $func->generateKodeKarcis();
    }
}

if (!function_exists('generateNomorKartu')) {
    function generateNomorKartu() {
        global $pdo;
        $func = new ParkirFunctions($pdo);
        return $func->generateNomorKartu();
    }
}

if (!function_exists('hitungDurasiJam')) {
    function hitungDurasiJam($waktu_masuk, $waktu_keluar) {
        global $pdo;
        $func = new ParkirFunctions($pdo);
        return $func->hitungDurasiJam($waktu_masuk, $waktu_keluar);
    }
}

if (!function_exists('hitungTotalBayar')) {
    function hitungTotalBayar($durasi_jam, $jenis_pengguna, $jenis_kendaraan = 'motor') {
        global $pdo;
        $func = new ParkirFunctions($pdo);
        return $func->hitungTotalBayar($durasi_jam, $jenis_pengguna, $jenis_kendaraan);
    }
}

if (!function_exists('hitungKembalian')) {
    function hitungKembalian($uang_bayar, $total_bayar) {
        global $pdo;
        $func = new ParkirFunctions($pdo);
        return $func->hitungKembalian($uang_bayar, $total_bayar);
    }
}

if (!function_exists('formatRupiah')) {
    function formatRupiah($angka) {
        global $pdo;
        $func = new ParkirFunctions($pdo);
        return $func->formatRupiah($angka);
    }
}

if (!function_exists('getBulanName')) {
    function getBulanName($bulan) {
        global $pdo;
        $func = new ParkirFunctions($pdo);
        return $func->getBulanName($bulan);
    }
}
?>
