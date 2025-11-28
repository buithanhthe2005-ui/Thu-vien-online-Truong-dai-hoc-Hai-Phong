<?php
session_start();
require_once 'config/database.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id'])) {
    header("Location: admin-login.php");
    exit();
}

// Lấy tham số
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$format = isset($_GET['format']) ? $_GET['format'] : 'excel';

// Lấy dữ liệu thống kê
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM books) as total_books,
    (SELECT COUNT(*) FROM readers) as total_readers,
    (SELECT COUNT(*) FROM categories) as total_categories,
    (SELECT COUNT(*) FROM borrows WHERE status = 'borrowed') as borrowed_books,
    (SELECT COUNT(*) FROM borrows WHERE status = 'returned') as returned_books,
    (SELECT COUNT(*) FROM borrows WHERE status = 'overdue') as overdue_books";
$stats = $conn->query($stats_query)->fetch_assoc();

// Thống kê mượn sách theo tháng
$monthly_query = "SELECT 
    DATE_FORMAT(borrow_date, '%Y-%m') as month,
    COUNT(*) as total_borrows
    FROM borrows 
    WHERE borrow_date BETWEEN '$start_date' AND '$end_date'
    GROUP BY DATE_FORMAT(borrow_date, '%Y-%m')
    ORDER BY month";
$monthly_stats = $conn->query($monthly_query);

// Top sách được mượn nhiều nhất
$top_books_query = "SELECT 
    b.title, b.author, 
    COUNT(br.id) as borrow_count
    FROM books b
    LEFT JOIN borrows br ON b.id = br.book_id
    WHERE br.borrow_date BETWEEN '$start_date' AND '$end_date'
    GROUP BY b.id
    ORDER BY borrow_count DESC
    LIMIT 10";
$top_books = $conn->query($top_books_query);

// Top độc giả mượn nhiều nhất
$top_readers_query = "SELECT 
    r.full_name, r.card_number,
    COUNT(br.id) as borrow_count
    FROM readers r
    LEFT JOIN borrows br ON r.id = br.reader_id
    WHERE br.borrow_date BETWEEN '$start_date' AND '$end_date'
    GROUP BY r.id
    ORDER BY borrow_count DESC
    LIMIT 10";
$top_readers = $conn->query($top_readers_query);

// Thống kê theo thể loại
$category_query = "SELECT 
    c.name as category_name,
    COUNT(DISTINCT b.id) as book_count,
    COUNT(br.id) as borrow_count
    FROM categories c
    LEFT JOIN books b ON c.id = b.category_id
    LEFT JOIN borrows br ON b.id = br.book_id AND br.borrow_date BETWEEN '$start_date' AND '$end_date'
    GROUP BY c.id
    ORDER BY borrow_count DESC";
$category_stats = $conn->query($category_query);

