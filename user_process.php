<?php
session_start();
require_once 'db.php';

if ($_SESSION['role'] !== 'admin' || !isset($_POST['submit'])) {
    die("Akses ditolak.");
}

// Ambil data dari form
$user_id = $_POST['user_id'] ?? null;
$username = $_POST['username'];
$password = $_POST['password'];
$role = $_POST['role'];
$nama_lengkap = $_POST['nama_lengkap'];
$jabatan = $_POST['jabatan'];
$department = $_POST['department'];

$conn->begin_transaction();

try {
    if ($user_id) { // Proses Edit
        // Update tabel users
        $stmt_user = $conn->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?");
        $stmt_user->bind_param("ssi", $username, $role, $user_id);
        $stmt_user->execute();

        // Update password jika diisi
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt_pass = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt_pass->bind_param("si", $hashed_password, $user_id);
            $stmt_pass->execute();
        }

        // Update tabel employees
        $stmt_emp = $conn->prepare("UPDATE employees SET nama_lengkap = ?, jabatan = ?, department = ? WHERE user_id = ?");
        $stmt_emp->bind_param("sssi", $nama_lengkap, $jabatan, $department, $user_id);
        $stmt_emp->execute();

    } else { // Proses Tambah Baru
        // Insert ke tabel users
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt_user = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt_user->bind_param("sss", $username, $hashed_password, $role);
        $stmt_user->execute();
        $new_user_id = $conn->insert_id;

        // Insert ke tabel employees
        $stmt_emp = $conn->prepare("INSERT INTO employees (user_id, nama_lengkap, jabatan, department) VALUES (?, ?, ?, ?)");
        $stmt_emp->bind_param("isss", $new_user_id, $nama_lengkap, $jabatan, $department);
        $stmt_emp->execute();
    }

    $conn->commit();
    header("Location: manage_users.php");

} catch (mysqli_sql_exception $exception) {
    $conn->rollback();
    die("Error: " . $exception->getMessage());
}
?>