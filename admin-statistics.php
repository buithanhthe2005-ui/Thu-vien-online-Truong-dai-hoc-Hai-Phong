<?php
session_start();
require_once 'config/database.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id'])) {
    header("Location: admin-login.php");
    exit();
}

// Lấy khoảng thời gian thống kê
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Thống kê tổng quan
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM books) as total_books,
    (SELECT COUNT(*) FROM readers) as total_readers,
    (SELECT COUNT(*) FROM categories) as total_categories,
    (SELECT COUNT(*) FROM borrows WHERE status = 'borrowed') as borrowed_books,
    (SELECT COUNT(*) FROM borrows WHERE status = 'returned') as returned_books,
    (SELECT COUNT(*) FROM borrows WHERE status = 'overdue') as overdue_books";
$stats = $conn->query($stats_query)->fetch_assoc();

// Thống kê mượn sách theo tháng
$monthly_query = "SELECT 
    DATE_FORMAT(borrow_date, '%Y-%m') as month,
    COUNT(*) as total_borrows
    FROM borrows 
    WHERE borrow_date BETWEEN '$start_date' AND '$end_date'
    GROUP BY DATE_FORMAT(borrow_date, '%Y-%m')
    ORDER BY month";
$monthly_stats = $conn->query($monthly_query);

// Top sách được mượn nhiều nhất
$top_books_query = "SELECT 
    b.title, b.author, 
    COUNT(br.id) as borrow_count
    FROM books b
    LEFT JOIN borrows br ON b.id = br.book_id
    WHERE br.borrow_date BETWEEN '$start_date' AND '$end_date'
    GROUP BY b.id
    ORDER BY borrow_count DESC
    LIMIT 10";
$top_books = $conn->query($top_books_query);

// Top độc giả mượn nhiều nhất
$top_readers_query = "SELECT 
    r.full_name, r.card_number,
    COUNT(br.id) as borrow_count
    FROM readers r
    LEFT JOIN borrows br ON r.id = br.reader_id
    WHERE br.borrow_date BETWEEN '$start_date' AND '$end_date'
    GROUP BY r.id
    ORDER BY borrow_count DESC
    LIMIT 10";
$top_readers = $conn->query($top_readers_query);

// Thống kê theo thể loại
$category_query = "SELECT 
    c.name as category_name,
    COUNT(DISTINCT b.id) as book_count,
    COUNT(br.id) as borrow_count
    FROM categories c
    LEFT JOIN books b ON c.id = b.category_id
    LEFT JOIN borrows br ON b.id = br.book_id AND br.borrow_date BETWEEN '$start_date' AND '$end_date'
    GROUP BY c.id
    ORDER BY borrow_count DESC";
$category_stats = $conn->query($category_query);

include 'includes/header.php';
?>

<!-- Custom CSS cho trang thống kê -->
<style>
.stat-card {
    border-radius: 10px;
    transition: transform 0.3s;
    border: none;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}
