<?php
require_once 'templates/header.php';
require_once 'db.php';

// Ambil data bandara untuk dropdown di JavaScript
$airports_result = $conn->query("SELECT id, airport_name, city, airport_code FROM airports ORDER BY city");
$airports = [];
if ($airports_result) {
    while ($row = $airports_result->fetch_assoc()) {
        $airports[] = $row;
    }
} else {
    error_log("Error fetching airports: " . $conn->error);
}
?>
<title>Buat Permintaan Perjalanan</title>

<div class="container">
    <div class="form-container">
        <a href="dashboard.php" class="back-link">&larr; Kembali ke Dashboard</a>
        <h2>Form Travel Request</h2>

        <?php if (isset($_SESSION['form_errors'])): ?>
            <div class="error-message-container">
                <strong>Terjadi kesalahan:</strong>
                <ul>
                    <?php foreach ($_SESSION['form_errors'] as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php unset($_SESSION['form_errors']); unset($_SESSION['old_form_data']); ?>
        <?php endif; ?>

        <form action="process_request.php" method="POST">
            <div class="form-group">
                <label>Nama Requester</label>
                <input type="text" value="<?= htmlspecialchars($_SESSION['nama_lengkap']); ?>" readonly disabled>
            </div>
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <option value="" disabled selected>-- Pilih --</option>
                    <option value="business">Business</option>
                    <option value="training">Training</option>
                    <option value="mobilisasi">Mobilisasi</option>
                    <option value="cuti">Cuti</option>
                </select>
            </div>
            <div class="form-group">
                <label for="purpose">Purpose</label>
                <textarea id="purpose" name="purpose" rows="4" required></textarea>
            </div>

            <hr style="margin: 2rem 0;">

            <div class="form-group">
                <label>Passenger</label>
                <div id="passenger-list">
                    <div class="passenger-item">
                        <input type="text" name="passengers_master[]" class="passenger-master-input" placeholder="Nama penumpang" required>
                    </div>
                </div>
                <button type="button" id="add-passenger-btn" class="btn btn-secondary">+ Tambah Penumpang</button>
            </div>

            <hr style="margin: 2rem 0;">

            <div class="form-group">
                <label>Trip Plan</label>
                <div id="trip-list">
                    </div>
                <button type="button" id="add-trip-btn" class="btn btn-primary">+ Tambah Perjalanan</button>
            </div>
            
            <button type="button" id="triggerSubmitBtn" class="submit-btn">Kirim Request</button>
        </form>
    </div>
</div>

<div id="submitConfirmationModal" class="modal">
    <div class="modal-content" style="max-width: 450px;">
        <span class="close-btn">&times;</span>
        <h3>Konfirmasi Pengiriman</h3>
        <p>Apakah Anda yakin semua data sudah benar dan ingin mengirim permintaan ini?</p>
        <div class="modal-footer">
            <button id="cancelSubmitBtn" class="btn btn-secondary">Batal</button>
            <button id="confirmSubmitBtn" class="btn btn-primary">Ya, Kirim Request</button>
        </div>
    </div>
</div>

<script>
    const airportsData = <?= json_encode($airports) ?>;
</script>

<?php 
$conn->close();
include 'templates/footer.php'; 
?>