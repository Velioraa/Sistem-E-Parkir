<?php
if (!isset($_SESSION)) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem e-Parkir</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>Sistem e-Parkir</h1>
            <div class="user-info">
                <?php if (isset($_SESSION['nama'])): ?>
                    <span>Halo, <?php echo $_SESSION['nama']; ?></span>
                    <span class="role-badge"><?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'])); ?></span>
                    <a href="../logout.php" class="btn btn-danger">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="container">