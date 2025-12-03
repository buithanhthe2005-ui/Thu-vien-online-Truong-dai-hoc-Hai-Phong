<?php
session_start();
require_once '../config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['reader_id'])) {
    header("Location: ../login.php");
    exit();
}

$reader_id = $_SESSION['reader_id'];

// Lấy danh sách sách đang mượn và lịch sử với TẤT CẢ trạng thái
$sql = "SELECT b.*, 
        bk.title as book_title,
        bk.author as book_author,
        bk.publisher,
        bk.id as book_id,
        DATEDIFF(b.pickup_deadline, CURDATE()) as days_left_pickup,
        DATEDIFF(CURDATE(), b.pickup_deadline) as days_over_pickup,
        DATEDIFF(b.due_date, CURDATE()) as days_left_return,
        DATEDIFF(CURDATE(), b.due_date) as days_over_return
        FROM borrows b
        JOIN books bk ON b.book_id = bk.id
        WHERE b.reader_id = $reader_id
        ORDER BY 
            CASE b.status
                WHEN 'pending' THEN 1
                WHEN 'borrowed' THEN 2
                WHEN 'overdue' THEN 3
                WHEN 'cancelled' THEN 4
                WHEN 'returned' THEN 5
            END,
            b.borrow_date DESC";

$borrows = $conn->query($sql);

// Thống kê
$stats = [
    'pending' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE reader_id=$reader_id AND status='pending'")->fetch_assoc()['c'],
    'borrowed' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE reader_id=$reader_id AND status='borrowed'")->fetch_assoc()['c'],
    'overdue' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE reader_id=$reader_id AND status='overdue'")->fetch_assoc()['c'],
    'cancelled' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE reader_id=$reader_id AND status='cancelled'")->fetch_assoc()['c'],
    'returned' => $conn->query("SELECT COUNT(*) as c FROM borrows WHERE reader_id=$reader_id AND status='returned'")->fetch_assoc()['c'],
];

include 'header.php';
?>

