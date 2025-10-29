<?php
// Aktifkan error reporting untuk membantu menemukan masalah
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'templates/header.php';
require_once 'db.php';
$page_title = "Dashboard";
$current_user_role = $_SESSION['role'];
$current_user_id = $_SESSION['id'];

// =================================================================
// ## 1. LOGIKA PENGAMBILAN DATA AWAL & FILTER ##
// =================================================================

// Ambil semua input filter dari URL dengan aman dan ringkas
$filter_status = isset($_GET['status']) ? htmlspecialchars($_GET['status']) : '';
if ($current_user_role === 'pic' && !isset($_GET['status'])) {
    $filter_status = 'pending';
}
$filter_requester  = (int)($_GET['requester'] ?? 0);
$filter_pic        = (int)($_GET['pic'] ?? 0);
$filter_category   = htmlspecialchars($_GET['category'] ?? '');
// Ambil filter tanggal
$filter_start_date = htmlspecialchars($_GET['start_date'] ?? '');
$filter_end_date   = htmlspecialchars($_GET['end_date'] ?? '');

// Siapkan data untuk dropdown filter (jika admin atau PIC)
$requesters = [];
$pics = [];
$request_categories = [];
if ($current_user_role === 'admin' || $current_user_role === 'pic') {
    $requester_query = $conn->query("SELECT DISTINCT u.id, e.nama_lengkap FROM users u JOIN employees e ON u.id = e.user_id ORDER BY e.nama_lengkap");
    while($req = $requester_query->fetch_assoc()) { $requesters[] = $req; }
    
    $pic_query = $conn->query("SELECT u.id, e.nama_lengkap FROM users u JOIN employees e ON u.id = e.user_id WHERE u.role = 'pic' ORDER BY e.nama_lengkap");
    while($pic = $pic_query->fetch_assoc()) { $pics[] = $pic; }

    $category_query = $conn->query("SELECT nama_kategori FROM request_categories WHERE is_active = TRUE ORDER BY nama_kategori");
    while($cat = $category_query->fetch_assoc()) { $request_categories[] = $cat; }
}

