<?php
require_once 'templates/header.php';
require_once 'db.php';

// Validasi ID dari URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Request tidak valid.");
}
$request_id = (int)$_GET['id'];
$current_user_id = $_SESSION['id'];
$current_user_role = $_SESSION['role'];

// --- 1. AMBIL DATA UTAMA PERMINTAAN ---
$sql_main = "
    SELECT 
        tr.*,
        req_emp.nama_lengkap as requester_name,
        req_emp.jabatan as requester_jabatan,
        req_emp.department as requester_department,
        pic_emp.nama_lengkap as pic_name
    FROM travel_requests tr
    JOIN employees req_emp ON tr.requester_id = req_emp.user_id
    LEFT JOIN employees pic_emp ON tr.pic_id = pic_emp.user_id
    WHERE tr.id = ?
";
$stmt_main = $conn->prepare($sql_main);
$stmt_main->bind_param("i", $request_id);
$stmt_main->execute();
$result_main = $stmt_main->get_result();

if ($result_main->num_rows === 0) {
    die("Request tidak ditemukan.");
}
$request = $result_main->fetch_assoc();

// Karyawan hanya bisa melihat request miliknya sendiri
if ($current_user_role === 'karyawan' && $request['requester_id'] !== $current_user_id) {
    die("Anda tidak memiliki izin untuk melihat permintaan ini.");
}

// --- 2. AMBIL DATA PENUMPANG ---
$passengers = [];
$stmt_passengers = $conn->prepare("SELECT passenger_name FROM travel_passengers WHERE request_id = ?");
$stmt_passengers->bind_param("i", $request_id);
$stmt_passengers->execute();
$result_passengers = $stmt_passengers->get_result();
while($p = $result_passengers->fetch_assoc()) {
    $passengers[] = $p;
}

// --- 3. AMBIL DATA SEMUA PERJALANAN (TRIPS) ---
$trips = [];
$sql_trips = "
    SELECT 
        rt.*,
        dep.airport_name as departure_airport_name,
        arr.airport_name as arrival_airport_name
    FROM request_trips rt
    LEFT JOIN airports dep ON rt.departure_airport_id = dep.id
    LEFT JOIN airports arr ON rt.arrival_airport_id = arr.id
    WHERE rt.request_id = ? ORDER BY rt.travel_datetime ASC
";
$stmt_trips = $conn->prepare($sql_trips);
$stmt_trips->bind_param("i", $request_id);
$stmt_trips->execute();
$result_trips = $stmt_trips->get_result();
while($t = $result_trips->fetch_assoc()) {
    $trips[] = $t;
}

?>
<title>Detail Permintaan #<?= $request_id ?></title>

