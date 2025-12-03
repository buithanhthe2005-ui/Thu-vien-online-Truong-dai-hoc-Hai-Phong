<?php
session_start();
require_once '../config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['reader_id'])) {
    header("Location: ../login.php");
    exit();
}

$reader_id = $_SESSION['reader_id'];

// Lấy thông tin độc giả
$sql = "SELECT * FROM readers WHERE id = $reader_id";
$reader = $conn->query($sql)->fetch_assoc();

if (!$reader) {
    header("Location: logout.php");
    exit();
}

// THỐNG KÊ MƯỢN SÁCH - ĐỒNG BỘ VỚI TẤT CẢ TRẠNG THÁI
$stats = [
    'pending' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE reader_id=$reader_id AND status='pending'")->fetch_assoc()['c'],
    'borrowed' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE reader_id=$reader_id AND status='borrowed'")->fetch_assoc()['c'],
    'overdue' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE reader_id=$reader_id AND status='overdue'")->fetch_assoc()['c'],
    'returned' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE reader_id=$reader_id AND status='returned'")->fetch_assoc()['c'],
    'cancelled' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE reader_id=$reader_id AND status='cancelled'")->fetch_assoc()['c'],
];

// Tổng số lượt mượn (tất cả trạng thái)
$total_borrows = array_sum($stats);

// Xử lý cập nhật thông tin
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_info'])) {
        // Cập nhật thông tin cá nhân
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        
        // Validate
        if (empty($full_name) || empty($email)) {
            $error = "Họ tên và email không được để trống!";
        } else {
            // Kiểm tra email trùng (trừ email của chính mình)
            $check_email = $conn->query("SELECT id FROM readers WHERE email='$email' AND id != $reader_id");
            if ($check_email->num_rows > 0) {
                $error = "Email này đã được sử dụng bởi tài khoản khác!";
            } else {
                // Cập nhật
                $update_sql = "UPDATE readers 
                              SET full_name = '$full_name',
                                  email = '$email',
                                  phone = '$phone',
                                  address = '$address'
                              WHERE id = $reader_id";
                
                if ($conn->query($update_sql)) {
                    // Cập nhật session
                    $_SESSION['reader_name'] = $full_name;
                    $reader = $conn->query("SELECT * FROM readers WHERE id = $reader_id")->fetch_assoc();
                    $success = "✅ Cập nhật thông tin thành công!";
                } else {
                    $error = "❌ Lỗi khi cập nhật thông tin!";
                }
            }
        }
    } elseif (isset($_POST['change_password'])) {
        // Đổi mật khẩu
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = "Vui lòng điền đầy đủ thông tin!";
        } elseif (strlen($new_password) < 6) {
            $error = "Mật khẩu mới phải có ít nhất 6 ký tự!";
        } elseif ($new_password !== $confirm_password) {
            $error = "Mật khẩu mới và xác nhận không khớp!";
        } else {
            // Kiểm tra mật khẩu hiện tại
            if (password_verify($current_password, $reader['password'])) {
                // Hash mật khẩu mới
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                $update_sql = "UPDATE readers SET password = '$hashed_password' WHERE id = $reader_id";
                
                if ($conn->query($update_sql)) {
                    $success = "✅ Đổi mật khẩu thành công!";
                } else {
                    $error = "❌ Lỗi khi đổi mật khẩu!";
                }
            } else {
                $error = "❌ Mật khẩu hiện tại không đúng!";
            }
        }
    }
}

include 'header.php';
?>

