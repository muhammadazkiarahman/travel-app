<?php
require_once 'templates/header.php';
require_once 'db.php';

if ($_SESSION['role'] !== 'admin') {
    die("Akses ditolak.");
}

$user_id = $_GET['id'] ?? null;
$is_edit = !is_null($user_id);
$user_data = [
    'username' => '', 'role' => 'karyawan', 'nama_lengkap' => '',
    'jabatan' => '', 'department' => ''
];

if ($is_edit) {
    $stmt = $conn->prepare("SELECT u.username, u.role, e.nama_lengkap, e.jabatan, e.department FROM users u JOIN employees e ON u.id = e.user_id WHERE u.id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    $stmt->close();
}
?>
<title><?= $is_edit ? 'Edit' : 'Tambah' ?> Pengguna</title>

<div class="container">
    <div class="form-container" style="max-width: 600px;">
        <a href="manage_users.php" class="back-link">&larr; Kembali ke Daftar Pengguna</a>
        <h2><?= $is_edit ? 'Edit' : 'Tambah' ?> Pengguna</h2>
        <form action="user_process.php" method="POST">
            <?php if($is_edit): ?>
                <input type="hidden" name="user_id" value="<?= $user_id ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" id="nama_lengkap" value="<?= htmlspecialchars($user_data['nama_lengkap']) ?>" required>
            </div>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" value="<?= htmlspecialchars($user_data['username']) ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="text" name="password" id="password" <?= !$is_edit ? 'required' : '' ?>>
                <?php if($is_edit): ?><small>Kosongkan jika tidak ingin mengubah password.</small><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="jabatan">Jabatan</label>
                <input type="text" name="jabatan" id="jabatan" value="<?= htmlspecialchars($user_data['jabatan']) ?>">
            </div>
            <div class="form-group">
                <label for="department">Departemen</label>
                <input type="text" name="department" id="department" value="<?= htmlspecialchars($user_data['department']) ?>">
            </div>
            <div class="form-group">
                <label for="role">Role</label>
                <select name="role" id="role" required>
                    <option value="karyawan" <?= $user_data['role'] == 'karyawan' ? 'selected' : '' ?>>Karyawan</option>
                    <option value="pic" <?= $user_data['role'] == 'pic' ? 'selected' : '' ?>>PIC</option>
                    <option value="admin" <?= $user_data['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            <button type="submit" name="submit" class="submit-btn">Simpan</button>
        </form>
    </div>
</div>

<?php include 'templates/footer.php'; ?>