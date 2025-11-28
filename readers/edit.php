<?php
require_once '../config/database.php';
check_login();

$page_title = 'Sửa thông tin độc giả';
$base_url = '..';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int)$_GET['id'];

// Lấy thông tin độc giả
$result = $conn->query("SELECT * FROM readers WHERE id = $id");
if ($result->num_rows == 0) {
    header("Location: index.php");
    exit();
}
$reader = $result->fetch_assoc();

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = clean_input($_POST['full_name']);
    $email = clean_input($_POST['email']);
    $phone = clean_input($_POST['phone']);
    $address = clean_input($_POST['address']);
    $card_number = clean_input($_POST['card_number']);
    $status = clean_input($_POST['status']);
    
    if (empty($full_name) || empty($email) || empty($card_number)) {
        $error = 'Vui lòng điền đầy đủ thông tin bắt buộc!';
    } else {
        // Kiểm tra email và số thẻ trùng (trừ bản thân)
        $check_email = $conn->query("SELECT id FROM readers WHERE email = '$email' AND id != $id");
        $check_card = $conn->query("SELECT id FROM readers WHERE card_number = '$card_number' AND id != $id");
        
        if ($check_email->num_rows > 0) {
            $error = 'Email đã tồn tại!';
        } elseif ($check_card->num_rows > 0) {
            $error = 'Số thẻ đã tồn tại!';
        } else {
            $sql = "UPDATE readers SET 
                    full_name = ?, email = ?, phone = ?, address = ?, 
                    card_number = ?, status = ? 
                    WHERE id = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssi", $full_name, $email, $phone, $address, $card_number, $status, $id);
            
            if ($stmt->execute()) {
                header("Location: index.php?msg=updated");
                exit();
            } else {
                $error = 'Có lỗi xảy ra: ' . $conn->error;
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-pencil"></i> Sửa thông tin độc giả</h2>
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
                        <input type="text" class="form-control" name="full_name" 
                               value="<?php echo $reader['full_name']; ?>" required>
                        <div class="invalid-feedback">Vui lòng nhập họ tên</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" 
                                   value="<?php echo $reader['email']; ?>" required>
                            <div class="invalid-feedback">Vui lòng nhập email hợp lệ</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Số điện thoại</label>
                            <input type="tel" class="form-control" name="phone" 
                                   value="<?php echo $reader['phone']; ?>" pattern="[0-9]{10,11}">
                            <div class="invalid-feedback">Số điện thoại không hợp lệ</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Địa chỉ</label>
                        <textarea class="form-control" name="address" rows="2"><?php echo $reader['address']; ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Số thẻ <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="card_number" 
                                   value="<?php echo $reader['card_number']; ?>" required>
                            <div class="form-text">Số thẻ đọc giả (duy nhất)</div>
                            <div class="invalid-feedback">Vui lòng nhập số thẻ</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Trạng thái</label>
                            <select class="form-select" name="status">
                                <option value="active" <?php echo $reader['status'] == 'active' ? 'selected' : ''; ?>>
                                    Hoạt động
                                </option>
                                <option value="inactive" <?php echo $reader['status'] == 'inactive' ? 'selected' : ''; ?>>
                                    Ngưng hoạt động
                                </option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <small>
                            <i class="bi bi-info-circle"></i>
                            <strong>Ngày đăng ký:</strong> <?php echo date('d/m/Y H:i', strtotime($reader['created_at'])); ?>
                        </small>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Hủy
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Cập nhật
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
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