<div class="container mt-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 mb-4">
            <div class="card shadow">
                <div class="card-body text-center">
                    <!-- Avatar -->
                    <div class="avatar-circle mb-3">
                        <i class="bi bi-person-circle"></i>
                    </div>
                    
                    <h5 class="mb-1"><?php echo htmlspecialchars($reader['full_name']); ?></h5>
                    <p class="text-muted mb-2">
                        <small>@<?php echo htmlspecialchars($reader['username']); ?></small>
                    </p>
                    
                    <!-- Trạng thái -->
                    <span class="badge <?php echo $reader['status'] == 'active' ? 'bg-success' : 'bg-danger'; ?> mb-3">
                        <i class="bi bi-circle-fill"></i>
                        <?php echo $reader['status'] == 'active' ? 'Hoạt động' : 'Ngưng hoạt động'; ?>
                    </span>
                    
                    <hr>
                    
                    <!-- Thông tin -->
                    <div class="info-item mb-2">
                        <i class="bi bi-credit-card text-primary"></i>
                        <small class="text-muted d-block">Số thẻ</small>
                        <strong><?php echo htmlspecialchars($reader['card_number']); ?></strong>
                    </div>
                    
                    <div class="info-item mb-3">
                        <i class="bi bi-calendar-check text-success"></i>
                        <small class="text-muted d-block">Ngày đăng ký</small>
                        <strong><?php echo date('d/m/Y', strtotime($reader['created_at'])); ?></strong>
                    </div>
                    
                    <hr>
                    
                    <!-- Thống kê mượn sách -->
                    <h6 class="mb-3"><i class="bi bi-graph-up"></i> Thống kê mượn sách</h6>
                    
                    <div class="stats-item mb-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">
                                <i class="bi bi-clock-history text-info"></i> Chờ lấy
                            </span>
                            <span class="badge bg-info"><?php echo $stats['pending']; ?></span>
                        </div>
                    </div>
                    
                    <div class="stats-item mb-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">
                                <i class="bi bi-book text-primary"></i> Đang mượn
                            </span>
                            <span class="badge bg-primary"><?php echo $stats['borrowed']; ?></span>
                        </div>
                    </div>
                    
                    <div class="stats-item mb-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">
                                <i class="bi bi-exclamation-triangle text-danger"></i> Quá hạn
                            </span>
                            <span class="badge bg-danger"><?php echo $stats['overdue']; ?></span>
                        </div>
                    </div>
                    
                    <div class="stats-item mb-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">
                                <i class="bi bi-check-circle text-success"></i> Đã trả
                            </span>
                            <span class="badge bg-success"><?php echo $stats['returned']; ?></span>
                        </div>
                    </div>
                    
                    <div class="stats-item mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">
                                <i class="bi bi-x-circle text-secondary"></i> Đã hủy
                            </span>
                            <span class="badge bg-secondary"><?php echo $stats['cancelled']; ?></span>
                        </div>
                    </div>
                    
                    <div class="alert alert-light py-2 mb-0">
                        <small>
                            <strong>Tổng:</strong> 
                            <span class="badge bg-dark"><?php echo $total_borrows; ?> lượt</span>
                        </small>
                    </div>
                    
                    <hr>
                    
                    <a href="my-borrows.php" class="btn btn-sm btn-primary w-100">
                        <i class="bi bi-list-ul"></i> Xem sách của tôi
                    </a>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-md-9">
            <!-- Thông báo -->
            <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Card thông tin -->
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-person-badge"></i> Thông tin cá nhân</h5>
                </div>
                <div class="card-body">
                    <!-- Tabs -->
                    <ul class="nav nav-tabs mb-4" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#info">
                                <i class="bi bi-person"></i> Thông tin cá nhân
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#password">
                                <i class="bi bi-key"></i> Đổi mật khẩu
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Tab Thông tin cá nhân -->
                        <div class="tab-pane fade show active" id="info">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><strong>Họ và tên:</strong></label>
                                        <input type="text" name="full_name" class="form-control" 
                                               value="<?php echo htmlspecialchars($reader['full_name']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><strong>Tên đăng nhập:</strong></label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo htmlspecialchars($reader['username']); ?>" 
                                               disabled>
                                        <small class="text-muted">Không thể thay đổi</small>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><strong>Email:</strong></label>
                                        <input type="email" name="email" class="form-control" 
                                               value="<?php echo htmlspecialchars($reader['email']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><strong>Số điện thoại:</strong></label>
                                        <input type="text" name="phone" class="form-control" 
                                               value="<?php echo htmlspecialchars($reader['phone']); ?>">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label"><strong>Địa chỉ:</strong></label>
                                    <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($reader['address']); ?></textarea>
                                </div>
                                
                                <button type="submit" name="update_info" class="btn btn-primary">
                                    <i class="bi bi-save"></i> Lưu thay đổi
                                </button>
                            </form>
                        </div>

                        <!-- Tab Đổi mật khẩu -->
                        <div class="tab-pane fade" id="password">
                            <form method="POST">
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i>
                                    <strong>Lưu ý:</strong> Mật khẩu phải có ít nhất 6 ký tự.
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label"><strong>Mật khẩu hiện tại:</strong></label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label"><strong>Mật khẩu mới:</strong></label>
                                    <input type="password" name="new_password" class="form-control" 
                                           minlength="6" required>
                                    <small class="text-muted">Tối thiểu 6 ký tự</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label"><strong>Xác nhận mật khẩu mới:</strong></label>
                                    <input type="password" name="confirm_password" class="form-control" 
                                           minlength="6" required>
                                </div>
                                
                                <button type="submit" name="change_password" class="btn btn-warning">
                                    <i class="bi bi-key"></i> Đổi mật khẩu
                                </button>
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
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}
.avatar-circle i {
    font-size: 4rem;
    color: white;
}
.info-item, .stats-item {
    padding: 8px 0;
}
.stats-item:hover {
    background: #f8f9fa;
    border-radius: 5px;
    padding: 8px;
}
.card {
    border: none;
    border-radius: 15px;
}
.nav-tabs .nav-link {
    color: #495057;
    border: none;
    border-bottom: 3px solid transparent;
}
.nav-tabs .nav-link:hover {
    border-bottom: 3px solid #dee2e6;
}
.nav-tabs .nav-link.active {
    color: #007bff;
    border-bottom: 3px solid #007bff;
    background: transparent;
}
</style>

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

<?php include 'footer.php'; ?>