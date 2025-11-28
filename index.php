<?php
/**
 * File index.php chính - Chuyển hướng thông minh
 * - Admin: đã đăng nhập -> dashboard.php
 * - User: chuyển đến giao diện người dùng
 */

session_start();

// Nếu là admin đã đăng nhập -> dashboard admin
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Nếu là reader đã đăng nhập -> giao diện user
if (isset($_SESSION['reader_id'])) {
    header("Location: user/index.php");
    exit();
}

// Chưa đăng nhập -> giao diện người dùng
header("Location: user/index.php");
exit();
?>