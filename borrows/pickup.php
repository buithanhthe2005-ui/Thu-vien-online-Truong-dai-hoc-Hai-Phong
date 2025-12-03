<?php
/**
 * XÁC NHẬN ĐỘC GIẢ ĐÃ LẤY SÁCH
 * Admin sử dụng khi độc giả đến thư viện lấy sách
 */

session_start();
require_once '../config/database.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../admin-login.php");
    exit();
}

// Kiểm tra có ID phiếu mượn không
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php?error=missing_id");
    exit();
}

$borrow_id = (int)$_GET['id'];

// Kiểm tra phiếu mượn có tồn tại và đang ở trạng thái 'pending'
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

// Kiểm tra trạng thái
if ($borrow['status'] != 'pending') {
    $status_text = [
        'borrowed' => 'đã lấy sách rồi',
        'returned' => 'đã trả sách rồi',
        'overdue' => 'đang quá hạn',
        'cancelled' => 'đã bị hủy'
    ];
    $msg = isset($status_text[$borrow['status']]) ? $status_text[$borrow['status']] : 'không hợp lệ';
    header("Location: index.php?error=invalid_status&msg=" . urlencode($msg));
    exit();
}

// Cập nhật trạng thái
$pickup_date = date('Y-m-d');
$update_sql = "UPDATE borrows 
              SET status = 'borrowed',
                  pickup_date = '$pickup_date'
              WHERE id = $borrow_id";

if ($conn->query($update_sql)) {
    // Thành công
    $book_title = urlencode($borrow['book_title']);
    $reader_name = urlencode($borrow['reader_name']);
    header("Location: index.php?msg=pickup_success&book=$book_title&reader=$reader_name");
} else {
    // Lỗi
    header("Location: index.php?error=pickup_failed");
}

exit();
?>