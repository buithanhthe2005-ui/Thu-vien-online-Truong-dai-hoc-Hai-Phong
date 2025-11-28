<?php
require_once '../config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['reader_id'])) {
    header("Location: login.php");
    exit();
}

$reader_id = $_SESSION['reader_id'];
$page_title = 'Thông tin cá nhân';
$success = '';
$error = '';

// Lấy thông tin người dùng
$sql = "SELECT * FROM readers WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $reader_id);
$stmt->execute();
$reader = $stmt->get_result()->fetch_assoc();

// Xử lý cập nhật thông tin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_info'])) {
    $full_name = clean_input($_POST['full_name']);
    $email = clean_input($_POST['email']);
    $phone = clean_input($_POST['phone']);
    $address = clean_input($_POST['address']);
    
    // Kiểm tra email trùng
    $check = $conn->query("SELECT id FROM readers WHERE email = '$email' AND id != $reader_id");
    if ($check->num_rows > 0) {
        $error = 'Email đã được sử dụng bởi tài khoản khác!';
    } else {
        $sql = "UPDATE readers SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $full_name, $email, $phone, $address, $reader_id);
        
        if ($stmt->execute()) {
            $success = 'Cập nhật thông tin thành công!';
            $_SESSION['reader_name'] = $full_name;
            // Refresh data
            $stmt = $conn->prepare("SELECT * FROM readers WHERE id = ?");
            $stmt->bind_param("i", $reader_id);
            $stmt->execute();
            $reader = $stmt->get_result()->fetch_assoc();
        } else {
            $error = 'Có lỗi xảy ra: ' . $conn->error;
        }
    }
}

// Xử lý đổi mật khẩu
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (!password_verify($current_password, $reader['password'])) {
        $error = 'Mật khẩu hiện tại không đúng!';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Mật khẩu mới không khớp!';
    } elseif (strlen($new_password) < 6) {
        $error = 'Mật khẩu mới phải có ít nhất 6 ký tự!';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $sql = "UPDATE readers SET password = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $hashed_password, $reader_id);
        
        if ($stmt->execute()) {
            $success = 'Đổi mật khẩu thành công!';
        } else {
            $error = 'Có lỗi xảy ra khi đổi mật khẩu!';
        }
    }
}

// Thống kê
$stats = [];

// Đang mượn
$result = $conn->query("SELECT COUNT(*) as total FROM borrows WHERE reader_id = $reader_id AND status IN ('borrowed', 'overdue')");
$stats['borrowing'] = $result->fetch_assoc()['total'];

// Đã trả
$result = $conn->query("SELECT COUNT(*) as total FROM borrows WHERE reader_id = $reader_id AND status = 'returned'");
$stats['returned'] = $result->fetch_assoc()['total'];

// Quá hạn
$result = $conn->query("SELECT COUNT(*) as total FROM borrows WHERE reader_id = $reader_id AND status = 'overdue'");
$stats['overdue'] = $result->fetch_assoc()['total'];

include 'header.php';
?>

