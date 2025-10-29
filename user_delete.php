<?php
session_start();
require_once 'db.php';

if ($_SESSION['role'] !== 'admin' || !isset($_GET['id'])) {
    die("Akses ditolak.");
}

$user_id = (int)$_GET['id'];

// data di tabel 'employees' akan otomatis terhapus jika data di 'users' dihapus.
$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();

header("Location: manage_users.php");
exit();
?>