<?php
/**
 * File admin-logout-fancy.php
 * Đăng xuất admin với trang loading đẹp
 * (Tùy chọn - nếu muốn có hiệu ứng đẹp)
 */

session_start();

// Lưu thông tin để hiển thị
$admin_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Admin';

// Xóa session
unset($_SESSION['user_id']);
unset($_SESSION['username']);
unset($_SESSION['full_name']);
unset($_SESSION['role']);
session_destroy();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng xuất - Thư viện ĐH Hải Phòng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .logout-card {
            text-align: center;
            background: white;
            padding: 50px;
            border-radius: 20px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.4);
            max-width: 500px;
        }
        
        .logout-icon {
            width: 100px;
            height: 100px;
            margin: 0 auto 30px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.5s ease-in;
        }
        
        .logout-icon i {
            font-size: 50px;
            color: white;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #1e3c72;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 30px auto;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.5); }
            to { opacity: 1; transform: scale(1); }
        }
        
        h2 {
            color: #333;
            margin-bottom: 20px;
            animation: fadeIn 0.7s ease-in;
        }
        
        p {
            color: #666;
            animation: fadeIn 0.9s ease-in;
        }
    </style>
    
    <!-- Auto redirect sau 2 giây -->
    <meta http-equiv="refresh" content="2;url=admin-login.php?msg=logout">
</head>
<body>
    <div class="logout-card">
        <div class="logout-icon">
            <i class="bi bi-box-arrow-right"></i>
        </div>
        
        <h2>Đăng xuất thành công!</h2>
        <p>Tạm biệt, <strong><?php echo $admin_name; ?></strong></p>
        
        <div class="spinner"></div>
        
        <p class="text-muted">Đang chuyển đến trang đăng nhập...</p>
        
        <div class="mt-4">
            <a href="admin-login.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Quay lại ngay
            </a>
        </div>
    </div>

    <script>
        // Tự động redirect sau 2 giây
        setTimeout(function() {
            window.location.href = 'admin-login.php?msg=logout';
        }, 2000);
    </script>
</body>
</html>