.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 12px rgba(0,0,0,0.15);
}
.stat-icon {
    font-size: 2.5rem;
    opacity: 0.8;
}
.chart-container {
    position: relative;
    height: 300px;
    margin: 20px 0;
}
.export-btn {
    margin: 5px;
}
@media print {
    .no-print {
        display: none;
    }
    .stat-card {
        break-inside: avoid;
    }
}
</style>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2><i class="bi bi-graph-up"></i> Thống kê và Báo cáo</h2>
            <p class="text-muted">Phân tích hoạt động thư viện</p>
        </div>
        <div class="col-md-4 text-end no-print">
            <button onclick="window.print()" class="btn btn-success export-btn">
                <i class="bi bi-printer"></i> In báo cáo
            </button>
            <button onclick="exportToExcel()" class="btn btn-primary export-btn">
                <i class="bi bi-file-excel"></i> Xuất Excel
            </button>
        </div>
    </div>

    <!-- Bộ lọc thời gian -->
    <div class="card mb-4 no-print">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Từ ngày:</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Đến ngày:</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary d-block w-100">
                        <i class="bi bi-funnel"></i> Lọc
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Thống kê tổng quan -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-subtitle mb-2">Tổng số sách</h6>
                            <h2 class="card-title mb-0"><?php echo $stats['total_books']; ?></h2>
                        </div>
                        <div class="stat-icon">
                            <i class="bi bi-book"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-subtitle mb-2">Độc giả</h6>
                            <h2 class="card-title mb-0"><?php echo $stats['total_readers']; ?></h2>
                        </div>
                        <div class="stat-icon">
                            <i class="bi bi-people"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-subtitle mb-2">Đang mượn</h6>
                            <h2 class="card-title mb-0"><?php echo $stats['borrowed_books']; ?></h2>
                        </div>
                        <div class="stat-icon">
                            <i class="bi bi-arrow-right-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-subtitle mb-2">Quá hạn</h6>
                            <h2 class="card-title mb-0"><?php echo $stats['overdue_books']; ?></h2>
                        </div>
                        <div class="stat-icon">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Biểu đồ mượn sách theo tháng -->
    <div class="card mb-4">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Thống kê mượn sách theo tháng</h5>
        </div>
        <div class="card-body">
            <canvas id="monthlyChart"></canvas>
        </div>
    </div>

    <div class="row mb-4">
        <!-- Top sách được mượn -->
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-trophy"></i> Top 10 sách được mượn nhiều nhất</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Tên sách</th>
                                    <th>Tác giả</th>
                                    <th>Số lần mượn</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $rank = 1;
                                while ($book = $top_books->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td><?php echo $rank++; ?></td>
                                    <td><?php echo htmlspecialchars($book['title']); ?></td>
                                    <td><?php echo htmlspecialchars($book['author']); ?></td>
                                    <td><span class="badge bg-primary"><?php echo $book['borrow_count']; ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top độc giả mượn nhiều -->
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-star"></i> Top 10 độc giả tích cực</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Họ tên</th>
                                    <th>Số thẻ</th>
                                    <th>Số lần mượn</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $rank = 1;
                                while ($reader = $top_readers->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td><?php echo $rank++; ?></td>
                                    <td><?php echo htmlspecialchars($reader['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($reader['card_number']); ?></td>
                                    <td><span class="badge bg-success"><?php echo $reader['borrow_count']; ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Thống kê theo thể loại -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-tags"></i> Thống kê theo thể loại</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Thể loại</th>
                            <th>Số đầu sách</th>
                            <th>Số lượt mượn</th>
                            <th>Tỷ lệ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_borrows = 0;
                        $categories = [];
                        $category_stats->data_seek(0);
                        while ($cat = $category_stats->fetch_assoc()) {
                            $categories[] = $cat;
                            $total_borrows += $cat['borrow_count'];
                        }
                        
                        foreach ($categories as $cat): 
                            $percentage = $total_borrows > 0 ? ($cat['borrow_count'] / $total_borrows * 100) : 0;
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($cat['category_name']); ?></strong></td>
                            <td><?php echo $cat['book_count']; ?> đầu sách</td>
                            <td><?php echo $cat['borrow_count']; ?> lượt</td>
                            <td>
                                <div class="progress" style="height: 25px;">
                                    <div class="progress-bar" role="progressbar" 
                                         style="width: <?php echo $percentage; ?>%;"
                                         aria-valuenow="<?php echo $percentage; ?>" 
                                         aria-valuemin="0" aria-valuemax="100">
                                        <?php echo number_format($percentage, 1); ?>%
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
// Dữ liệu cho biểu đồ
const monthlyData = {
    labels: [
        <?php 
        $monthly_stats->data_seek(0);
        $months = [];
        $counts = [];
        while ($row = $monthly_stats->fetch_assoc()) {
            $months[] = "'" . $row['month'] . "'";
            $counts[] = $row['total_borrows'];
        }
        echo implode(',', $months);
        ?>
    ],
    datasets: [{
        label: 'Số lượt mượn',
        data: [<?php echo implode(',', $counts); ?>],
        backgroundColor: 'rgba(54, 162, 235, 0.5)',
        borderColor: 'rgba(54, 162, 235, 1)',
        borderWidth: 2,
        tension: 0.4
    }]
};

// Tạo biểu đồ
const ctx = document.getElementById('monthlyChart').getContext('2d');
const monthlyChart = new Chart(ctx, {
    type: 'line',
    data: monthlyData,
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: true,
                position: 'top'
            },
            title: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

// Hàm xuất Excel
function exportToExcel() {
    const start = '<?php echo $start_date; ?>';
    const end = '<?php echo $end_date; ?>';
    window.location.href = `export-statistics.php?start_date=${start}&end_date=${end}&format=excel`;
}
</script>
