<?php
require_once 'config/database.php';

// Nếu đã đăng nhập admin, chuyển đến dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$debug_mode = false; // Đặt true để debug

// Xử lý đăng nhập Admin
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = clean_input($_POST['username']);
    $password = $_POST['password'];
    
    $sql = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        // Debug mode
        if ($debug_mode) {
            $error = "DEBUG INFO:<br>";
            $error .= "- Username found: YES<br>";
            $error .= "- Password hash in DB: " . substr($user['password'], 0, 30) . "...<br>";
            $error .= "- Input password: " . $password . "<br>";
            $error .= "- Verify result: " . (password_verify($password, $user['password']) ? 'TRUE' : 'FALSE');
        }
        
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            
            header("Location: dashboard.php");
            exit();
        } else {
            if (!$debug_mode) {
                $error = 'Tên đăng nhập hoặc mật khẩu không đúng!';
            }
        }
    } else {
        if ($debug_mode) {
            $error = "DEBUG: Username '$username' không tồn tại trong database!";
        } else {
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập Quản trị - Thư viện ĐH Hải Phòng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .admin-login-container {
            max-width: 450px;
            margin: 0 auto;
        }
        
        .admin-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.4);
            overflow: hidden;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
            position: relative;
        }
        
        .admin-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><rect width="100" height="100" fill="none"/><circle cx="50" cy="50" r="40" stroke="white" stroke-width="1" fill="none" opacity="0.1"/></svg>');
            opacity: 0.1;
        }
        
        .admin-icon {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            position: relative;
        }
        
        .admin-icon i {
            font-size: 40px;
        }
        
        .admin-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .admin-subtitle {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .admin-body {
            padding: 40px 30px;
            background: white;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-control {
            border-radius: 10px;
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            font-size: 15px;
        }
        
        .form-control:focus {
            border-color: #2a5298;
            box-shadow: 0 0 0 0.2rem rgba(42, 82, 152, 0.25);
        }
        
        .input-group-text {
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-right: none;
            border-radius: 10px 0 0 10px;
        }
        
        .input-group .form-control {
            border-left: none;
            border-radius: 0 10px 10px 0;
        }
        
        .btn-admin {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-weight: 600;
            font-size: 16px;
            color: white;
            transition: all 0.3s;
        }
        
        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(30, 60, 114, 0.3);
            color: white;
        }
        
        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 25px 0;
        }
        
        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #ddd;
        }
        
        .divider span {
            padding: 0 15px;
            color: #999;
            font-size: 13px;
        }
        
        .alert-custom {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: white;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .back-link a:hover {
            color: #ffd700;
        }
        
        .security-badge {
            display: inline-flex;
            align-items: center;
            background: #f8f9fa;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 12px;
            color: #666;
            margin-top: 15px;
        }
        
        .security-badge i {
            margin-right: 5px;
            color: #28a745;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="admin-login-container">
            <div class="admin-card">
                <div class="admin-header">
                    <div class="admin-icon">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <h1 class="admin-title">Quản trị hệ thống</h1>
                    <p class="admin-subtitle">Thư viện Đại học Hải Phòng</p>
                </div>
                
                <div class="admin-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-custom alert-dismissible fade show">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="bi bi-person-badge"></i> Tên đăng nhập
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-person"></i>
                                </span>
                                <input type="text" class="form-control" name="username" 
                                       placeholder="Nhập tên đăng nhập" required autofocus>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">
                                <i class="bi bi-key-fill"></i> Mật khẩu
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password" class="form-control" name="password" 
                                       placeholder="Nhập mật khẩu" required id="passwordInput">
                            </div>
                        </div>
                        
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="showPassword">
                            <label class="form-check-label" for="showPassword" style="font-size: 14px;">
                                Hiển thị mật khẩu
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-admin w-100">
                            <i class="bi bi-box-arrow-in-right"></i> Đăng nhập
                        </button>
                    </form>
                    
                    <div class="divider">
                        <span>Hoặc</span>
                    </div>
                    
                    <a href="login.php" class="btn btn-outline-secondary w-100" style="border-radius: 10px;">
                        <i class="bi bi-person"></i> Đăng nhập với tài khoản người dùng
                    </a>
                    
                    <div class="text-center">
                        <span class="security-badge">
                            <i class="bi bi-shield-check"></i>
                            Kết nối được bảo mật
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="back-link">
                <a href="user/index.php">
                    <i class="bi bi-arrow-left"></i> Quay lại trang chủ
                </a>
            </div>
            
            <div class="text-center mt-3">
                <small style="color: rgba(255,255,255,0.7);">
                    © 2024 Thư viện Đại học Hải Phòng. All rights reserved.
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show/Hide password
        document.getElementById('showPassword').addEventListener('change', function() {
            const passwordInput = document.getElementById('passwordInput');
            passwordInput.type = this.checked ? 'text' : 'password';
        });
        
        // Auto dismiss alerts
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>