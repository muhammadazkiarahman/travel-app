<?php
session_start();
require_once 'db.php';

// Pastikan yang mengakses adalah PIC dan sudah login
if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'pic') {
    header("location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['request_id']) && isset($_POST['action'])) {
    $request_id = (int)$_POST['request_id'];
    $action = $_POST['action'];
    $pic_id = $_SESSION['id'];
    $rejection_note = NULL;
    
    $allowed_actions = ['approved', 'rejected'];
    if (!in_array($action, $allowed_actions)) {
        die("Aksi tidak valid.");
    }

    // Jika ditolak, ambil catatannya dan validasi
    if ($action === 'rejected') {
        if (empty(trim($_POST['rejection_note']))) {
            // Redirect kembali ke detail dengan pesan error
            header("location: detail_request.php?id=" . $request_id . "&error=note_required");
            exit;
        }
        $rejection_note = trim($_POST['rejection_note']);
    }

    $sql = "UPDATE travel_requests SET status = ?, pic_id = ?, action_timestamp = NOW(), rejection_note = ? WHERE id = ? AND status = 'pending'";

    if ($stmt = $conn->prepare($sql)) {
        // 's' untuk status, 'i' untuk pic_id, 's' untuk note, 'i' untuk request_id
        $stmt->bind_param("sisi", $action, $pic_id, $rejection_note, $request_id);
        $stmt->execute();
        $stmt->close();
    }
    $conn->close();
}

// Redirect ke dashboard setelah aksi berhasil
header("location: dashboard.php");
exit();
?>