// Ambil data untuk analitik (hanya jika admin)
if ($current_user_role === 'admin') {
    // --- DIUBAH: Bangun klausa WHERE untuk tanggal ---
    $date_where_clause = "";
    $date_params = [];
    $date_types = '';

    if (!empty($filter_start_date)) {
        $date_where_clause .= " AND DATE(created_at) >= ?";
        $date_params[] = $filter_start_date;
        $date_types .= 's';
    }
    if (!empty($filter_end_date)) {
        $date_where_clause .= " AND DATE(created_at) <= ?";
        $date_params[] = $filter_end_date;
        $date_types .= 's';
    }

    // --- DIUBAH: Query untuk Stat Cards sekarang menggunakan filter tanggal ---
    $total_requests_stmt = $conn->prepare("SELECT COUNT(id) as total FROM travel_requests WHERE 1=1" . $date_where_clause);
    if (!empty($date_params)) { $total_requests_stmt->bind_param($date_types, ...$date_params); }
    $total_requests_stmt->execute();
    $total_requests = $total_requests_stmt->get_result()->fetch_assoc()['total'];

    $pending_requests_stmt = $conn->prepare("SELECT COUNT(id) as total FROM travel_requests WHERE status = 'pending'" . $date_where_clause);
    if (!empty($date_params)) { $pending_requests_stmt->bind_param($date_types, ...$date_params); }
    $pending_requests_stmt->execute();
    $pending_requests = $pending_requests_stmt->get_result()->fetch_assoc()['total'];

    $approved_requests_stmt = $conn->prepare("SELECT COUNT(id) as total FROM travel_requests WHERE status = 'approved'" . $date_where_clause);
    if (!empty($date_params)) { $approved_requests_stmt->bind_param($date_types, ...$date_params); }
    $approved_requests_stmt->execute();
    $approved_requests = $approved_requests_stmt->get_result()->fetch_assoc()['total'];

    $rejected_requests_stmt = $conn->prepare("SELECT COUNT(id) as total FROM travel_requests WHERE status = 'rejected'" . $date_where_clause);
    if (!empty($date_params)) { $rejected_requests_stmt->bind_param($date_types, ...$date_params); }
    $rejected_requests_stmt->execute();
    $rejected_requests = $rejected_requests_stmt->get_result()->fetch_assoc()['total'];

    // --- DIUBAH: Query untuk Line Chart sekarang menggunakan filter tanggal ---
    $requests_per_month_query = $conn->prepare("
        SELECT DATE_FORMAT(created_at, '%b %Y') as month, COUNT(id) as total 
        FROM travel_requests 
        WHERE 1=1 " . $date_where_clause . "
        GROUP BY YEAR(created_at), MONTH(created_at) 
        ORDER BY created_at ASC
    ");
    if (!empty($date_params)) { $requests_per_month_query->bind_param($date_types, ...$date_params); }
    $requests_per_month_query->execute();
    $result_chart = $requests_per_month_query->get_result();
    $months = []; $monthly_totals = [];
    while($row = $result_chart->fetch_assoc()) {
        $months[] = $row['month'];
        $monthly_totals[] = $row['total'];
    }
}

// =================================================================
// ## 2. LOGIKA PAGINATION DAN PEMBUATAN QUERY DINAMIS ##
// =================================================================

// Pengaturan Pagination
$limit = 20;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$filter_params = $_GET;
unset($filter_params['page']);

// Bangun query SQL
$base_sql_select = "
    SELECT r.id, e_req.nama_lengkap as requester_name, rc.nama_kategori, r.created_at, 
           r.status, r.action_timestamp, e_pic.nama_lengkap as pic_name
    FROM travel_requests r 
    JOIN employees e_req ON r.requester_id = e_req.user_id
    LEFT JOIN employees e_pic ON r.pic_id = e_pic.user_id
    LEFT JOIN request_categories rc ON rc.url_tujuan = 'request_form.php'
";
$base_sql_count = "
    SELECT COUNT(DISTINCT r.id) 
    FROM travel_requests r
    JOIN employees e_req ON r.requester_id = e_req.user_id
    LEFT JOIN employees e_pic ON r.pic_id = e_pic.user_id
    LEFT JOIN request_categories rc ON rc.url_tujuan = 'request_form.php'
";

$where_clauses = [];
$params = [];
$types = '';

// Terapkan filter wajib & opsional
if ($current_user_role === 'karyawan') {
    $where_clauses[] = "r.requester_id = ?"; $types .= 'i'; $params[] = $current_user_id;
}
if ($current_user_role === 'pic' && !isset($_GET['status'])) {
    $where_clauses[] = "r.status = 'pending'";
}
if (!empty($filter_status)) {
    $where_clauses[] = "r.status = ?"; $types .= 's'; $params[] = $filter_status;
}
if (!empty($filter_requester)) {
    $where_clauses[] = "r.requester_id = ?"; $types .= 'i'; $params[] = $filter_requester;
}
if (!empty($filter_pic)) {
    $where_clauses[] = "r.pic_id = ?"; $types .= 'i'; $params[] = $filter_pic;
}
if (!empty($filter_category)) {
    $where_clauses[] = "rc.nama_kategori = ?"; $types .= 's'; $params[] = $filter_category;
}

// ===== Tambahkan filter tanggal ke query tabel riwayat =====
if (!empty($filter_start_date)) {
    $where_clauses[] = "DATE(r.created_at) >= ?";
    $types .= 's';
    $params[] = $filter_start_date;
}
if (!empty($filter_end_date)) {
    $where_clauses[] = "DATE(r.created_at) <= ?";
    $types .= 's';
    $params[] = $filter_end_date;
}

$where_sql = '';
if (!empty($where_clauses)) {
    $where_sql = " WHERE " . implode(" AND ", $where_clauses);
}

// Hitung Total Data untuk Pagination
$count_stmt = $conn->prepare($base_sql_count . $where_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_row()[0];
$total_pages = ceil($total_records / $limit);
$count_stmt->close();

// Ambil Data untuk Halaman Saat Ini
$order_sql = ($current_user_role === 'pic') ? " ORDER BY r.created_at ASC" : " ORDER BY r.created_at DESC";
$limit_sql = " LIMIT ? OFFSET ?";

$final_params = $params;
$final_types = $types . 'ii';
$final_params[] = $limit;
$final_params[] = $offset;

$data_stmt = $conn->prepare($base_sql_select . $where_sql . " GROUP BY r.id " . $order_sql . $limit_sql);
if (!empty($final_params)) {
    $data_stmt->bind_param($final_types, ...$final_params);
}
$data_stmt->execute();
$result = $data_stmt->get_result();

?>
<title><?= $page_title; ?></title>

<div class="container">
    <?php if ($current_user_role === 'admin'): ?>
    <div class="page-header"><h2>Dashboard Analitik</h2>
        <div class="filter-container">
            <form method="GET" action="dashboard.php">
                <label for="start_date">Dari Tanggal:</label>
                <input type="date" id="start_date" name="start_date" value="<?= $filter_start_date ?>">
                <label for="end_date">Sampai Tanggal:</label>
                <input type="date" id="end_date" name="end_date" value="<?= $filter_end_date ?>">
                <button type="submit" class="btn btn-primary">Terapkan</button>
                <a href="dashboard.php" class="btn btn-secondary">Reset</a>
            </form>
        </div>
    </div>
    
    <div class="stat-cards">
        <div class="card"><div class="card-icon">📁</div><div class="card-info"><div class="card-title">Total Permintaan</div><div class="card-value"><?= $total_requests ?></div></div></div>
        <div class="card"><div class="card-icon">⏳</div><div class="card-info"><div class="card-title">Pending</div><div class="card-value"><?= $pending_requests ?></div></div></div>
        <div class="card"><div class="card-icon">✅</div><div class="card-info"><div class="card-title">Approved</div><div class="card-value"><?= $approved_requests ?></div></div></div>
        <div class="card"><div class="card-icon">❌</div><div class="card-info"><div class="card-title">Rejected</div><div class="card-value"><?= $rejected_requests ?></div></div></div>
    </div>
    <div class="charts-grid">
        <div class="chart-container">
            <h3>Permintaan per Bulan</h3>
            <canvas id="requestsByMonthChart"></canvas>
        </div>   
    </div>
    <?php endif; ?>

    <div class="page-header" style="margin-top: 2rem;">
        <h2>History Request</h2>
        <?php if ($current_user_role === 'karyawan' || $current_user_role === 'pic') : ?>
            <button id="openCategoryModalBtn" class="btn btn-primary">+ Ajukan Permintaan</button>
        <?php endif; ?>
    </div>

    <?php if ($current_user_role === 'admin' || $current_user_role === 'karyawan'): ?>
    <div class="filter-container">
        <form method="GET" action="dashboard.php">
            </form>
    </div>
    <?php endif; ?>
    <div class="table-container">
        <table>
            <?php if ($current_user_role === 'pic'): ?>
            <thead class="table-filter-header">
                <tr>
                    <th>ID</th>
                    <th><form method="GET"><select name="requester" onchange="this.form.submit()"><option value="">Semua Requester</option><?php foreach($requesters as $req): ?><option value="<?= $req['id'] ?>" <?= $filter_requester == $req['id'] ? 'selected' : '' ?>><?= htmlspecialchars($req['nama_lengkap']) ?></option><?php endforeach; ?></select><input type="hidden" name="status" value="<?= $filter_status ?>"><input type="hidden" name="category" value="<?= $filter_category ?>"><input type="hidden" name="pic" value="<?= $filter_pic ?>"></form></th>
                    <th><form method="GET"><select name="category" onchange="this.form.submit()"><option value="">Semua Kategori</option><?php foreach($request_categories as $cat): ?><option value="<?= htmlspecialchars($cat['nama_kategori']) ?>" <?= $filter_category == $cat['nama_kategori'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['nama_kategori']) ?></option><?php endforeach; ?></select><input type="hidden" name="status" value="<?= $filter_status ?>"><input type="hidden" name="requester" value="<?= $filter_requester ?>"><input type="hidden" name="pic" value="<?= $filter_pic ?>"></form></th>
                    <th>Request Time</th>
                    <th>
                        <form method="GET" class="filter-form">
                            <select name="status" onchange="this.form.submit()">
                                <option value="" <?= ($filter_status === '') ? 'selected' : '' ?>>Semua Status</option>

                                <option value="pending" <?= ($filter_status === 'pending') ? 'selected' : '' ?>>Pending</option>

                                <option value="approved" <?= ($filter_status === 'approved') ? 'selected' : '' ?>>Approved</option>
                                <option value="rejected" <?= ($filter_status === 'rejected') ? 'selected' : '' ?>>Rejected</option>
                            </select>
                            <input type="hidden" name="requester" value="<?= htmlspecialchars($filter_requester) ?>">
                            <input type="hidden" name="category" value="<?= htmlspecialchars($filter_category) ?>">
                            <input type="hidden" name="pic" value="<?= htmlspecialchars($filter_pic) ?>">
                        </form>
                    </th>
                    <th><form method="GET"><select name="pic" onchange="this.form.submit()"><option value="">Semua PIC</option><?php foreach($pics as $p): ?><option value="<?= $p['id'] ?>" <?= $filter_pic == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nama_lengkap']) ?></option><?php endforeach; ?></select><input type="hidden" name="requester" value="<?= $filter_requester ?>"><input type="hidden" name="category" value="<?= $filter_category ?>"><input type="hidden" name="status" value="<?= $filter_status ?>"></form></th>
                    <th>Update Time</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <?php else: ?>
            <thead>
                <tr>
                    <th>ID</th><th>Requester</th><th>Request Category</th>
                    <th>Request Time</th><th>Status</th><th>Action By</th>
                    <th>Update Time</th><th>Aksi</th>
                </tr>
            </thead>
            <?php endif; ?>
            
            <tbody>
                <?php
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>TRV-" . str_pad($row['id'], 4, '0', STR_PAD_LEFT) . "</td>";
                        echo "<td>" . htmlspecialchars($row['requester_name']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['nama_kategori']) . "</td>";
                        echo "<td>" . date('d M Y, H:i', strtotime($row['created_at'])) . "</td>";
                        echo "<td><span class='status status-" . htmlspecialchars($row['status']) . "'>" . ucfirst($row['status']) . "</span></td>";
                        echo "<td>" . htmlspecialchars($row['pic_name'] ?? '-') . "</td>";
                        echo "<td>" . ($row['action_timestamp'] ? date('d M Y, H:i', strtotime($row['action_timestamp'])) : '-') . "</td>";
                        echo "<td><a href='detail_request.php?id=" . $row['id'] . "' class='btn btn-secondary'>Lihat Detail</a></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='8' class='text-center'>Tidak ada data yang cocok.</td></tr>";
                }
                $data_stmt->close();
                ?>
            </tbody>
        </table>
    </div>
    <?php if ($current_user_role === 'karyawan'|| $current_user_role === 'pic'): ?>
    <div id="categoryModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h3>Pilih Kategori Permintaan</h3>
            <div class="form-group">
                <label for="requestCategorySelect">Kategori Permintaan</label>
                <select id="requestCategorySelect">
                    <option value="" disabled selected>-- Pilih salah satu --</option>
                    <?php
                    $sql_categories = "SELECT * FROM request_categories WHERE is_active = TRUE";
                    $result_categories = $conn->query($sql_categories);
                    if ($result_categories && $result_categories->num_rows > 0) {
                        while($category = $result_categories->fetch_assoc()) {
                            echo '<option value="' . htmlspecialchars($category['url_tujuan']) . '">' . htmlspecialchars($category['nama_kategori']) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
            <button id="continueToFormBtn" class="submit-btn" style="margin-top: 1rem;">Lanjutkan</button>
        </div>
    </div>
    <?php endif; ?>
    <div class="pagination-container">
        <?php if ($total_pages > 1): ?>
            <a href="?page=<?= max(1, $page - 1) ?>&<?= http_build_query($filter_params) ?>" class="<?= ($page <= 1) ? 'disabled' : '' ?>">&laquo; Prev</a>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?= $i ?>&<?= http_build_query($filter_params) ?>" class="<?= ($page == $i) ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <a href="?page=<?= min($total_pages, $page + 1) ?>&<?= http_build_query($filter_params) ?>" class="<?= ($page >= $total_pages) ? 'disabled' : '' ?>">Next &raquo;</a>
        <?php endif; ?>
    </div>

    </div>

<?php 
// ... (JavaScript untuk chart Admin)
if ($current_user_role === 'admin'): 
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Ambil data dari PHP yang sudah di-encode
    const monthlyLabels = <?= json_encode($months) ?>;
    const monthlyData = <?= json_encode($monthly_totals) ?>;

    const canvasElement = document.getElementById('requestsByMonthChart');
    if (canvasElement && monthlyLabels && monthlyData) {
        const ctxMonth = canvasElement.getContext('2d');

        // --- gradasi warna line chart---
        const gradient = ctxMonth.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(0, 123, 255, 0.5)');
        gradient.addColorStop(1, 'rgba(255, 255, 255, 0)'); 

        new Chart(ctxMonth, {
            type: 'line',
            data: {
                labels: monthlyLabels,
                datasets: [{
                    label: 'Jumlah Permintaan',
                    data: monthlyData,
                    backgroundColor: gradient,
                    borderColor: 'rgba(0, 123, 255, 1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: 'rgba(0, 123, 255, 1)',
                    pointBorderColor: '#fff',
                    pointHoverRadius: 7,
                    pointHoverBackgroundColor: '#fff',
                    pointHoverBorderColor: 'rgba(0, 123, 255, 1)'
                }]
            },
            options: {
                scales: { 
                    y: { 
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    } 
                },
                responsive: true,
                plugins: { 
                    legend: { 
                        display: false
                    } 
                }
            }
        });
    }
});
</script>
<?php 
endif;
$conn->close();
include 'templates/footer.php'; 
?>