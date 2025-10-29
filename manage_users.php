<?php
require_once 'templates/header.php';
require_once 'db.php';

if ($_SESSION['role'] !== 'admin') {
    die("Akses ditolak.");
}
?>
<title>Manajemen Pengguna</title>

<div class="container">
    <div class="page-header">
        <a href="dashboard.php" class="back-link">&larr; Kembali ke Dashboard</a>
        <h2>Manajemen Pengguna</h2>
        <a href="user_form.php" class="btn btn-primary">+ Tambah Pengguna Baru</a>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Jabatan</th>
                    <th>Departemen</th>
                    <th>Role</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT u.id, u.username, u.role, e.nama_lengkap, e.jabatan, e.department 
                        FROM users u 
                        JOIN employees e ON u.id = e.user_id 
                        ORDER BY e.nama_lengkap";
                $result = $conn->query($sql);
                while($row = $result->fetch_assoc()):
                ?>
                <tr>
                    <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                    <td><?= htmlspecialchars($row['username']) ?></td>
                    <td><?= htmlspecialchars($row['jabatan'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['department'] ?? '-') ?></td>
                    <td><?= ucfirst($row['role']) ?></td>
                    <td class="action-cell">
                        <a href="user_form.php?id=<?= $row['id'] ?>" class="btn btn-secondary">Edit</a>
                        <a href="user_delete.php?id=<?= $row['id'] ?>" class="btn btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?')">Hapus</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'templates/footer.php'; ?>