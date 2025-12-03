<?php
session_start();
require_once '../config/database.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../admin-login.php");
    exit();
}

// Kiểm tra có ID không
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php?error=invalid_id");
    exit();
}

$id = (int)$_GET['id'];

// Kiểm tra thể loại có tồn tại không
$check_category = $conn->query("SELECT * FROM categories WHERE id = $id");
if ($check_category->num_rows == 0) {
    header("Location: index.php?error=not_found");
    exit();
}

$category = $check_category->fetch_assoc();

// Kiểm tra thể loại có sách không
$check_books = $conn->query("SELECT COUNT(*) as count FROM books WHERE category_id = $id");
$books_count = $check_books->fetch_assoc()['count'];

if ($books_count > 0) {
    // Có sách thuộc thể loại này
    // Tùy chọn 1: Chuyển sách sang "Chưa phân loại" (category_id = NULL)
    // Tùy chọn 2: Xóa luôn cả sách
    
    // CÁCH 1: Chuyển sách sang NULL (Khuyên dùng - An toàn hơn)
    $update_books = "UPDATE books SET category_id = NULL WHERE category_id = $id";
    if (!$conn->query($update_books)) {
        header("Location: index.php?error=update_books_failed");
        exit();
    }
    
    // CÁCH 2: Xóa luôn sách (Nguy hiểm - Không khuyên dùng)
    // $delete_books = "DELETE FROM books WHERE category_id = $id";
    // $conn->query($delete_books);
}

// Xóa thể loại
$delete_sql = "DELETE FROM categories WHERE id = $id";

if ($conn->query($delete_sql)) {
    // Xóa thành công
    if ($books_count > 0) {
        header("Location: index.php?msg=deleted_with_books&name=" . urlencode($category['name']) . "&count=$books_count");
    } else {
        header("Location: index.php?msg=deleted&name=" . urlencode($category['name']));
    }
    exit();
} else {
    // Lỗi xóa
    header("Location: index.php?error=delete_failed");
    exit();
}
?>