// Xuất Excel
if ($format === 'excel') {
    // Set headers cho Excel
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment;filename="Bao_cao_thong_ke_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    // BOM để hỗ trợ tiếng Việt
    echo "\xEF\xBB\xBF";
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            table { border-collapse: collapse; width: 100%; }
            th, td { border: 1px solid #000; padding: 8px; text-align: left; }
            th { background-color: #4472C4; color: white; font-weight: bold; }
            .header { background-color: #4472C4; color: white; font-size: 18px; font-weight: bold; padding: 10px; }
            .section-header { background-color: #70AD47; color: white; font-weight: bold; }
            .highlight { background-color: #FFF2CC; }
        </style>
    </head>
    <body>
        <h1 style="text-align: center; color: #4472C4;">BÁO CÁO THỐNG KÊ THƯ VIỆN</h1>
        <h3 style="text-align: center;">Thư viện Đại học Hải Phòng</h3>
        <p style="text-align: center;">Từ ngày: <?php echo date('d/m/Y', strtotime($start_date)); ?> - Đến ngày: <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
        <p style="text-align: center;">Ngày xuất báo cáo: <?php echo date('d/m/Y H:i:s'); ?></p>
        
        <br><br>
        
        <!-- Thống kê tổng quan -->
        <h2>1. THỐNG KÊ TỔNG QUAN</h2>
        <table>
            <tr>
                <th>Chỉ tiêu</th>
                <th>Số lượng</th>
            </tr>
            <tr>
                <td>Tổng số đầu sách</td>
                <td class="highlight"><?php echo $stats['total_books']; ?></td>
            </tr>
            <tr>
                <td>Tổng số độc giả</td>
                <td class="highlight"><?php echo $stats['total_readers']; ?></td>
            </tr>
            <tr>
                <td>Tổng số thể loại</td>
                <td class="highlight"><?php echo $stats['total_categories']; ?></td>
            </tr>
            <tr>
                <td>Sách đang được mượn</td>
                <td class="highlight"><?php echo $stats['borrowed_books']; ?></td>
            </tr>
            <tr>
                <td>Sách đã trả</td>
                <td class="highlight"><?php echo $stats['returned_books']; ?></td>
            </tr>
            <tr>
                <td>Sách quá hạn</td>
                <td class="highlight" style="color: red; font-weight: bold;"><?php echo $stats['overdue_books']; ?></td>
            </tr>
        </table>
        
        <br><br>
        
        <!-- Thống kê theo tháng -->
        <h2>2. THỐNG KÊ MƯỢN SÁCH THEO THÁNG</h2>
        <table>
            <tr>
                <th>Tháng</th>
                <th>Số lượt mượn</th>
            </tr>
            <?php 
            $monthly_stats->data_seek(0);
            $total_monthly = 0;
            while ($row = $monthly_stats->fetch_assoc()): 
                $total_monthly += $row['total_borrows'];
            ?>
            <tr>
                <td><?php echo $row['month']; ?></td>
                <td><?php echo $row['total_borrows']; ?></td>
            </tr>
            <?php endwhile; ?>
            <tr style="font-weight: bold; background-color: #FFF2CC;">
                <td>TỔNG CỘNG</td>
                <td><?php echo $total_monthly; ?></td>
            </tr>
        </table>
        
        <br><br>
        
        <!-- Top sách được mượn -->
        <h2>3. TOP 10 SÁCH ĐƯỢC MƯỢN NHIỀU NHẤT</h2>
        <table>
            <tr>
                <th>STT</th>
                <th>Tên sách</th>
                <th>Tác giả</th>
                <th>Số lần mượn</th>
            </tr>
            <?php 
            $rank = 1;
            $top_books->data_seek(0);
            while ($book = $top_books->fetch_assoc()): 
            ?>
            <tr>
                <td><?php echo $rank++; ?></td>
                <td><?php echo $book['title']; ?></td>
                <td><?php echo $book['author']; ?></td>
                <td><?php echo $book['borrow_count']; ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
        
        <br><br>
        
        <!-- Top độc giả -->
        <h2>4. TOP 10 ĐỘC GIẢ TÍCH CỰC</h2>
        <table>
            <tr>
                <th>STT</th>
                <th>Họ và tên</th>
                <th>Số thẻ</th>
                <th>Số lần mượn</th>
            </tr>
            <?php 
            $rank = 1;
            $top_readers->data_seek(0);
            while ($reader = $top_readers->fetch_assoc()): 
            ?>
            <tr>
                <td><?php echo $rank++; ?></td>
                <td><?php echo $reader['full_name']; ?></td>
                <td><?php echo $reader['card_number']; ?></td>
                <td><?php echo $reader['borrow_count']; ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
        
        <br><br>
        
        <!-- Thống kê theo thể loại -->
        <h2>5. THỐNG KÊ THEO THỂ LOẠI</h2>
        <table>
            <tr>
                <th>Thể loại</th>
                <th>Số đầu sách</th>
                <th>Số lượt mượn</th>
                <th>Tỷ lệ (%)</th>
            </tr>
            <?php 
            $category_stats->data_seek(0);
            $total_borrows = 0;
            $categories = [];
            while ($cat = $category_stats->fetch_assoc()) {
                $categories[] = $cat;
                $total_borrows += $cat['borrow_count'];
            }
            
            foreach ($categories as $cat): 
                $percentage = $total_borrows > 0 ? ($cat['borrow_count'] / $total_borrows * 100) : 0;
            ?>
            <tr>
                <td><?php echo $cat['category_name']; ?></td>
                <td><?php echo $cat['book_count']; ?></td>
                <td><?php echo $cat['borrow_count']; ?></td>
                <td><?php echo number_format($percentage, 2); ?>%</td>
            </tr>
            <?php endforeach; ?>
            <tr style="font-weight: bold; background-color: #FFF2CC;">
                <td>TỔNG CỘNG</td>
                <td><?php echo array_sum(array_column($categories, 'book_count')); ?></td>
                <td><?php echo $total_borrows; ?></td>
                <td>100%</td>
            </tr>
        </table>
        
        <br><br>
        
        <!-- Chữ ký -->
        <table style="border: none;">
            <tr style="border: none;">
                <td style="border: none; text-align: center; width: 50%;">
                    <br><br>
                    <p><i>Hải Phòng, ngày <?php echo date('d'); ?> tháng <?php echo date('m'); ?> năm <?php echo date('Y'); ?></i></p>
                    <p><b>Người lập báo cáo</b></p>
                    <br><br><br>
                    <p>(Ký và ghi rõ họ tên)</p>
                </td>
                <td style="border: none; text-align: center; width: 50%;">
                    <br><br>
                    <p><b>Thủ trưởng đơn vị</b></p>
                    <br><br><br><br>
                    <p>(Ký và ghi rõ họ tên)</p>
                </td>
            </tr>
        </table>
    </body>
    </html>
    <?php
    exit();
}
?>