<?php 
require_once 'templates/header.php';
require_once 'db.php';

if ($_SESSION['role'] !== 'admin') {
    die("Akses ditolak.");
}
?>
<title>Manajemen Bandara</title>

<div class="container">
    <div class="page-header">
        <a href="dashboard.php" class="back-link">&larr; Kembali ke Dashboard</a>
        <h2>Manajemen Bandara</h2>
        <a href="airport_form.php" class="btn btn-primary">+ Tambah Bandara Baru</a>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr><th>Nama Bandara</th><th>Kode</th><th>Kota</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                <?php
                $result = $conn->query("SELECT * FROM airports ORDER BY city");
                while($row = $result->fetch_assoc()):
                ?>
                <tr>
                    <td><?= htmlspecialchars($row['airport_name']) ?></td>
                    <td><?= htmlspecialchars($row['airport_code']) ?></td>
                    <td><?= htmlspecialchars($row['city']) ?></td>
                    <td class="action-cell">
                        <a href="airport_form.php?id=<?= $row['id'] ?>" class="btn btn-secondary">Edit</a>
                        <a href="airport_process.php?action=delete&id=<?= $row['id'] ?>" class="btn btn-danger" onclick="return confirm('Yakin ingin hapus bandara ini?')">Hapus</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'templates/footer.php'; ?>