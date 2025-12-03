<?php
/**
 * =====================================================
 * SCRIPT TỰ ĐỘNG HỦY PHIẾU MƯỢN QUÁ 3 NGÀY
 * =====================================================
 * Mục đích: Tự động hủy các phiếu mượn chưa lấy sách quá 3 ngày
 * Chạy: Mỗi ngày hoặc khi admin click nút
 * =====================================================
 */

// Cho phép chạy từ CLI hoặc Web
$is_cli = (php_sapi_name() === 'cli');

// Nếu chạy từ web, cần xác thực
if (!$is_cli) {
    // Bảo mật: Chỉ cho phép chạy với secret key hoặc admin đăng nhập
    $secret_key = 'library_auto_cancel_2024'; // Thay đổi key này!
    
    session_start();
    $is_admin = isset($_SESSION['user_id']);
    $has_key = (isset($_GET['key']) && $_GET['key'] === $secret_key);
    
    if (!$is_admin && !$has_key) {
        die('⛔ Unauthorized Access');
    }
}

// Include database
require_once dirname(__DIR__) . '/config/database.php';

// Tạo thư mục logs nếu chưa có
$log_dir = dirname(__DIR__) . '/logs';
if (!is_dir($log_dir)) {
    mkdir($log_dir, 0777, true);
}

$log_file = $log_dir . '/auto-cancel.log';

/**
 * Hàm ghi log
 */
function writeLog($message) {
    global $log_file;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $message\n", FILE_APPEND);
    
    // Nếu chạy từ CLI, in ra console
    if (php_sapi_name() === 'cli') {
        echo "[$timestamp] $message\n";
    }
}

// Bắt đầu
writeLog("========================================");
writeLog("BẮT ĐẦU KIỂM TRA TỰ ĐỘNG HỦY PHIẾU MƯỢN");
writeLog("========================================");

// Tìm các phiếu mượn cần hủy
// Điều kiện: status = 'pending' VÀ pickup_deadline < hôm nay
$today = date('Y-m-d');
$sql = "SELECT 
    b.id,
    b.book_id,
    b.reader_id,
    b.borrow_date,
    b.pickup_deadline,
    bk.title as book_title,
    r.full_name as reader_name,
    r.email as reader_email,
    DATEDIFF('$today', b.pickup_deadline) as days_overdue
FROM borrows b
JOIN books bk ON b.book_id = bk.id
JOIN readers r ON b.reader_id = r.id
WHERE b.status = 'pending'
AND b.pickup_deadline < '$today'
ORDER BY b.pickup_deadline ASC";

$result = $conn->query($sql);
$total_found = $result ? $result->num_rows : 0;

writeLog("Tìm thấy: $total_found phiếu mượn cần hủy");

$success_count = 0;
$error_count = 0;

if ($total_found > 0) {
    while ($borrow = $result->fetch_assoc()) {
        $borrow_id = $borrow['id'];
        $book_id = $borrow['book_id'];
        $reader_id = $borrow['reader_id'];
        $book_title = $borrow['book_title'];
        $reader_name = $borrow['reader_name'];
        $days_overdue = $borrow['days_overdue'];
        $pickup_deadline = date('d/m/Y', strtotime($borrow['pickup_deadline']));
        
        // Bắt đầu transaction để đảm bảo an toàn dữ liệu
        $conn->begin_transaction();
        
        try {
            // 1. Cập nhật trạng thái phiếu mượn thành 'cancelled'
            $cancel_sql = "UPDATE borrows 
                          SET status = 'cancelled' 
                          WHERE id = $borrow_id";
            
            if (!$conn->query($cancel_sql)) {
                throw new Exception("Lỗi cập nhật status phiếu #$borrow_id");
            }
            
            // 2. Hoàn lại số lượng sách available
            $return_book_sql = "UPDATE books 
                               SET available = available + 1 
                               WHERE id = $book_id";
            
            if (!$conn->query($return_book_sql)) {
                throw new Exception("Lỗi hoàn lại sách #$book_id");
            }
            
            // Commit transaction
            $conn->commit();
            
            // Ghi log thành công
            writeLog("✓ HỦY THÀNH CÔNG:");
            writeLog("  - Phiếu mượn #$borrow_id");
            writeLog("  - Sách: '$book_title'");
            writeLog("  - Độc giả: $reader_name");
            writeLog("  - Hạn lấy: $pickup_deadline (Quá $days_overdue ngày)");
            
            $success_count++;
            
            // TODO: Gửi email thông báo cho độc giả (tùy chọn)
            // sendCancellationEmail($borrow);
            
        } catch (Exception $e) {
            // Rollback nếu có lỗi
            $conn->rollback();
            
            writeLog("✗ LỖI:");
            writeLog("  - Phiếu #$borrow_id: " . $e->getMessage());
            
            $error_count++;
        }
    }
}

