<?php
require_once '../config/database.php';
check_login();

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int)$_GET['id'];

// Lấy thông tin phiếu mượn
$sql = "SELECT b.*, r.full_name as reader_name, bk.title as book_title 
        FROM borrows b
        JOIN readers r ON b.reader_id = r.id
        JOIN books bk ON b.book_id = bk.id
        WHERE b.id = $id AND b.status != 'returned'";

$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header("Location: index.php");
    exit();
}

$borrow = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $return_date = date('Y-m-d');
    
    // Cập nhật trạng thái trả sách
    $conn->query("UPDATE borrows SET status = 'returned', return_date = '$return_date' WHERE id = $id");
    
    // Tăng số lượng sách còn lại
    $conn->query("UPDATE books SET available = available + 1 WHERE id = " . $borrow['book_id']);
    
    header("Location: index.php?msg=returned");
    exit();
}

$page_title = 'Trả sách';
$base_url = '..';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-lg-6 mx-auto">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-check-circle"></i> Trả sách</h2>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Quay lại
            </a>
        </div>
        
        <div class="card form-card">
            <div class="card-body">
                <h5 class="card-title mb-4">Xác nhận trả sách</h5>
                
                <div class="mb-3">
                    <label class="form-label text-muted">Độc giả:</label>
                    <p class="fw-bold"><?php echo $borrow['reader_name']; ?></p>
                </div>
                
                <div class="mb-3">
                    <label class="form-label text-muted">Sách:</label>
                    <p class="fw-bold"><?php echo $borrow['book_title']; ?></p>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Ngày mượn:</label>
                        <p><?php echo date('d/m/Y', strtotime($borrow['borrow_date'])); ?></p>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted">Hạn trả:</label>
                        <p><?php echo date('d/m/Y', strtotime($borrow['due_date'])); ?></p>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label text-muted">Ngày trả thực tế:</label>
                    <p class="fw-bold text-primary"><?php echo date('d/m/Y'); ?></p>
                </div>
                
                <?php
                // Tính số ngày trễ
                $due_date = new DateTime($borrow['due_date']);
                $return_date = new DateTime();
                $diff = $due_date->diff($return_date);
                $days_late = 0;
                
                if ($return_date > $due_date) {
                    $days_late = $diff->days;
                }
                ?>
                
                <?php if ($days_late > 0): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong>Trả trễ <?php echo $days_late; ?> ngày!</strong>
                        <br>Vui lòng nhắc nhở độc giả về quy định trả sách đúng hạn.
                    </div>
                <?php else: ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle"></i> Trả sách đúng hạn
                    </div>
                <?php endif; ?>
                
                <?php if ($borrow['notes']): ?>
                    <div class="mb-3">
                        <label class="form-label text-muted">Ghi chú khi mượn:</label>
                        <p class="fst-italic"><?php echo $borrow['notes']; ?></p>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Hủy
                        </a>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Xác nhận trả sách
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>