<div class="container py-5">
    <h2 class="fw-bold mb-4">
        <i class="bi bi-person-circle"></i> Thông tin cá nhân
    </h2>
    
    <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle"></i> <?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <div class="avatar-circle mb-3">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-1"><?php echo $reader['full_name']; ?></h5>
                    <p class="text-muted small mb-3"><?php echo $reader['username']; ?></p>
                    <span class="badge <?php echo $reader['status'] == 'active' ? 'bg-success' : 'bg-secondary'; ?> mb-3">
                        <?php echo $reader['status'] == 'active' ? 'Hoạt động' : 'Ngưng hoạt động'; ?>
                    </span>
                    
                    <div class="text-start mt-4">
                        <p class="mb-2">
                            <i class="bi bi-credit-card text-primary"></i>
                            <strong>Số thẻ:</strong><br>
                            <code class="ms-4"><?php echo $reader['card_number']; ?></code>
                        </p>
                        <p class="mb-0">
                            <i class="bi bi-calendar-check text-success"></i>
                            <strong>Ngày đăng ký:</strong><br>
                            <span class="ms-4"><?php echo date('d/m/Y', strtotime($reader['created_at'])); ?></span>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Thống kê -->
            <div class="card border-0 shadow-sm mt-3">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Thống kê mượn sách</h6>
                    
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Đang mượn:</span>
                        <span class="badge bg-warning text-dark"><?php echo $stats['borrowing']; ?></span>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Đã trả:</span>
                        <span class="badge bg-success"><?php echo $stats['returned']; ?></span>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Quá hạn:</span>
                        <span class="badge bg-danger"><?php echo $stats['overdue']; ?></span>
                    </div>
                    
                    <hr>
                    
                    <a href="my-borrows.php" class="btn btn-sm btn-outline-primary w-100">
                        <i class="bi bi-book"></i> Xem sách của tôi
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-lg-9">
            <!-- Tabs -->
            <ul class="nav nav-tabs mb-4" id="profileTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="info-tab" data-bs-toggle="tab" 
                            data-bs-target="#info" type="button">
                        <i class="bi bi-person"></i> Thông tin cá nhân
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="password-tab" data-bs-toggle="tab" 
                            data-bs-target="#password" type="button">
                        <i class="bi bi-key"></i> Đổi mật khẩu
                    </button>
                </li>
            </ul>
            
            <div class="tab-content" id="profileTabContent">
                <!-- Thông tin cá nhân -->
                <div class="tab-pane fade show active" id="info">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="fw-bold mb-4">Cập nhật thông tin</h5>
                            
                            <form method="POST" action="" class="needs-validation" novalidate>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Họ và tên <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="full_name" 
                                               value="<?php echo $reader['full_name']; ?>" required>
                                        <div class="invalid-feedback">Vui lòng nhập họ tên</div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Tên đăng nhập</label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo $reader['username']; ?>" disabled>
                                        <small class="text-muted">Không thể thay đổi tên đăng nhập</small>
                                    </div>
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
                                               value="<?php echo $reader['phone']; ?>">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Địa chỉ</label>
                                    <textarea class="form-control" name="address" rows="3"><?php echo $reader['address']; ?></textarea>
                                </div>
                                
                                <div class="text-end">
                                    <button type="submit" name="update_info" class="btn btn-primary">
                                        <i class="bi bi-save"></i> Lưu thay đổi
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Đổi mật khẩu -->
                <div class="tab-pane fade" id="password">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="fw-bold mb-4">Đổi mật khẩu</h5>
                            
                            <form method="POST" action="" class="needs-validation" novalidate>
                                <div class="mb-3">
                                    <label class="form-label">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" name="current_password" required>
                                    <div class="invalid-feedback">Vui lòng nhập mật khẩu hiện tại</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Mật khẩu mới <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" name="new_password" 
                                           minlength="6" required>
                                    <small class="text-muted">Ít nhất 6 ký tự</small>
                                    <div class="invalid-feedback">Mật khẩu phải có ít nhất 6 ký tự</div>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" name="confirm_password" 
                                           minlength="6" required>
                                    <div class="invalid-feedback">Vui lòng xác nhận mật khẩu</div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i>
                                    <strong>Lưu ý:</strong> Sau khi đổi mật khẩu, bạn có thể tiếp tục sử dụng ngay mà không cần đăng nhập lại.
                                </div>
                                
                                <div class="text-end">
                                    <button type="submit" name="change_password" class="btn btn-warning">
                                        <i class="bi bi-key"></i> Đổi mật khẩu
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}

.avatar-circle i {
    font-size: 50px;
    color: white;
}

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

.nav-tabs .nav-link:hover {
    border-bottom-color: #7c3aed;
}

.card {
    border-radius: 15px;
}
</style>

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

// Check password match
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form[action=""]');
    if (form) {
        form.addEventListener('submit', function(e) {
            const newPass = document.querySelector('input[name="new_password"]');
            const confirmPass = document.querySelector('input[name="confirm_password"]');
            
            if (newPass && confirmPass && newPass.value !== confirmPass.value) {
                e.preventDefault();
                alert('Mật khẩu mới và xác nhận mật khẩu không khớp!');
                confirmPass.focus();
            }
        });
    }
});
</script>

<?php include 'footer.php'; ?>