<?php
/**
 * File tạo/cập nhật password admin
 * Chạy file này 1 lần để tạo password mới
 * Sau đó XÓA file này đi để bảo mật
 */

require_once 'config/database.php';

// Mật khẩu mới cho admin
$new_password = 'admin123';
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

// Kiểm tra xem có admin chưa
$check = $conn->query("SELECT * FROM users WHERE username = 'admin'");

if ($check->num_rows > 0) {
    // Đã có admin, cập nhật password
    $sql = "UPDATE users SET password = ? WHERE username = 'admin'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $hashed_password);
    
    if ($stmt->execute()) {
        echo "<div style='padding: 20px; background: #d4edda; color: #155724; border-radius: 5px; margin: 20px; font-family: Arial;'>";
        echo "<h2>✅ Cập nhật password thành công!</h2>";
        echo "<p><strong>Username:</strong> admin</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
        echo "<p><strong>Password Hash:</strong> " . $hashed_password . "</p>";
        echo "<hr>";
        echo "<p style='color: red;'><strong>⚠️ QUAN TRỌNG:</strong> Hãy XÓA file này ngay sau khi cập nhật!</p>";
        echo "</div>";
    } else {
        echo "<div style='padding: 20px; background: #f8d7da; color: #721c24; border-radius: 5px; margin: 20px; font-family: Arial;'>";
        echo "<h2>❌ Lỗi cập nhật password!</h2>";
        echo "<p>Error: " . $conn->error . "</p>";
        echo "</div>";
    }
} else {
    // Chưa có admin, tạo mới
    $full_name = "Quản trị viên";
    $email = "admin@library.com";
    $role = "admin";
    
    $sql = "INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $username, $hashed_password, $full_name, $email, $role);
    
    $username = 'admin';
    
    if ($stmt->execute()) {
        echo "<div style='padding: 20px; background: #d4edda; color: #155724; border-radius: 5px; margin: 20px; font-family: Arial;'>";
        echo "<h2>✅ Tạo tài khoản admin thành công!</h2>";
        echo "<p><strong>Username:</strong> admin</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
        echo "<p><strong>Email:</strong> admin@library.com</p>";
        echo "<hr>";
        echo "<p style='color: red;'><strong>⚠️ QUAN TRỌNG:</strong> Hãy XÓA file này ngay!</p>";
        echo "</div>";
    } else {
        echo "<div style='padding: 20px; background: #f8d7da; color: #721c24; border-radius: 5px; margin: 20px; font-family: Arial;'>";
        echo "<h2>❌ Lỗi tạo tài khoản!</h2>";
        echo "<p>Error: " . $conn->error . "</p>";
        echo "</div>";
    }
}

// Test verify password
echo "<div style='padding: 20px; background: #cfe2ff; color: #084298; border-radius: 5px; margin: 20px; font-family: Arial;'>";
echo "<h3>🔍 Test verify password:</h3>";

$test_password = 'admin123';
$result = $conn->query("SELECT password FROM users WHERE username = 'admin'");
if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    $db_password = $user['password'];
    
    if (password_verify($test_password, $db_password)) {
        echo "<p style='color: green;'>✅ Verify thành công! Password đúng.</p>";
    } else {
        echo "<p style='color: red;'>❌ Verify thất bại! Password không khớp.</p>";
    }
    
    echo "<p><strong>Password trong DB:</strong> " . substr($db_password, 0, 30) . "...</p>";
} else {
    echo "<p style='color: red;'>❌ Không tìm thấy user admin!</p>";
}
echo "</div>";

echo "<div style='padding: 20px; background: #fff3cd; color: #856404; border-radius: 5px; margin: 20px; font-family: Arial;'>";
echo "<h3>📋 Hướng dẫn:</h3>";
echo "<ol>";
echo "<li>Nếu thấy thông báo thành công ở trên</li>";
echo "<li>Thử đăng nhập với: <strong>admin / admin123</strong></li>";
echo "<li>Sau khi đăng nhập thành công, <strong style='color: red;'>XÓA NGAY file này</strong></li>";
echo "</ol>";
echo "</div>";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tạo Admin Password</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px;
        }
        .btn:hover {
            background: #0056b3;
        }
        .btn-danger {
            background: #dc3545;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .text-center {
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Công cụ quản lý Admin Password</h1>
        
        <div class="text-center" style="margin-top: 30px;">
            <a href="admin-login.php" class="btn">Đến trang đăng nhập Admin</a>
            <a href="login.php" class="btn">Đến trang đăng nhập User</a>
        </div>
        
        <div style="margin-top: 30px; padding: 20px; background: #f8d7da; color: #721c24; border-radius: 5px;">
            <h3>⚠️ BẢO MẬT QUAN TRỌNG:</h3>
            <p><strong>SAU KHI SỬ DỤNG, PHẢI XÓA FILE NÀY NGAY!</strong></p>
            <p>File này chứa code tạo/cập nhật password admin. Để bảo mật, bạn phải xóa file <code>create-admin-password.php</code> sau khi đã tạo xong password.</p>
        </div>
    </div>
</body>
</html>