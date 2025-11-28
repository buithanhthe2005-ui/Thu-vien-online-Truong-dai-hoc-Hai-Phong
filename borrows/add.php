<?php
require_once '../config/database.php';
check_login();

$page_title = 'Cho mượn sách';
$base_url = '..';

// Lấy danh sách độc giả đang hoạt động
$readers = $conn->query("SELECT * FROM readers WHERE status='active' ORDER BY full_name");

// Lấy danh sách sách còn
$books = $conn->query("SELECT * FROM books WHERE available > 0 ORDER BY title");

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $reader_id = (int)$_POST['reader_id'];
    $book_id = (int)$_POST['book_id'];
    $borrow_date = clean_input($_POST['borrow_date']);
    $due_date = clean_input($_POST['due_date']);
    $notes = clean_input($_POST['notes']);
    
    // Kiểm tra sách còn không
    $check = $conn->query("SELECT available FROM books WHERE id = $book_id");
    $book = $check->fetch_assoc();
    
    if ($book['available'] <= 0) {
        $error = 'Sách này đã hết!';
    } else {
        // Thêm phiếu mượn
        $sql = "INSERT INTO borrows (reader_id, book_id, borrow_date, due_date, notes, status) 
                VALUES (?, ?, ?, ?, ?, 'borrowed')";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iisss", $reader_id, $book_id, $borrow_date, $due_date, $notes);
        
        if ($stmt->execute()) {
            // Giảm số lượng sách còn lại
            $conn->query("UPDATE books SET available = available - 1 WHERE id = $book_id");
            
            header("Location: index.php?msg=added");
            exit();
        } else {
            $error = 'Có lỗi xảy ra: ' . $conn->error;
        }
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-plus-circle"></i> Cho mượn sách</h2>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Quay lại
            </a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card form-card">
            <div class="card-body">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label class="form-label">Độc giả <span class="text-danger">*</span></label>
                        <select class="form-select" name="reader_id" required>
                            <option value="">-- Chọn độc giả --</option>
                            <?php while ($reader = $readers->fetch_assoc()): ?>
                                <option value="<?php echo $reader['id']; ?>">
                                    <?php echo $reader['full_name']; ?> (<?php echo $reader['card_number']; ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <div class="invalid-feedback">Vui lòng chọn độc giả</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Sách <span class="text-danger">*</span></label>
                        <select class="form-select" name="book_id" required>
                            <option value="">-- Chọn sách --</option>
                            <?php while ($book = $books->fetch_assoc()): ?>
                                <option value="<?php echo $book['id']; ?>">
                                    <?php echo $book['title']; ?> - <?php echo $book['author']; ?> (Còn: <?php echo $book['available']; ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <div class="invalid-feedback">Vui lòng chọn sách</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Ngày mượn <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="borrow_date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                            <div class="invalid-feedback">Vui lòng chọn ngày mượn</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Hạn trả <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="due_date" 
                                   value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" required>
                            <div class="invalid-feedback">Vui lòng chọn hạn trả</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Ghi chú</label>
                        <textarea class="form-control" name="notes" rows="3"></textarea>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Hủy
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Cho mượn
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
(function () {
    'use strict';
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>

<?php include '../includes/footer.php'; ?>