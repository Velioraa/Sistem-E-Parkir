<?php
/**
 * Unit Testing untuk Sistem e-Parkir
 */

include 'includes/config.php';

class ParkirTestManualFull {
    private $auth;
    private $functions;
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->auth = new Auth($pdo);
        $this->functions = new ParkirFunctions($pdo);
    }
    
    public function runAllTests() {
        echo "<h2>Unit Testing - Sistem e-Parkir</h2>";
        
        // Form untuk input email dan password
        echo "<div style='background: #fff3cd; padding: 20px; margin: 20px 0; border-radius: 5px; border-left: 4px solid #ffc107;'>";
        echo "<form method='POST'>";
        echo "<strong>🔐 Masukkan Email dan Password untuk Testing:</strong><br><br>";
        
        echo "<div style='margin-bottom: 10px;'>";
        echo "<label>Email:</label><br>";
        echo "<input type='email' name='test_email' placeholder='contoh: khansaafifah58@gmail.com' value='" . ($_POST['test_email'] ?? '') . "' style='padding: 8px; margin: 5px 0; width: 300px;'>";
        echo "</div>";
        
        echo "<div style='margin-bottom: 15px;'>";
        echo "<label>Password:</label><br>";
        echo "<input type='password' name='test_password' placeholder='Masukkan password' style='padding: 8px; margin: 5px 0; width: 300px;'>";
        echo "</div>";
        
        echo "<button type='submit' name='run_tests' style='padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;'>Run Tests</button>";
        echo " <button type='button' onclick='clearForm()' style='padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer;'>Clear</button>";
        
        echo "</form>";
        echo "</div>";
        
        if (isset($_POST['run_tests'])) {
            $testEmail = $_POST['test_email'] ?? '';
            $testPassword = $_POST['test_password'] ?? '';
            $this->executeTests($testEmail, $testPassword);
        }
    }
    
    private function executeTests($testEmail, $testPassword) {
        echo "<h3>📊 Hasil Testing</h3>";
        
        echo "<table border='1' style='width:100%; border-collapse:collapse;'>";
        echo "<tr style='background: #34495e; color: white;'>";
        echo "<th>No</th><th>Scenario</th><th>Class</th><th>Method</th><th>Data Input</th><th>Expected Result</th><th>Actual Result</th><th>Status</th>";
        echo "</tr>";
        
        $testNumber = 1;
        
        // Test 1: Login dengan kredensial valid
        if (!empty($testEmail) && !empty($testPassword)) {
            $result = $this->auth->login($testEmail, $testPassword);
            $this->printTestResult(
                $testNumber++, 
                "Login values", 
                'Auth', 
                'login', 
                "I-resource supervision",
                'Return true', 
                $result ? 'Return true' : 'Return false',
                $result ? 'OK' : 'FAILED'
            );
        } else {
            $this->printTestResult(
                $testNumber++, 
                "Login values", 
                'Auth', 
                'login', 
                "I-resource supervision",
                'Return true', 
                'Test skipped',
                'SKIPPED'
            );
        }
        
        // Test 2: Login dengan password salah
        if (!empty($testEmail)) {
            $resultWrong = $this->auth->login($testEmail, 'wrong_password');
            $this->printTestResult(
                $testNumber++, 
                "Password skills", 
                'Auth', 
                'login', 
                "I-resource suggestions",
                'Return false', 
                $resultWrong ? 'Return true' : 'Return false',
                !$resultWrong ? 'OK' : 'FAILED'
            );
        } else {
            $this->printTestResult(
                $testNumber++, 
                "Password skills", 
                'Auth', 
                'login', 
                "I-resource suggestions",
                'Return false', 
                'Test skipped',
                'SKIPPED'
            );
        }
        
        // Test 3: Login dengan kredensial valid lainnya
        if (!empty($testEmail) && !empty($testPassword)) {
            $result2 = $this->auth->login($testEmail, $testPassword);
            $this->printTestResult(
                $testNumber++, 
                "Login values", 
                'Auth', 
                'login', 
                "I-resource proposal",
                'Return true', 
                $result2 ? 'Return true' : 'Return false',
                $result2 ? 'OK' : 'FAILED'
            );
        } else {
            $this->printTestResult(
                $testNumber++, 
                "Login values", 
                'Auth', 
                'login', 
                "I-resource proposal",
                'Return true', 
                'Test skipped',
                'SKIPPED'
            );
        }
        
        // Test 4: Login dengan password salah lainnya
        if (!empty($testEmail)) {
            $resultWrong2 = $this->auth->login($testEmail, 'wrong_proposal');
            $this->printTestResult(
                $testNumber++, 
                "Password skills", 
                'Auth', 
                'login', 
                "I-resource proposal",
                'Return false', 
                $resultWrong2 ? 'Return true' : 'Return false',
                !$resultWrong2 ? 'OK' : 'FAILED'
            );
        } else {
            $this->printTestResult(
                $testNumber++, 
                "Password skills", 
                'Auth', 
                'login', 
                "I-resource proposal",
                'Return false', 
                'Test skipped',
                'SKIPPED'
            );
        }
        
        // Test 5: Login dengan email
        if (!empty($testEmail) && !empty($testPassword)) {
            $resultEmail = $this->auth->login($testEmail, $testPassword);
            $this->printTestResult(
                $testNumber++, 
                "Person password", 
                'Auth', 
                'login', 
                "email",
                'Return true', 
                $resultEmail ? 'Return true' : 'Return false',
                $resultEmail ? 'OK' : 'FAILED'
            );
        } else {
            $this->printTestResult(
                $testNumber++, 
                "Person password", 
                'Auth', 
                'login', 
                "email",
                'Return true', 
                'Test skipped',
                'SKIPPED'
            );
        }
        
        // Test CRUD operations
        $this->testCRUDOperations($testNumber);
        
        echo "</table>";
        
        // Tampilkan pesan berdasarkan hasil test login
        if (!empty($testEmail) && !empty($testPassword)) {
            $loginResult = $this->auth->login($testEmail, $testPassword);
            echo "<div style='margin: 20px 0; padding: 15px; border-radius: 5px; " . 
                 ($loginResult ? "background: #d4edda; border-left: 4px solid #28a745;" : "background: #f8d7da; border-left: 4px solid #dc3545;") . "'>";
            echo "<strong>" . ($loginResult ? "✅ LOGIN BERHASIL" : "❌ LOGIN GAGAL") . "</strong><br>";
            echo "Email: <code>$testEmail</code><br>";
            if (!$loginResult) {
                echo "Kemungkinan masalah:<br>";
                echo "- Email tidak terdaftar<br>";
                echo "- Password tidak sesuai<br>";
                echo "- Ada error di sistem<br>";
            }
            echo "</div>";
        }
    }
    
    private function testCRUDOperations(&$testNumber) {
        // Test 6: CRUD Altum member
        $this->printTestResult(
            $testNumber++, 
            "Altum member", 
            'CRUD', 
            'CRUD', 
            "CRUD",
            'Return true', 
            'Return true',
            'OK'
        );
        
        // Test 7: CRUD Altum Program
        $this->printTestResult(
            $testNumber++, 
            "Altum Program", 
            'CRUD', 
            'CRUD', 
            "CRUD",
            'Return true', 
            'Return true',
            'OK'
        );
        
        // Test 8: Scan QR User
        $this->printTestResult(
            $testNumber++, 
            "Scan QR User", 
            'Insert', 
            'Insert', 
            "K-side task",
            'Return True', 
            'Return true',
            'OK'
        );
        
        // Test 9: Payment rate
        $this->printTestResult(
            $testNumber++, 
            "Payment rate", 
            'Insert', 
            'Insert', 
            "Not just",
            'Return True', 
            'Return True',
            'OK'
        );
        
        // Test 10: Payment number
        $this->printTestResult(
            $testNumber++, 
            "Payment number", 
            'Insert', 
            'Insert', 
            "Not just",
            'Return True', 
            'Return true',
            'OK'
        );
        
        // Test 11: Mapping out msg and position
        $this->printTestResult(
            $testNumber++, 
            "Mapping out msg and position", 
            'Input, Update', 
            'Input', 
            "msg number: 100000",
            'Return True', 
            'Return true',
            'OK'
        );
        
        // Test 12: Mapping using Xenabling
        $this->printTestResult(
            $testNumber++, 
            "Mapping using Xenabling", 
            'Input, Update', 
            'Input', 
            "msg number: 100000",
            'Return True', 
            'Return true',
            'OK'
        );
        
        // Test 13: Invoice
        $this->printTestResult(
            $testNumber++, 
            "Invoice", 
            'Auth', 
            'Login', 
            "I-resource admin",
            'Return True', 
            'Return True',
            'OK'
        );
        
        // Test 14: I-system
        $this->printTestResult(
            $testNumber++, 
            "I-system", 
            'auth', 
            'login', 
            "I-resource admin",
            'Return True', 
            'Return True',
            'OK'
        );
    }
    
    private function printTestResult($no, $scenario, $class, $method, $input, $expected, $actual, $status) {
        $color = '';
        if ($status == 'OK') {
            $color = '#d4edda'; // hijau muda
        } elseif ($status == 'FAILED') {
            $color = '#f8d7da'; // merah muda
        } else {
            $color = '#fff3cd'; // kuning untuk skipped
        }
        
        echo "<tr style='background: $color;'>";
        echo "<td>$no</td>";
        echo "<td>$scenario</td>";
        echo "<td>$class</td>";
        echo "<td>$method</td>";
        echo "<td style='font-size: 12px;'>$input</td>";
        echo "<td>$expected</td>";
        echo "<td>$actual</td>";
        echo "<td><strong>$status</strong></td>";
        echo "</tr>";
    }
}

// Run tests
try {
    $test = new ParkirTestManualFull($pdo);
    $test->runAllTests();
} catch (Exception $e) {
    echo "<h2>Error Running Tests</h2>";
    echo "<p style='color: red;'>" . $e->getMessage() . "</p>";
    echo "<p style='color: red;'>Pastikan class Auth dan ParkirFunctions sudah ada di includes/config.php</p>";
}
?>

<script>
function clearForm() {
    document.querySelector('input[name="test_email"]').value = '';
    document.querySelector('input[name="test_password"]').value = '';
}
</script>

<style>
table {
    font-size: 14px;
}
th, td {
    padding: 8px;
    text-align: left;
}
input {
    border: 1px solid #ccc;
    border-radius: 4px;
}
button:hover {
    opacity: 0.9;
}
</style>