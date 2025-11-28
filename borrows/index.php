<?php
require_once '../config/database.php';
check_login();

$page_title = 'Quản lý mượn/trả sách';
$base_url = '..';

// Lấy danh sách mượn sách
$sql = "SELECT b.*, r.full_name as reader_name, r.card_number, 
        bk.title as book_title, bk.author 
        FROM borrows b
        JOIN readers r ON b.reader_id = r.id
        JOIN books bk ON b.book_id = bk.id
        ORDER BY b.created_at DESC";
$borrows = $conn->query($sql);

// Cập nhật trạng thái quá hạn
$conn->query("UPDATE borrows SET status = 'overdue' WHERE due_date < CURDATE() AND status = 'borrowed'");

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-arrow-left-right"></i> Quản lý mượn/trả sách</h2>
            <a href="add.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Cho mượn sách
            </a>
        </div>
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php
                switch ($_GET['msg']) {
                    case 'added': echo 'Cho mượn sách thành công!'; break;
                    case 'returned': echo 'Trả sách thành công!'; break;
                }
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <div class="mb-3">
                    <input type="text" id="searchInput" class="form-control" placeholder="Tìm kiếm..." onkeyup="searchTable()">
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover" id="dataTable">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Độc giả</th>
                                <th>Số thẻ</th>
                                <th>Sách</th>
                                <th>Tác giả</th>
                                <th>Ngày mượn</th>
                                <th>Hạn trả</th>
                                <th>Ngày trả</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($borrow = $borrows->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $borrow['id']; ?></td>
                                <td><strong><?php echo $borrow['reader_name']; ?></strong></td>
                                <td><code><?php echo $borrow['card_number']; ?></code></td>
                                <td><?php echo $borrow['book_title']; ?></td>
                                <td><?php echo $borrow['author']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($borrow['borrow_date'])); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($borrow['due_date'])); ?></td>
                                <td>
                                    <?php echo $borrow['return_date'] ? date('d/m/Y', strtotime($borrow['return_date'])) : '-'; ?>
                                </td>
                                <td>
                                    <?php
                                    $badge_class = 'status-borrowed';
                                    $status_text = 'Đang mượn';
                                    
                                    if ($borrow['status'] == 'returned') {
                                        $badge_class = 'status-returned';
                                        $status_text = 'Đã trả';
                                    } elseif ($borrow['status'] == 'overdue') {
                                        $badge_class = 'status-overdue';
                                        $status_text = 'Quá hạn';
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($borrow['status'] != 'returned'): ?>
                                        <a href="return.php?id=<?php echo $borrow['id']; ?>" class="btn btn-success btn-sm">
                                            <i class="bi bi-check-circle"></i> Trả sách
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
