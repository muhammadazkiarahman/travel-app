<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="main-header">
        <div class="header-content">
            <h1>Employee Request</h1>
            <div class="user-info">
                <span>Halo, <strong><?= htmlspecialchars($_SESSION["nama_lengkap"]); ?></strong> (<?= ucfirst(htmlspecialchars($_SESSION["role"])); ?>)</span>
                <!-- // Modul Admin -->
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <div class="admin-nav">
                    <button id="hamburgerBtn" class="hamburger-btn">
                        <span class="line"></span>
                        <span class="line"></span>
                        <span class="line"></span>
                    </button>
                    <div id="adminDropdown" class="dropdown-content">
                        <a href="manage_users.php">👤    Manajemen Pengguna</a>
                        <a href="manage_airports.php">✈️ Manajemen Bandara</a>
                        <a href="logout.php" class="logout-link">Logout</a>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php 
                if ($_SESSION['role'] !== 'admin'): 
                ?>
                <a href="logout.php" class="logout-btn">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <main class="main-container">