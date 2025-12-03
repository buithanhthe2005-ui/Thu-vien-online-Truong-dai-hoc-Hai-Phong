<?php
session_start();
require_once '../config/database.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../admin-login.php");
    exit();
}

// Lấy danh sách phiếu mượn với đầy đủ thông tin
$sql = "SELECT b.*, 
        bk.title as book_title,
        bk.author as book_author,
        r.full_name as reader_name,
        r.card_number,
        r.email as reader_email,
        DATEDIFF(b.pickup_deadline, CURDATE()) as days_left_pickup,
        DATEDIFF(CURDATE(), b.pickup_deadline) as days_over_pickup,
        DATEDIFF(b.due_date, CURDATE()) as days_left_return,
        DATEDIFF(CURDATE(), b.due_date) as days_over_return
        FROM borrows b
        JOIN books bk ON b.book_id = bk.id
        JOIN readers r ON b.reader_id = r.id
        ORDER BY 
            CASE b.status
                WHEN 'pending' THEN 1
                WHEN 'overdue' THEN 2
                WHEN 'borrowed' THEN 3
                WHEN 'cancelled' THEN 4
                WHEN 'returned' THEN 5
            END,
            b.borrow_date DESC";
$borrows = $conn->query($sql);

// Thống kê
$stats = [
    'pending' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE status='pending'")->fetch_assoc()['c'],
    'borrowed' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE status='borrowed'")->fetch_assoc()['c'],
    'overdue' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE status='overdue'")->fetch_assoc()['c'],
    'cancelled' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE status='cancelled'")->fetch_assoc()['c'],
    'returned' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE status='returned'")->fetch_assoc()['c'],
];

