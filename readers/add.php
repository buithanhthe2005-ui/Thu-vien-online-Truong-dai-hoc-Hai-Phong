<?php
require_once '../config/database.php';
check_login();

$page_title = 'Thêm độc giả';
$base_url = '..';

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = clean_input($_POST['full_name']);
    $email = clean_input($_POST['email']);
    $phone = clean_input($_POST['phone']);
    $address = clean_input($_POST['address']);
    $card_number = clean_input($_POST['card_number']);
    $status = clean_input($_POST['status']);
    
    // Validate
    if (empty($full_name) || empty($email) || empty($card_number)) {
        $error = 'Vui lòng điền đầy đủ thông tin bắt buộc!';
    } else {
        // Kiểm tra email và số thẻ đã tồn tại chưa
        $check_email = $conn->query("SELECT id FROM readers WHERE email = '$email'");
        $check_card = $conn->query("SELECT id FROM readers WHERE card_number = '$card_number'");
        
        if ($check_email->num_rows > 0) {
            $error = 'Email đã tồn tại!';
        } elseif ($check_card->num_rows > 0) {
            $error = 'Số thẻ đã tồn tại!';
        } else {
            $sql = "INSERT INTO readers (full_name, email, phone, address, card_number, status) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssss", $full_name, $email, $phone, $address, $card_number, $status);
            
            if ($stmt->execute()) {
                header("Location: index.php?msg=added");
                exit();
            } else {
                $error = 'Có lỗi xảy ra: ' . $conn->error;
            }
        }
    }
}

// Tạo số thẻ tự động
$result = $conn->query("SELECT card_number FROM readers ORDER BY id DESC LIMIT 1");
$last_card = $result->num_rows > 0 ? $result->fetch_assoc()['card_number'] : 'DG000';
$next_number = (int)substr($last_card, 2) + 1;
$suggested_card = 'DG' . str_pad($next_number, 3, '0', STR_PAD_LEFT);

include '../includes/header.php';
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-plus-circle"></i> Thêm độc giả mới</h2>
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
                        <label class="form-label">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="full_name" required>
                        <div class="invalid-feedback">Vui lòng nhập họ tên</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" required>
                            <div class="invalid-feedback">Vui lòng nhập email hợp lệ</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Số điện thoại</label>
                            <input type="tel" class="form-control" name="phone" pattern="[0-9]{10,11}">
                            <div class="invalid-feedback">Số điện thoại không hợp lệ</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Địa chỉ</label>
                        <textarea class="form-control" name="address" rows="2"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Số thẻ <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="card_number" 
                                   value="<?php echo $suggested_card; ?>" required>
                            <div class="form-text">Số thẻ đọc giả (duy nhất)</div>
                            <div class="invalid-feedback">Vui lòng nhập số thẻ</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Trạng thái</label>
                            <select class="form-select" name="status">
                                <option value="active" selected>Hoạt động</option>
                                <option value="inactive">Ngưng hoạt động</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Hủy
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Lưu độc giả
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