<div class="container mt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2><i class="bi bi-book-half"></i> Sách của tôi</h2>
            <p class="text-muted">Quản lý sách đang mượn và lịch sử mượn sách</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="books.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Mượn thêm sách
            </a>
        </div>
    </div>

    <!-- Thống kê -->
    <div class="row mb-4">
        <div class="col-md">
            <div class="card border-info text-center h-100">
                <div class="card-body">
                    <h3 class="text-info mb-0"><?php echo $stats['pending']; ?></h3>
                    <small class="text-muted">Chờ lấy sách</small>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card border-primary text-center h-100">
                <div class="card-body">
                    <h3 class="text-primary mb-0"><?php echo $stats['borrowed']; ?></h3>
                    <small class="text-muted">Đang mượn</small>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card border-danger text-center h-100">
                <div class="card-body">
                    <h3 class="text-danger mb-0"><?php echo $stats['overdue']; ?></h3>
                    <small class="text-muted">Quá hạn</small>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card border-success text-center h-100">
                <div class="card-body">
                    <h3 class="text-success mb-0"><?php echo $stats['returned']; ?></h3>
                    <small class="text-muted">Đã trả</small>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card border-secondary text-center h-100">
                <div class="card-body">
                    <h3 class="text-secondary mb-0"><?php echo $stats['cancelled']; ?></h3>
                    <small class="text-muted">Đã hủy</small>
                </div>
            </div>
        </div>
    </div>

    <?php if ($borrows->num_rows > 0): ?>
        <!-- Danh sách sách -->
        <div class="row">
            <?php 
            // Mảng ảnh sách ĐỒNG BỘ với book-detail.php (theo ID sách)
            $book_images = [
                1 => 'https://sf-static.upanhlaylink.com/img/image_2025112837f0206abecb6e80f468d4201275766f.jpg" alt="923a128a105332523dd17e2ebdf01f18 (1).jpg',
                2 => 'https://sf-static.upanhlaylink.com/img/image_20251128936125ac43def41b945af53061ebfa97.jpg" alt="Tôi_thấy_hoa_vàng_trên_cỏ_xanh.jpg',
                3 => 'https://sf-static.upanhlaylink.com/img/image_202511289fa8e78c4f05a3d900193c389dd534ca.jpg" alt="Screenshot 2025-11-28 164722.png',
                4 =>  'https://sf-static.upanhlaylink.com/img/image_202511282ad42e2c4272877ddb083939b04b9331.jpg" alt="lich-su-viet-nam-truyen-thong-va-hien-dai.jpg',
                5 => 'https://sf-static.upanhlaylink.com/img/image_20251128c520de77ca936ca9f137573ca53f934e.jpg" alt="9786044872643_1_1-510x510.jpg',
                6 => 'https://sf-static.upanhlaylink.com/img/image_20251128c520de77ca936ca9f137573ca53f934e.jpg" alt="9786044872643_1_1-510x510.jpg',
                7 =>'https://sf-static.upanhlaylink.com/img/image_20251128c520de77ca936ca9f137573ca53f934e.jpg" alt="9786044872643_1_1-510x510.jpg',
                8 => 'https://sf-static.upanhlaylink.com/img/image_20251128c520de77ca936ca9f137573ca53f934e.jpg" alt="9786044872643_1_1-510x510.jpg',
                9 => 'https://sf-static.upanhlaylink.com/img/image_20251128d995f6e24c2499e77b7ae51c59d91cd7.jpg" alt="Screenshot 2025-11-28 214057.png',
                10 => 'https://images.unsplash.com/photo-1516259762381-22954d7d3ad2?w=400&h=600&fit=crop',
            ];
            
            while ($borrow = $borrows->fetch_assoc()): 
                // Lấy ảnh theo ID sách (ĐỒNG BỘ)
                $book_id = $borrow['book_id'];
                $image_url = isset($book_images[$book_id]) 
                    ? $book_images[$book_id] 
                    : $book_images[($book_id % count($book_images)) + 1];
                
                // Xác định trạng thái
                $status_badges = [
                    'pending' => ['class' => 'bg-info', 'text' => 'Chờ lấy sách', 'icon' => 'clock-history'],
                    'borrowed' => ['class' => 'bg-primary', 'text' => 'Đang mượn', 'icon' => 'book'],
                    'returned' => ['class' => 'bg-success', 'text' => 'Đã trả', 'icon' => 'check-circle'],
                    'overdue' => ['class' => 'bg-danger', 'text' => 'Quá hạn', 'icon' => 'exclamation-triangle'],
                    'cancelled' => ['class' => 'bg-secondary', 'text' => 'Đã hủy', 'icon' => 'x-circle'],
                ];
                $badge = $status_badges[$borrow['status']];
            ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow-sm borrow-card">
                    <!-- Ảnh sách -->
                    <img src="<?php echo $image_url; ?>" 
                         class="card-img-top" 
                         alt="<?php echo htmlspecialchars($borrow['book_title']); ?>"
                         style="height: 250px; object-fit: cover;">
                    
                    <!-- Badge trạng thái -->
                    <div class="position-absolute top-0 end-0 m-3">
                        <span class="badge <?php echo $badge['class']; ?> shadow">
                            <i class="bi bi-<?php echo $badge['icon']; ?>"></i>
                            <?php echo $badge['text']; ?>
                        </span>
                    </div>
                    
                    <div class="card-body">
                        <h5 class="card-title">
                            <?php echo htmlspecialchars($borrow['book_title']); ?>
                        </h5>
                        <p class="card-text text-muted mb-2">
                            <small>
                                <i class="bi bi-person"></i> <?php echo htmlspecialchars($borrow['book_author']); ?>
                            </small>
                        </p>
                        
                        <hr>
                        
                        <!-- Thông tin mượn -->
                        <div class="small">
                            <p class="mb-1">
                                <i class="bi bi-calendar-event text-primary"></i>
                                <strong>Ngày mượn:</strong> 
                                <?php echo date('d/m/Y', strtotime($borrow['borrow_date'])); ?>
                            </p>
                            
                            <?php if ($borrow['status'] == 'pending'): ?>
                                <!-- Chờ lấy sách -->
                                <p class="mb-1">
                                    <i class="bi bi-alarm text-info"></i>
                                    <strong>Hạn lấy sách:</strong><br>
                                    <?php echo date('d/m/Y', strtotime($borrow['pickup_deadline'])); ?>
                                    <?php if ($borrow['days_left_pickup'] >= 0): ?>
                                        <br><span class="badge bg-info">Còn <?php echo $borrow['days_left_pickup']; ?> ngày</span>
                                    <?php else: ?>
                                        <br><span class="badge bg-danger">Quá <?php echo $borrow['days_over_pickup']; ?> ngày</span>
                                    <?php endif; ?>
                                </p>
                                <div class="alert alert-info py-2 mt-2">
                                    <small>
                                        <i class="bi bi-info-circle"></i>
                                        Vui lòng đến thư viện lấy sách trước hạn. Sau đó sẽ bị hủy tự động.
                                    </small>
                                </div>
                                
                            <?php elseif ($borrow['status'] == 'borrowed'): ?>
                                <!-- Đang mượn -->
                                <?php if ($borrow['pickup_date']): ?>
                                <p class="mb-1">
                                    <i class="bi bi-check-circle text-success"></i>
                                    <strong>Đã lấy:</strong> 
                                    <?php echo date('d/m/Y', strtotime($borrow['pickup_date'])); ?>
                                </p>
                                <?php endif; ?>
                                <p class="mb-1">
                                    <i class="bi bi-calendar-x text-warning"></i>
                                    <strong>Hạn trả:</strong><br>
                                    <?php echo date('d/m/Y', strtotime($borrow['due_date'])); ?>
                                    <?php if ($borrow['days_left_return'] >= 0): ?>
                                        <br><span class="badge bg-success">Còn <?php echo $borrow['days_left_return']; ?> ngày</span>
                                    <?php else: ?>
                                        <br><span class="badge bg-danger">Quá hạn <?php echo abs($borrow['days_left_return']); ?> ngày!</span>
                                    <?php endif; ?>
                                </p>
                                
                            <?php elseif ($borrow['status'] == 'overdue'): ?>
                                <!-- Quá hạn -->
                                <p class="mb-1">
                                    <i class="bi bi-exclamation-triangle text-danger"></i>
                                    <strong>Hạn trả:</strong><br>
                                    <?php echo date('d/m/Y', strtotime($borrow['due_date'])); ?>
                                    <br><span class="badge bg-danger">
                                        <i class="bi bi-exclamation-triangle"></i>
                                        Quá hạn <?php echo abs($borrow['days_left_return']); ?> ngày!
                                    </span>
                                </p>
                                <div class="alert alert-danger py-2 mt-2">
                                    <small>
                                        <i class="bi bi-exclamation-triangle"></i>
                                        <strong>Vui lòng trả sách ngay!</strong> Bạn có thể bị phạt.
                                    </small>
                                </div>
                                
                            <?php elseif ($borrow['status'] == 'returned'): ?>
                                <!-- Đã trả -->
                                <p class="mb-1">
                                    <i class="bi bi-check-circle text-success"></i>
                                    <strong>Đã trả:</strong> 
                                    <?php echo $borrow['return_date'] ? date('d/m/Y', strtotime($borrow['return_date'])) : 'N/A'; ?>
                                </p>
                                
                            <?php elseif ($borrow['status'] == 'cancelled'): ?>
                                <!-- Đã hủy -->
                                <p class="mb-1 text-muted">
                                    <i class="bi bi-x-circle"></i>
                                    Phiếu mượn đã bị hủy vì không đến lấy sách trong thời hạn.
                                </p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mt-3">
                            <a href="book-detail.php?id=<?php echo $borrow['book_id']; ?>" 
                               class="btn btn-sm btn-outline-primary w-100">
                                <i class="bi bi-eye"></i> Xem chi tiết sách
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        
    <?php else: ?>
        <!-- Không có sách -->
        <div class="text-center py-5">
            <i class="bi bi-inbox" style="font-size: 5rem; color: #ccc;"></i>
            <h4 class="mt-3 text-muted">Bạn chưa mượn sách nào</h4>
            <p class="text-muted">Hãy khám phá thư viện và mượn sách yêu thích của bạn!</p>
            <a href="books.php" class="btn btn-primary">
                <i class="bi bi-book"></i> Xem danh sách sách
            </a>
        </div>
    <?php endif; ?>

    <!-- Hướng dẫn -->
    <div class="alert alert-info mt-4">
        <h6><i class="bi bi-info-circle"></i> Giải thích trạng thái:</h6>
        <ul class="mb-0">
            <li><span class="badge bg-info">Chờ lấy sách</span> - Bạn đã đặt mượn online, có 3 ngày để đến thư viện lấy sách.</li>
            <li><span class="badge bg-primary">Đang mượn</span> - Bạn đã lấy sách và đang trong thời gian mượn (14 ngày).</li>
            <li><span class="badge bg-danger">Quá hạn</span> - Đã quá hạn trả sách, vui lòng trả ngay để tránh bị phạt.</li>
            <li><span class="badge bg-success">Đã trả</span> - Bạn đã trả sách thành công.</li>
            <li><span class="badge bg-secondary">Đã hủy</span> - Phiếu mượn bị hủy vì không đến lấy sách trong 3 ngày.</li>
        </ul>
    </div>
</div>

<style>
.borrow-card {
    transition: transform 0.3s, box-shadow 0.3s;
    border: none;
    border-radius: 15px;
    overflow: hidden;
}
.borrow-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15) !important;
}
.card-img-top {
    transition: transform 0.3s;
}
.borrow-card:hover .card-img-top {
    transform: scale(1.05);
}
.position-absolute {
    z-index: 10;
}
</style>

<?php include 'footer.php'; ?>