include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="bi bi-arrow-left-right"></i> Quản lý Mượn/Trả sách</h2>
        </div>
        <div class="col-md-6 text-end">
            <a href="add.php" class="btn btn-primary me-2">
                <i class="bi bi-plus-circle"></i> Cho mượn sách
            </a>
            <a href="../cron/auto-cancel-borrows.php?key=library_auto_cancel_2024" 
               class="btn btn-warning"
               onclick="return confirm('Chạy kiểm tra tự động hủy phiếu mượn quá hạn?')"
               title="Kiểm tra và hủy các phiếu mượn quá 3 ngày chưa lấy">
                <i class="bi bi-arrow-clockwise"></i> Kiểm tra tự động hủy
            </a>
        </div>
    </div>

    <!-- Thông báo -->
    <?php if (isset($_GET['msg'])): ?>
        <?php if ($_GET['msg'] == 'pickup_success'): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> 
                <strong>Xác nhận thành công!</strong> Độc giả 
                <strong><?php echo isset($_GET['reader']) ? htmlspecialchars($_GET['reader']) : ''; ?></strong>
                đã lấy sách 
                "<strong><?php echo isset($_GET['book']) ? htmlspecialchars($_GET['book']) : ''; ?></strong>".
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['msg'] == 'cancel_success'): ?>
            <div class="alert alert-warning alert-dismissible fade show">
                <i class="bi bi-x-circle"></i> 
                <strong>Đã hủy phiếu mượn!</strong> Phiếu mượn sách 
                "<strong><?php echo isset($_GET['book']) ? htmlspecialchars($_GET['book']) : ''; ?></strong>"
                của độc giả 
                <strong><?php echo isset($_GET['reader']) ? htmlspecialchars($_GET['reader']) : ''; ?></strong>
                đã được hủy và hoàn lại sách.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle"></i>
            <?php if ($_GET['error'] == 'invalid_status'): ?>
                Không thể xử lý! Phiếu mượn này <?php echo isset($_GET['msg']) ? htmlspecialchars($_GET['msg']) : 'không hợp lệ'; ?>.
            <?php elseif ($_GET['error'] == 'cannot_cancel'): ?>
                Không thể hủy phiếu mượn ở trạng thái này!
            <?php elseif ($_GET['error'] == 'not_found'): ?>
                Không tìm thấy phiếu mượn!
            <?php else: ?>
                Có lỗi xảy ra! Vui lòng thử lại.
            <?php endif; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Thống kê nhanh -->
    <div class="row mb-4">
        <div class="col-md">
            <div class="card border-info text-center h-100">
                <div class="card-body">
                    <h3 class="text-info mb-0"><?php echo $stats['pending']; ?></h3>
                    <small class="text-muted">Chờ lấy sách</small>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card border-primary text-center h-100">
                <div class="card-body">
                    <h3 class="text-primary mb-0"><?php echo $stats['borrowed']; ?></h3>
                    <small class="text-muted">Đang mượn</small>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card border-danger text-center h-100">
                <div class="card-body">
                    <h3 class="text-danger mb-0"><?php echo $stats['overdue']; ?></h3>
                    <small class="text-muted">Quá hạn trả</small>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card border-success text-center h-100">
                <div class="card-body">
                    <h3 class="text-success mb-0"><?php echo $stats['returned']; ?></h3>
                    <small class="text-muted">Đã trả</small>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card border-secondary text-center h-100">
                <div class="card-body">
                    <h3 class="text-secondary mb-0"><?php echo $stats['cancelled']; ?></h3>
                    <small class="text-muted">Đã hủy</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Bảng danh sách -->
    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th width="5%">ID</th>
                            <th width="15%">Độc giả</th>
                            <th width="20%">Sách</th>
                            <th width="12%">Ngày mượn</th>
                            <th width="18%">Hạn lấy/Hạn trả</th>
                            <th width="12%">Trạng thái</th>
                            <th width="18%" class="text-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($borrows->num_rows > 0): ?>
                            <?php while ($row = $borrows->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['reader_name']); ?></strong><br>
                                    <small class="text-muted">
                                        <i class="bi bi-credit-card"></i> <?php echo $row['card_number']; ?>
                                    </small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['book_title']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($row['book_author']); ?></small>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($row['borrow_date'])); ?></td>
                                <td>
                                    <?php if ($row['status'] == 'pending'): ?>
                                        <strong class="text-info">Hạn lấy:</strong><br>
                                        <?php echo date('d/m/Y', strtotime($row['pickup_deadline'])); ?>
                                        <?php if ($row['days_left_pickup'] >= 0): ?>
                                            <br><small class="badge bg-info">Còn <?php echo $row['days_left_pickup']; ?> ngày</small>
                                        <?php else: ?>
                                            <br><small class="badge bg-danger">Quá <?php echo $row['days_over_pickup']; ?> ngày</small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <strong>Hạn trả:</strong><br>
                                        <?php echo date('d/m/Y', strtotime($row['due_date'])); ?>
                                        <?php if ($row['status'] == 'borrowed' && $row['days_left_return'] >= 0): ?>
                                            <br><small class="badge bg-success">Còn <?php echo $row['days_left_return']; ?> ngày</small>
                                        <?php elseif ($row['status'] == 'borrowed' && $row['days_left_return'] < 0): ?>
                                            <br><small class="badge bg-danger">Quá <?php echo $row['days_over_return']; ?> ngày</small>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $badges = [
                                        'pending' => ['class' => 'bg-info', 'text' => 'Chờ lấy sách', 'icon' => 'clock'],
                                        'borrowed' => ['class' => 'bg-primary', 'text' => 'Đang mượn', 'icon' => 'book'],
                                        'returned' => ['class' => 'bg-success', 'text' => 'Đã trả', 'icon' => 'check-circle'],
                                        'overdue' => ['class' => 'bg-danger', 'text' => 'Quá hạn', 'icon' => 'exclamation-triangle'],
                                        'cancelled' => ['class' => 'bg-secondary', 'text' => 'Đã hủy', 'icon' => 'x-circle'],
                                    ];
                                    $badge = $badges[$row['status']];
                                    ?>
                                    <span class="badge <?php echo $badge['class']; ?>">
                                        <i class="bi bi-<?php echo $badge['icon']; ?>"></i>
                                        <?php echo $badge['text']; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php if ($row['status'] == 'pending'): ?>
                                        <!-- Xác nhận lấy sách -->
                                        <a href="pickup.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-success"
                                           onclick="return confirm('Xác nhận độc giả <?php echo htmlspecialchars($row['reader_name']); ?> đã lấy sách?')"
                                           title="Xác nhận đã lấy sách">
                                            <i class="bi bi-check-circle"></i> Lấy sách
                                        </a>
                                        <!-- Hủy phiếu -->
                                        <a href="cancel.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Hủy phiếu mượn này? Sách sẽ được hoàn lại vào kho.')"
                                           title="Hủy phiếu mượn">
                                            <i class="bi bi-x-circle"></i> Hủy
                                        </a>
                                    <?php elseif ($row['status'] == 'borrowed' || $row['status'] == 'overdue'): ?>
                                        <a href="return.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-warning"
                                           title="Xác nhận trả sách">
                                            <i class="bi bi-arrow-return-left"></i> Trả sách
                                        </a>
                                    <?php elseif ($row['status'] == 'returned'): ?>
                                        <span class="text-success">
                                            <i class="bi bi-check-circle-fill"></i> Hoàn tất
                                        </span>
                                    <?php elseif ($row['status'] == 'cancelled'): ?>
                                        <span class="text-muted">
                                            <i class="bi bi-x-circle-fill"></i> Đã hủy
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                        <p class="mt-2">Chưa có phiếu mượn nào</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Hướng dẫn -->
    <div class="alert alert-info mt-4">
        <h6><i class="bi bi-info-circle"></i> Hướng dẫn:</h6>
        <ul class="mb-0">
            <li><strong>Chờ lấy sách:</strong> Độc giả có 3 ngày để đến lấy sách. Sau 3 ngày sẽ tự động hủy.</li>
            <li><strong>Lấy sách:</strong> Click khi độc giả đến lấy sách → Chuyển sang "Đang mượn".</li>
            <li><strong>Hủy:</strong> Hủy phiếu thủ công và hoàn lại sách vào kho.</li>
            <li><strong>Kiểm tra tự động:</strong> Click nút kiểm tra để hủy tất cả phiếu quá 3 ngày.</li>
        </ul>
    </div>
</div>

<script>
// Tự động ẩn alert sau 5 giây
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<style>
.card {
    transition: transform 0.2s, box-shadow 0.2s;
}
.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}
.table tbody tr:hover {
    background-color: #f8f9fa;
}
</style>

