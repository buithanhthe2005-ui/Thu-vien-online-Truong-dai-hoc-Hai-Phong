<?php
require_once 'config/database.php';

// Kiểm tra đăng nhập Admin
if (!isset($_SESSION['user_id'])) {
    header("Location: admin-login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$page_title = 'Thông tin cá nhân';
$base_url = '.';
$success = '';
$error = '';

// Lấy thông tin admin
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

// Xử lý cập nhật thông tin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_info'])) {
    $full_name = clean_input($_POST['full_name']);
    $email = clean_input($_POST['email']);
    
    // Kiểm tra email trùng
    $check = $conn->query("SELECT id FROM users WHERE email = '$email' AND id != $user_id");
    if ($check->num_rows > 0) {
        $error = 'Email đã được sử dụng bởi tài khoản khác!';
    } else {
        $sql = "UPDATE users SET full_name = ?, email = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $full_name, $email, $user_id);
        
        if ($stmt->execute()) {
            $success = 'Cập nhật thông tin thành công!';
            $_SESSION['full_name'] = $full_name;
            
            // Refresh data
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $admin = $stmt->get_result()->fetch_assoc();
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
    
    if (!password_verify($current_password, $admin['password'])) {
        $error = 'Mật khẩu hiện tại không đúng!';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Mật khẩu mới không khớp!';
    } elseif (strlen($new_password) < 6) {
        $error = 'Mật khẩu mới phải có ít nhất 6 ký tự!';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $hashed_password, $user_id);
        
        if ($stmt->execute()) {
            $success = 'Đổi mật khẩu thành công!';
        } else {
            $error = 'Có lỗi xảy ra khi đổi mật khẩu!';
        }
    }
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-person-circle"></i> Thông tin cá nhân</h2>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Quay lại Dashboard
            </a>
        </div>
        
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
    </div>
</div>

<div class="row">
    <!-- Sidebar -->
    <div class="col-lg-3 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <div class="admin-avatar mb-3">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <h5 class="fw-bold mb-1"><?php echo $admin['full_name']; ?></h5>
                <p class="text-muted small mb-3">@<?php echo $admin['username']; ?></p>
                <span class="badge bg-primary mb-3">
                    <?php echo ucfirst($admin['role']); ?>
                </span>
                
                <div class="text-start mt-4">
                    <p class="mb-2">
                        <i class="bi bi-envelope text-primary"></i>
                        <strong>Email:</strong><br>
                        <span class="ms-4 small"><?php echo $admin['email']; ?></span>
                    </p>
                    <p class="mb-0">
                        <i class="bi bi-calendar-check text-success"></i>
                        <strong>Ngày tạo:</strong><br>
                        <span class="ms-4 small"><?php echo date('d/m/Y', strtotime($admin['created_at'])); ?></span>
                    </p>
                </div>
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
                <div class="card">
                    <div class="card-body">
                        <h5 class="fw-bold mb-4">Cập nhật thông tin</h5>
                        
                        <form method="POST" action="" class="needs-validation" novalidate>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Họ và tên <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="full_name" 
                                           value="<?php echo $admin['full_name']; ?>" required>
                                    <div class="invalid-feedback">Vui lòng nhập họ tên</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tên đăng nhập</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo $admin['username']; ?>" disabled>
                                    <small class="text-muted">Không thể thay đổi tên đăng nhập</small>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" name="email" 
                                       value="<?php echo $admin['email']; ?>" required>
                                <div class="invalid-feedback">Vui lòng nhập email hợp lệ</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Vai trò</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo ucfirst($admin['role']); ?>" disabled>
                                <small class="text-muted">Không thể thay đổi vai trò</small>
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
                <div class="card">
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
                            
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i>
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

<style>
.admin-avatar {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}

.admin-avatar i {
    font-size: 50px;
    color: white;
}

.nav-tabs .nav-link {
    color: #666;
    border: none;
    border-bottom: 3px solid transparent;
}

.nav-tabs .nav-link.active {
    color: #0d6efd;
    border-bottom-color: #0d6efd;
    background: none;
}

.nav-tabs .nav-link:hover {
    border-bottom-color: #6c757d;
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
</script>

<?php include 'includes/footer.php'; ?>