<?php
require_once '../config/database.php';

// Kiểm tra đăng nhập Admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Kiểm tra có ID không
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int)$_GET['id'];

// Kiểm tra thể loại có sách không
$check = $conn->query("SELECT COUNT(*) as total FROM books WHERE category_id = $id");
$result = $check->fetch_assoc();

if ($result['total'] > 0) {
    // Có sách thuộc thể loại này, không cho xóa
    header("Location: index.php?error=has_books");
    exit();
} else {
    // Không có sách, cho phép xóa
    $conn->query("DELETE FROM categories WHERE id = $id");
    header("Location: index.php?msg=deleted");
    exit();
}
?>