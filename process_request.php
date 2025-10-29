<?php
session_start();
require_once 'db.php';

// Validasi & Keamanan dasar
if (!isset($_SESSION["loggedin"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php"); exit;
}

$errors = [];
$requester_id = $_SESSION['id'];
$category = $_POST['category'] ?? '';
$purpose = trim($_POST['purpose']);
$passengers_master = $_POST['passengers_master'] ?? []; 
$travel_datetimes = $_POST['travel_datetime'] ?? [];

// Validasi Server-side
if (empty($category)) $errors[] = "Kategori perjalanan wajib dipilih.";
if (empty($purpose)) $errors[] = "Deskripsi wajib diisi.";
if (empty($passengers_master[0]) || empty(trim($passengers_master[0]))) $errors[] = "Minimal harus ada satu penumpang master.";
if (empty($travel_datetimes)) $errors[] = "Minimal harus ada satu rencana perjalanan.";

if (!empty($errors)) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old_form_data'] = $_POST;
    header("Location: request_form.php"); exit;
}

$conn->begin_transaction();
try {
    // 1. Simpan data utama ke travel_requests
    $stmt_req = $conn->prepare("INSERT INTO travel_requests (requester_id, category, purpose) VALUES (?, ?, ?)");
    $stmt_req->bind_param("iss", $requester_id, $category, $purpose);
    $stmt_req->execute();
    $request_id = $conn->insert_id;
    $stmt_req->close();

    // 2. Simpan data penumpang master
    $stmt_pass_master = $conn->prepare("INSERT INTO travel_passengers (request_id, passenger_name) VALUES (?, ?)");
    $valid_passengers = []; // Simpan nama penumpang yang valid untuk digunakan di trip
    foreach ($passengers_master as $p) {
        if (!empty(trim($p))) {
            $passenger_name = trim($p);
            $valid_passengers[] = $passenger_name; // Tambahkan ke daftar valid
            $stmt_pass_master->bind_param("is", $request_id, $passenger_name);
            $stmt_pass_master->execute();
        }
    }
    $stmt_pass_master->close();

    // 3. Simpan setiap detail perjalanan DAN penumpang per perjalanan
    $stmt_trip = $conn->prepare("INSERT INTO request_trips (request_id, travel_datetime, transport_mode, pickup_point, dropoff_point, departure_airport_id, arrival_airport_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt_trip_pass = $conn->prepare("INSERT INTO trip_passengers (trip_id, passenger_name) VALUES (?, ?)");

    // Data perjalanan sekarang dikirim sebagai array asosiatif [trip_index => value]
    foreach ($travel_datetimes as $trip_index => $datetime) {
        // Ambil data untuk trip ini
        $mode = $_POST['transport_mode'][$trip_index];
        $pickup = ($mode === 'shuttle') ? trim($_POST['pickup_point'][$trip_index]) : null;
        $dropoff = ($mode === 'shuttle') ? trim($_POST['dropoff_point'][$trip_index]) : null;
        $dep_id = ($mode === 'flight') ? (int)$_POST['departure_airport_id'][$trip_index] : null;
        $arr_id = ($mode === 'flight') ? (int)$_POST['arrival_airport_id'][$trip_index] : null;
        
        // Simpan data trip
        $stmt_trip->bind_param("issssii", $request_id, $datetime, $mode, $pickup, $dropoff, $dep_id, $arr_id);
        $stmt_trip->execute();
        $trip_id = $conn->insert_id; // Dapatkan ID trip yang baru saja disimpan

        // Ambil data checkbox penumpang untuk trip ini
        $trip_passengers_data = $_POST['trip_passengers'][$trip_index] ?? [];
        
        // Simpan penumpang yang terpilih untuk trip ini
        foreach ($trip_passengers_data as $passenger_name) {
             // Pastikan nama penumpang valid (ada di daftar master)
             if (in_array($passenger_name, $valid_passengers)) {
                 $stmt_trip_pass->bind_param("is", $trip_id, $passenger_name);
                 $stmt_trip_pass->execute();
             }
        }
    }
    $stmt_trip->close();
    $stmt_trip_pass->close();

    $conn->commit();
    header("Location: dashboard.php"); exit;

} catch (Exception $e) {
    $conn->rollback();
    die("Error: " . $e->getMessage());
} finally {
    $conn->close();
}
?>