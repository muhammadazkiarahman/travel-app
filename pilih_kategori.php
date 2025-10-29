<?php 
require_once 'templates/header.php';
require_once 'db.php';

// Ambil semua kategori permintaan yang aktif dari database
$sql = "SELECT * FROM request_categories WHERE is_active = TRUE ORDER BY nama_kategori";
$categories_result = $conn->query($sql);
?>
<title>Buat Permintaan Baru</title>

<div class="container">
    <div class="page-header">
        <h2>Pilih Kategori Permintaan</h2>
    </div>
    <p>Silakan pilih jenis permintaan yang ingin Anda ajukan.</p>
    
    <div class="category-menu">
        <?php
        if ($categories_result->num_rows > 0):
            while($category = $categories_result->fetch_assoc()):
        ?>
        <a href="<?= htmlspecialchars($category['url_tujuan']) ?>" class="category-card">
            <div class="card-icon"><?= htmlspecialchars($category['ikon']) ?></div>
            <div class="card-title"><?= htmlspecialchars($category['nama_kategori']) ?></div>
            <div class="card-description"><?= htmlspecialchars($category['deskripsi']) ?></div>
        </a>
        <?php
            endwhile;
        else:
        ?>
            <p>Tidak ada kategori permintaan yang tersedia saat ini.</p>
        <?php endif; ?>
    </div>
</div>

<?php 
$conn->close();
include 'templates/footer.php'; 
?>