<div class="container">
    <a href="dashboard.php" class="back-link">&larr; Kembali ke Dashboard</a>
    <div class="detail-container">
        <div class="detail-header">
            <h3>Detail Permintaan (ID: TRV-<?= str_pad($request['id'], 4, '0', STR_PAD_LEFT) ?>)</h3>
            <span class="status status-<?= htmlspecialchars($request['status']) ?>"><?= ucfirst($request['status']) ?></span>
        </div>

        <div class="detail-grid detail-grid-3-col">
            <div class="detail-item"><strong>Requester</strong><span><?= htmlspecialchars($request['requester_name']) ?></span></div>
            <div class="detail-item"><strong>Jabatan</strong><span><?= htmlspecialchars($request['requester_jabatan'] ?? '-') ?></span></div>
            <div class="detail-item"><strong>Departemen</strong><span><?= htmlspecialchars($request['requester_department'] ?? '-') ?></span></div>
            <div class="detail-item"><strong>Kategori</strong><span><?= ucfirst(htmlspecialchars($request['category'])) ?></span></div>
            <div class="detail-item" style="grid-column: span 2;"><strong>Request Time</strong><span><?= date('d M Y, H:i', strtotime($request['created_at'])) ?></span></div>
        </div>
        <div class="detail-item full-width">
            <strong>Purpose</strong>
            <p><?= nl2br(htmlspecialchars($request['purpose'])) ?></p>
        </div>

        <hr>

        <h4>Trip Plan</h4>
        <?php if (count($trips) > 0): $trip_count = 1; ?>
            <?php foreach ($trips as $trip): ?>
                <div class="dynamic-form-section">
                    <h5>Perjalanan #<?= $trip_count++ ?></h5>
                    <div class="detail-grid">
                        <div class="detail-item"><strong>Date & Time</strong><span><?= date('d M Y, H:i', strtotime($trip['travel_datetime'])) ?></span></div>
                        <div class="detail-item"><strong>Sarana Transportasi</strong><span><?= ucfirst(htmlspecialchars($trip['transport_mode'])) ?></span></div>
                    </div>
                    <?php if ($trip['transport_mode'] === 'shuttle'): ?>
                        <div class="detail-grid">
                            <div class="detail-item"><strong>Pick up point</strong><span><?= htmlspecialchars($trip['pickup_point']) ?></span></div>
                            <div class="detail-item"><strong>Drop point</strong><span><?= htmlspecialchars($trip['dropoff_point']) ?></span></div>
                        </div>
                    <?php elseif ($trip['transport_mode'] === 'flight'): ?>
                        <div class="detail-grid">
                            <div class="detail-item"><strong>Airport Departure</strong><span><?= htmlspecialchars($trip['departure_airport_name'] ?? 'N/A') ?></span></div>
                            <div class="detail-item"><strong>Airport Arrival</strong><span><?= htmlspecialchars($trip['arrival_airport_name'] ?? 'N/A') ?></span></div>
                        </div>
                    <?php endif; ?>
                    <?php // --- Ambil & Tampilkan Penumpang Khusus Trip Ini ---
                    $trip_specific_passengers = [];
                    $stmt_trip_pass = $conn->prepare("SELECT passenger_name FROM trip_passengers WHERE trip_id = ?");
                    $stmt_trip_pass->bind_param("i", $trip['id']); // Gunakan ID trip saat ini
                    $stmt_trip_pass->execute();
                    $result_trip_pass = $stmt_trip_pass->get_result();
                    while($tp = $result_trip_pass->fetch_assoc()) {
                        $trip_specific_passengers[] = $tp['passenger_name'];
                    }
                    $stmt_trip_pass->close();
                    ?>
                    <div class="detail-item full-width" style="margin-top: 1rem;">
                        <strong>Penumpang Perjalanan Ini:</strong>
                        <?php if (count($trip_specific_passengers) > 0): ?>
                            <ul>
                                <?php foreach($trip_specific_passengers as $tsp): ?>
                                    <li><?= htmlspecialchars($tsp) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p><i>Tidak ada penumpang spesifik yang dipilih untuk perjalanan ini.</i></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Tidak ada detail perjalanan yang ditemukan.</p>
        <?php endif; ?>
        
        <hr>

        <div class="detail-item full-width">
            <h4>Passengers</h4>
            <ul>
                <?php foreach($passengers as $p): ?>
                    <li><?= htmlspecialchars($p['passenger_name']) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        
        <hr>

        <div class="detail-response">
            <h4>Tanggapan</h4>
            <?php if ($request['status'] !== 'pending'): ?>
                <div class="detail-grid">
                    <div class="detail-item"><strong>Dilakukan Oleh</strong><span><?= htmlspecialchars($request['pic_name'] ?? '-') ?></span></div>
                    <div class="detail-item"><strong>Waktu Tanggapan</strong><span><?= $request['action_timestamp'] ? date('d M Y, H:i', strtotime($request['action_timestamp'])) : '-' ?></span></div>
                </div>
                <?php if ($request['status'] === 'rejected' && !empty($request['rejection_note'])): ?>
                <div class="detail-item full-width note rejected-note"><strong>Catatan Penolakan</strong><p><?= nl2br(htmlspecialchars($request['rejection_note'])) ?></p></div>
                <?php endif; ?>
            <?php else: ?>
                <p>Menunggu tanggapan dari PIC.</p>
            <?php endif; ?>
        </div>

        <?php if ($current_user_role === 'pic' && $request['status'] === 'pending'): ?>
            <div class="action-section">
                <hr>
                <h4>Ambil Tindakan</h4>
                <form action="update_status.php" method="POST" id="actionForm">
                    <input type="hidden" name="request_id" value="<?= $request_id ?>">
                    <input type="hidden" name="action" id="actionInput">
                    <div id="rejection-note-container" style="display: none;">
                        <div class="form-group">
                            <label for="rejection_note"><strong>Alasan Penolakan (Wajib diisi)</strong></label>
                            <textarea name="rejection_note" id="rejection_note" rows="4"></textarea>
                        </div>
                    </div>
                    <div class="action-buttons">
                        <button type="button" class="btn btn-success action-btn" data-action="approved">Approve</button>
                        <button type="button" class="btn btn-danger action-btn" data-action="rejected">Reject</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

    </div>
</div>
<div id="confirmationModal" class="modal">
    <div class="modal-content" style="max-width: 450px;">
        <span class="close-btn">&times;</span>
        <h3 id="confirmModalTitle">Konfirmasi Tindakan</h3>
        <p id="confirmModalText">Apakah Anda yakin ingin melanjutkan?</p>
        <div class="modal-footer">
            <button id="cancelActionBtn" class="btn btn-secondary">Batal</button>
            <button id="confirmActionBtn" class="btn">Lanjutkan</button>
        </div>
    </div>
</div>
<?php 
$stmt_main->close();
$stmt_passengers->close();
$stmt_trips->close();
$conn->close();
include 'templates/footer.php'; 
?>