<?php
require_once '../config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['reader_id'])) {
    header("Location: login.php");
    exit();
}

$reader_id = $_SESSION['reader_id'];
$page_title = 'Sách của tôi';

// Lấy sách đang mượn
$borrowing = $conn->query("SELECT b.*, bk.title, bk.author, bk.isbn, c.name as category_name
                          FROM borrows b
                          JOIN books bk ON b.book_id = bk.id
                          LEFT JOIN categories c ON bk.category_id = c.id
                          WHERE b.reader_id = $reader_id AND b.status IN ('borrowed', 'overdue')
                          ORDER BY b.borrow_date DESC");

// Lấy lịch sử mượn
$history = $conn->query("SELECT b.*, bk.title, bk.author, c.name as category_name
                        FROM borrows b
                        JOIN books bk ON b.book_id = bk.id
                        LEFT JOIN categories c ON bk.category_id = c.id
                        WHERE b.reader_id = $reader_id AND b.status = 'returned'
                        ORDER BY b.return_date DESC
                        LIMIT 10");

include 'header.php';
?>

<div class="container py-5">
    <h2 class="fw-bold mb-4">
        <i class="bi bi-book-half"></i> Sách của tôi
    </h2>
    
    <!-- Tabs -->
    <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="borrowing-tab" data-bs-toggle="tab" 
                    data-bs-target="#borrowing" type="button">
                <i class="bi bi-book"></i> Đang mượn 
                <span class="badge bg-primary"><?php echo $borrowing->num_rows; ?></span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="history-tab" data-bs-toggle="tab" 
                    data-bs-target="#history" type="button">
                <i class="bi bi-clock-history"></i> Lịch sử
            </button>
        </li>
    </ul>
    
    <div class="tab-content" id="myTabContent">
        <!-- Đang mượn -->
        <div class="tab-pane fade show active" id="borrowing">
            <?php if ($borrowing->num_rows > 0): ?>
            <div class="row g-4">
                <?php while ($borrow = $borrowing->fetch_assoc()): 
                    $due_date = new DateTime($borrow['due_date']);
                    $today = new DateTime();
                    $diff = $today->diff($due_date);
                    $days_left = $diff->days;
                    if ($due_date < $today) $days_left = -$days_left;
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="badge category-badge">
                                    <?php echo $borrow['category_name'] ?? 'Khác'; ?>
                                </span>
                                <?php if ($days_left < 0): ?>
                                    <span class="badge bg-danger">Quá hạn</span>
                                <?php elseif ($days_left <= 3): ?>
                                    <span class="badge bg-warning text-dark">Sắp hết hạn</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Còn hạn</span>
                                <?php endif; ?>
                            </div>
                            
                            <h5 class="card-title fw-bold"><?php echo $borrow['title']; ?></h5>
                            <p class="text-muted small mb-3">
                                <i class="bi bi-person"></i> <?php echo $borrow['author']; ?>
                            </p>
                            
                            <div class="mb-2">
                                <small class="text-muted">
                                    <i class="bi bi-calendar-check"></i> Ngày mượn:
                                </small>
                                <strong class="d-block">
                                    <?php echo date('d/m/Y', strtotime($borrow['borrow_date'])); ?>
                                </strong>
                            </div>
                            
                            <div class="mb-2">
                                <small class="text-muted">
                                    <i class="bi bi-calendar-x"></i> Hạn trả:
                                </small>
                                <strong class="d-block">
                                    <?php echo date('d/m/Y', strtotime($borrow['due_date'])); ?>
                                </strong>
                            </div>
                            
                            <div class="alert alert-<?php echo $days_left < 0 ? 'danger' : ($days_left <= 3 ? 'warning' : 'info'); ?> mb-0 mt-3">
                                <?php if ($days_left < 0): ?>
                                    <i class="bi bi-exclamation-triangle"></i>
                                    Đã quá hạn <strong><?php echo abs($days_left); ?></strong> ngày
                                <?php elseif ($days_left == 0): ?>
                                    <i class="bi bi-exclamation-circle"></i>
                                    Hôm nay là hạn cuối!
                                <?php else: ?>
                                    <i class="bi bi-info-circle"></i>
                                    Còn <strong><?php echo $days_left; ?></strong> ngày
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size: 80px; color: #ccc;"></i>
                <h4 class="mt-3 text-muted">Bạn chưa mượn sách nào</h4>
                <p class="text-muted">Hãy khám phá và mượn sách yêu thích của bạn</p>
                <a href="books.php" class="btn btn-primary mt-3">
                    <i class="bi bi-search"></i> Tìm sách
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Lịch sử -->
        <div class="tab-pane fade" id="history">
            <?php if ($history->num_rows > 0): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Sách</th>
                                    <th>Tác giả</th>
                                    <th>Thể loại</th>
                                    <th>Ngày mượn</th>
                                    <th>Ngày trả</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $history->fetch_assoc()): 
                                    $borrow_date = new DateTime($row['borrow_date']);
                                    $return_date = new DateTime($row['return_date']);
                                    $due_date = new DateTime($row['due_date']);
                                    $is_late = $return_date > $due_date;
                                ?>
                                <tr>
                                    <td><strong><?php echo $row['title']; ?></strong></td>
                                    <td><?php echo $row['author']; ?></td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            <?php echo $row['category_name'] ?? 'Khác'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $borrow_date->format('d/m/Y'); ?></td>
                                    <td><?php echo $return_date->format('d/m/Y'); ?></td>
                                    <td>
                                        <?php if ($is_late): ?>
                                            <span class="badge bg-warning text-dark">
                                                <i class="bi bi-clock"></i> Trả trễ
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success">
                                                <i class="bi bi-check-circle"></i> Đúng hạn
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-clock-history" style="font-size: 80px; color: #ccc;"></i>
                <h4 class="mt-3 text-muted">Chưa có lịch sử mượn sách</h4>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.nav-tabs .nav-link {
    color: #666;
    border: none;
    border-bottom: 3px solid transparent;
}

.nav-tabs .nav-link.active {
    color: #2563eb;
    border-bottom-color: #2563eb;
    background: none;
}

.category-badge {
    background: linear-gradient(135deg, #2563eb, #7c3aed);
    color: white;
    border: none;
}
</style>

<?php include 'footer.php'; ?>