// Tổng kết
writeLog("========================================");
writeLog("KẾT QUẢ:");
writeLog("  - Tổng phiếu tìm thấy: $total_found");
writeLog("  - Hủy thành công: $success_count");
writeLog("  - Lỗi: $error_count");
writeLog("========================================");
writeLog("");

// Đóng kết nối
$conn->close();

// Nếu chạy từ web, hiển thị giao diện
if (!$is_cli) {
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Kết quả tự động hủy phiếu mượn</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
        <style>
            body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 40px 0; }
            .result-card { background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); max-width: 700px; margin: 0 auto; }
            .header-section { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 20px 20px 0 0; }
            .stat-box { padding: 20px; margin: 10px 0; border-radius: 10px; border-left: 5px solid; }
            .stat-box.success { background: #d4edda; border-color: #28a745; }
            .stat-box.info { background: #d1ecf1; border-color: #17a2b8; }
            .stat-box.danger { background: #f8d7da; border-color: #dc3545; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="result-card">
                <div class="header-section text-center">
                    <h1><i class="bi bi-arrow-clockwise"></i> Tự động hủy phiếu mượn</h1>
                    <p class="mb-0">Hệ thống quản lý thư viện</p>
                </div>
                
                <div class="p-4">
                    <div class="stat-box info">
                        <h5><i class="bi bi-clock-history"></i> Thời gian kiểm tra</h5>
                        <p class="mb-0"><strong><?php echo date('d/m/Y H:i:s'); ?></strong></p>
                    </div>
                    
                    <div class="stat-box <?php echo $total_found > 0 ? 'info' : 'success'; ?>">
                        <h5><i class="bi bi-search"></i> Tìm thấy</h5>
                        <p class="mb-0">
                            <strong><?php echo $total_found; ?></strong> phiếu mượn quá hạn lấy sách
                        </p>
                    </div>
                    
                    <div class="stat-box success">
                        <h5><i class="bi bi-check-circle"></i> Đã hủy thành công</h5>
                        <p class="mb-0"><strong><?php echo $success_count; ?></strong> phiếu mượn</p>
                    </div>
                    
                    <?php if ($error_count > 0): ?>
                    <div class="stat-box danger">
                        <h5><i class="bi bi-exclamation-triangle"></i> Lỗi</h5>
                        <p class="mb-0"><strong><?php echo $error_count; ?></strong> phiếu mượn</p>
                    </div>
                    <?php endif; ?>
                    
                    <hr class="my-4">
                    
                    <div class="text-center">
                        <a href="../borrows/index.php" class="btn btn-primary me-2">
                            <i class="bi bi-arrow-left-right"></i> Xem phiếu mượn
                        </a>
                        <a href="../dashboard.php" class="btn btn-secondary">
                            <i class="bi bi-house"></i> Dashboard
                        </a>
                    </div>
                    
                    <div class="alert alert-info mt-3">
                        <small>
                            <i class="bi bi-info-circle"></i> 
                            Log chi tiết đã được lưu tại: <code>logs/auto-cancel.log</code>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
}
?>