<?php
require_once 'templates/header.php';
require_once 'db.php';

if ($_SESSION['role'] !== 'admin') {
    die("Akses ditolak.");
}

$airport_id = $_GET['id'] ?? null;
$is_edit = !is_null($airport_id);
$airport_data = ['airport_name' => '', 'airport_code' => '', 'city' => ''];

if ($is_edit) {
    $stmt = $conn->prepare("SELECT * FROM airports WHERE id = ?");
    $stmt->bind_param("i", $airport_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $airport_data = $result->fetch_assoc();
    $stmt->close();
}
?>
<title><?= $is_edit ? 'Edit' : 'Tambah' ?> Bandara</title>

<div class="container">
    <div class="form-container" style="max-width: 700px;">
        <a href="manage_airports.php" class="back-link">&larr; Kembali ke Daftar Bandara</a>
        <h2><?= $is_edit ? 'Edit Data Bandara' : 'Tambah Bandara Baru' ?></h2>

        <form action="airport_process.php" method="POST">
            <input type="hidden" name="action" value="<?= $is_edit ? 'edit' : 'add' ?>">
            <?php if ($is_edit): ?>
                <input type="hidden" name="id" value="<?= $airport_id ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="airport_name">Nama Bandara</label>
                <input type="text" name="airport_name" value="<?= htmlspecialchars($airport_data['airport_name']) ?>" required>
            </div>
            <div class="form-group">
                <label for="airport_code">Kode IATA (3 Huruf)</label>
                <input type="text" name="airport_code" value="<?= htmlspecialchars($airport_data['airport_code']) ?>" required>
            </div>
            <div class="form-group">
                <label for="city">Kota</label>
                <input type="text" name="city" value="<?= htmlspecialchars($airport_data['city']) ?>" required>
            </div>
            <button type="submit" class="submit-btn">Simpan</button>
        </form>
    </div>
</div>

<?php include 'templates/footer.php'; ?>