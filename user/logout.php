<?php
session_start();

// Xóa session người dùng
unset($_SESSION['reader_id']);
unset($_SESSION['reader_name']);
unset($_SESSION['reader_username']);

// Chuyển về trang chủ
header("Location: index.php?msg=logout");
exit();
?>