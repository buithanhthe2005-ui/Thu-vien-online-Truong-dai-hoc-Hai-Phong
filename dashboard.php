<?php
require_once 'config/database.php';

// Kiểm tra đăng nhập Admin
if (!isset($_SESSION['user_id'])) {
    header("Location: admin-login.php");
    exit();
}

$page_title = 'Trang chủ';
$base_url = '.';

// Thống kê
$stats = [];

// Tổng số sách
$result = $conn->query("SELECT COUNT(*) as total FROM books");
$stats['books'] = $result->fetch_assoc()['total'];

// Tổng số độc giả
$result = $conn->query("SELECT COUNT(*) as total FROM readers WHERE status='active'");
$stats['readers'] = $result->fetch_assoc()['total'];

// Số sách đang mượn
$result = $conn->query("SELECT COUNT(*) as total FROM borrows WHERE status='borrowed'");
$stats['borrows'] = $result->fetch_assoc()['total'];

// Số thể loại
$result = $conn->query("SELECT COUNT(*) as total FROM categories");
$stats['categories'] = $result->fetch_assoc()['total'];

// Sách mượn gần đây
$recent_borrows = $conn->query("
    SELECT b.*, r.full_name as reader_name, bk.title as book_title 
    FROM borrows b
    JOIN readers r ON b.reader_id = r.id
    JOIN books bk ON b.book_id = bk.id
    ORDER BY b.created_at DESC
    LIMIT 10
");

// Sách sắp hết hạn
$overdue_soon = $conn->query("
    SELECT b.*, r.full_name as reader_name, bk.title as book_title 
    FROM borrows b
    JOIN readers r ON b.reader_id = r.id
    JOIN books bk ON b.book_id = bk.id
    WHERE b.status = 'borrowed' AND b.due_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)
    ORDER BY b.due_date ASC
");

include 'includes/header.php';
?>

<!-- Thẻ chào mừng Admin -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="card-body text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <div class="admin-avatar-dashboard me-3">
                            <i class="bi bi-person-circle"></i>
                        </div>
                        <div>
                            <h4 class="mb-1">Chào mừng, <?php echo $_SESSION['full_name']; ?>!</h4>
                            <p class="mb-0 opacity-75">
                                <i class="bi bi-shield-check"></i> <?php echo ucfirst($_SESSION['role']); ?> | 
                                <i class="bi bi-person-badge"></i> @<?php echo $_SESSION['username']; ?>
                            </p>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="admin-profile.php" class="btn btn-light">
                            <i class="bi bi-person-circle"></i> Thông tin cá nhân
                        </a>
                        <a href="admin-logout-fancy.php" class="btn btn-outline-light">
                            <i class="bi bi-box-arrow-right"></i> Đăng xuất
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="bi bi-speedometer2"></i> Bảng điều khiển
        </h2>
    </div>
</div>

<style>
.admin-avatar-dashboard {
    width: 60px;
    height: 60px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.admin-avatar-dashboard i {
    font-size: 35px;
}
</style>

<!-- Thống kê -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card stat-card books h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Tổng số sách</h6>
                        <h2 class="mb-0"><?php echo $stats['books']; ?></h2>
                    </div>
                    <i class="bi bi-book stat-icon"></i>
                </div>
                <a href="books/index.php" class="btn btn-sm btn-outline-primary mt-3">
                    Xem chi tiết <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card stat-card readers h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Độc giả</h6>
                        <h2 class="mb-0"><?php echo $stats['readers']; ?></h2>
                    </div>
                    <i class="bi bi-people stat-icon"></i>
                </div>
                <a href="readers/index.php" class="btn btn-sm btn-outline-success mt-3">
                    Xem chi tiết <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card stat-card borrows h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Đang mượn</h6>
                        <h2 class="mb-0"><?php echo $stats['borrows']; ?></h2>
                    </div>
                    <i class="bi bi-arrow-left-right stat-icon"></i>
                </div>
                <a href="borrows/index.php" class="btn btn-sm btn-outline-warning mt-3">
                    Xem chi tiết <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card stat-card categories h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Thể loại</h6>
                        <h2 class="mb-0"><?php echo $stats['categories']; ?></h2>
                    </div>
                    <i class="bi bi-tags stat-icon"></i>
                </div>
                <a href="categories/index.php" class="btn btn-sm btn-outline-danger mt-3">
                    Xem chi tiết <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Mượn sách gần đây -->
<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Mượn sách gần đây</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Độc giả</th>
                                <th>Sách</th>
                                <th>Ngày mượn</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $recent_borrows->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['reader_name']; ?></td>
                                <td><?php echo $row['book_title']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['borrow_date'])); ?></td>
                                <td>
                                    <?php
                                    $badge_class = 'bg-warning';
                                    if ($row['status'] == 'returned') $badge_class = 'bg-success';
                                    if ($row['status'] == 'overdue') $badge_class = 'bg-danger';
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Sắp hết hạn trả</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Độc giả</th>
                                <th>Sách</th>
                                <th>Hạn trả</th>
                                <th>Còn lại</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $overdue_soon->fetch_assoc()): 
                                $due_date = new DateTime($row['due_date']);
                                $today = new DateTime();
                                $diff = $today->diff($due_date);
                                $days_left = $diff->days;
                                if ($due_date < $today) $days_left = -$days_left;
                            ?>
                            <tr>
                                <td><?php echo $row['reader_name']; ?></td>
                                <td><?php echo $row['book_title']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['due_date'])); ?></td>
                                <td>
                                    <?php if ($days_left < 0): ?>
                                        <span class="badge bg-danger">Quá hạn <?php echo abs($days_left); ?> ngày</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark"><?php echo $days_left; ?> ngày</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if ($overdue_soon->num_rows == 0): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted">Không có sách sắp hết hạn</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

