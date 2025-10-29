<?php 
session_start();
require_once 'db.php';

if ($_SESSION['role'] !== 'admin') {
    die("Akses ditolak.");
}

// Ambil aksi dari POST (untuk tambah/edit) atau GET (untuk hapus)
$action = $_POST['action'] ?? $_GET['action'];

switch ($action) {
    case 'add':
        $stmt = $conn->prepare("INSERT INTO airports (airport_name, airport_code, city) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $_POST['airport_name'], $_POST['airport_code'], $_POST['city']);
        $stmt->execute();
        break;

    case 'edit':
        $stmt = $conn->prepare("UPDATE airports SET airport_name = ?, airport_code = ?, city = ? WHERE id = ?");
        $stmt->bind_param("sssi", $_POST['airport_name'], $_POST['airport_code'], $_POST['city'], $_POST['id']);
        $stmt->execute();
        break;
        
    case 'delete':
        $stmt = $conn->prepare("DELETE FROM airports WHERE id = ?");
        $stmt->bind_param("i", $_GET['id']);
        $stmt->execute();
        break;
}

header("Location: manage_airports.php");
exit();
?>