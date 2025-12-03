<?php
/**
 * HỦY PHIẾU MƯỢN THỦ CÔNG
 * Admin sử dụng khi muốn hủy phiếu mượn chưa lấy sách
 */

session_start();
require_once '../config/database.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../admin-login.php");
    exit();
}

// Kiểm tra có ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php?error=missing_id");
    exit();
}

$borrow_id = (int)$_GET['id'];

// Lấy thông tin phiếu mượn
$check_sql = "SELECT b.*, bk.title as book_title, r.full_name as reader_name
              FROM borrows b
              JOIN books bk ON b.book_id = bk.id
              JOIN readers r ON b.reader_id = r.id
              WHERE b.id = $borrow_id";
$check = $conn->query($check_sql);

if ($check->num_rows == 0) {
    header("Location: index.php?error=not_found");
    exit();
}

$borrow = $check->fetch_assoc();
$book_id = $borrow['book_id'];

// Chỉ cho phép hủy phiếu đang 'pending'
if ($borrow['status'] != 'pending') {
    header("Location: index.php?error=cannot_cancel&status=" . $borrow['status']);
    exit();
}

// Bắt đầu transaction
$conn->begin_transaction();

try {
    // 1. Cập nhật trạng thái phiếu mượn thành 'cancelled'
    $cancel_sql = "UPDATE borrows 
                  SET status = 'cancelled' 
                  WHERE id = $borrow_id";
    
    if (!$conn->query($cancel_sql)) {
        throw new Exception("Không thể cập nhật trạng thái phiếu mượn");
    }
    
    // 2. Hoàn lại số lượng sách available
    $return_book_sql = "UPDATE books 
                       SET available = available + 1 
                       WHERE id = $book_id";
    
    if (!$conn->query($return_book_sql)) {
        throw new Exception("Không thể hoàn lại số lượng sách");
    }
    
    // Commit transaction
    $conn->commit();
    
    // Chuyển hướng với thông báo thành công
    $book_title = urlencode($borrow['book_title']);
    $reader_name = urlencode($borrow['reader_name']);
    header("Location: index.php?msg=cancel_success&book=$book_title&reader=$reader_name");
    
} catch (Exception $e) {
    // Rollback nếu có lỗi
    $conn->rollback();
    
    $error_msg = urlencode($e->getMessage());
    header("Location: index.php?error=cancel_failed&detail=$error_msg");
}

exit();
?>