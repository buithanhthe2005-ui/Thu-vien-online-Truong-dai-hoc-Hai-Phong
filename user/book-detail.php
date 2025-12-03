<?php
session_start();
require_once '../config/database.php';

// Lấy ID sách
if (!isset($_GET['id'])) {
    header("Location: books.php");
    exit();
}

$book_id = (int)$_GET['id'];

// Xử lý mượn sách
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['reader_id'])) {
    $reader_id = $_SESSION['reader_id'];
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    
    // Kiểm tra số lượng sách còn
    $check_sql = "SELECT available FROM books WHERE id = $book_id";
    $check = $conn->query($check_sql)->fetch_assoc();
    
    if ($check && $check['available'] >= $quantity) {
        // Tạo phiếu mượn với trạng thái 'pending' (Chờ lấy sách)
        $borrow_date = date('Y-m-d');
        $pickup_deadline = date('Y-m-d', strtotime('+3 days')); // Hạn lấy sách: 3 ngày
        $due_date = date('Y-m-d', strtotime('+14 days')); // Hạn trả: 14 ngày (từ ngày mượn)
        
        $insert_sql = "INSERT INTO borrows 
                      (reader_id, book_id, borrow_date, pickup_deadline, due_date, status) 
                      VALUES 
                      ($reader_id, $book_id, '$borrow_date', '$pickup_deadline', '$due_date', 'pending')";
        
        if ($conn->query($insert_sql)) {
            // Giảm số lượng sách available
            $update_sql = "UPDATE books SET available = available - $quantity WHERE id = $book_id";
            $conn->query($update_sql);
            
            $deadline_formatted = date('d/m/Y', strtotime($pickup_deadline));
            $success = "✅ Đặt mượn sách thành công!<br><br>" .
                      "<strong>⏰ Vui lòng đến thư viện lấy sách trước ngày " . $deadline_formatted . "</strong><br>" .
                      "<small class='text-muted'>(Còn 3 ngày. Sau thời hạn, phiếu mượn sẽ tự động bị hủy)</small>";
        } else {
            $error = "❌ Lỗi khi tạo phiếu mượn! Vui lòng thử lại.";
        }
    } else {
        $error = "❌ Không đủ sách để mượn! Hiện chỉ còn " . ($check['available'] ?? 0) . " cuốn.";
    }
}

// Lấy thông tin sách
$sql = "SELECT b.*, c.name as category_name 
        FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id 
        WHERE b.id = $book_id";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header("Location: books.php");
    exit();
}

$book = $result->fetch_assoc();

// Lấy sách liên quan (cùng thể loại)
$related_sql = "SELECT * FROM books 
                WHERE category_id = {$book['category_id']} 
                AND id != $book_id 
                AND available > 0
                LIMIT 4";
$related_books = $conn->query($related_sql);

include 'header.php';
?>

<div class="container mt-4">
    <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle-fill"></i> 
        <?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row">
        <!-- Ảnh bìa sách -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-lg book-cover-card">
                <?php
                // Mảng ảnh sách ĐỒNG BỘ cho toàn hệ thống
                $book_images = [
                    1 => 'https://sf-static.upanhlaylink.com/img/image_2025112837f0206abecb6e80f468d4201275766f.jpg" alt="923a128a105332523dd17e2ebdf01f18 (1).jpg',
                    2 => 'https://sf-static.upanhlaylink.com/img/image_20251128936125ac43def41b945af53061ebfa97.jpg" alt="Tôi_thấy_hoa_vàng_trên_cỏ_xanh.jpg',
                    3 => 'https://sf-static.upanhlaylink.com/img/image_202511289fa8e78c4f05a3d900193c389dd534ca.jpg" alt="Screenshot 2025-11-28 164722.png',
                    4 =>  'https://sf-static.upanhlaylink.com/img/image_202511282ad42e2c4272877ddb083939b04b9331.jpg" alt="lich-su-viet-nam-truyen-thong-va-hien-dai.jpg',
                    5 =>  'https://sf-static.upanhlaylink.com/img/image_20251128c520de77ca936ca9f137573ca53f934e.jpg" alt="9786044872643_1_1-510x510.jpg',
                    6 => 'https://sf-static.upanhlaylink.com/img/image_20251128c520de77ca936ca9f137573ca53f934e.jpg" alt="9786044872643_1_1-510x510.jpg',
                    7 => 'https://sf-static.upanhlaylink.com/img/image_20251128c520de77ca936ca9f137573ca53f934e.jpg" alt="9786044872643_1_1-510x510.jpg',
                    8 => 'https://sf-static.upanhlaylink.com/img/image_20251128c520de77ca936ca9f137573ca53f934e.jpg" alt="9786044872643_1_1-510x510.jpg',
                    9 => 'https://sf-static.upanhlaylink.com/img/image_20251128d995f6e24c2499e77b7ae51c59d91cd7.jpg" alt="Screenshot 2025-11-28 214057.png',
                    10 => 'https://images.unsplash.com/photo-1516259762381-22954d7d3ad2?w=600&h=900&fit=crop',
                ];
                
                // Lấy ảnh theo ID sách (đồng bộ với related books và my-borrows)
                $image_url = isset($book_images[$book['id']]) 
                    ? $book_images[$book['id']] 
                    : $book_images[($book['id'] % count($book_images)) + 1];
                ?>
                <img src="<?php echo $image_url; ?>" 
                     class="card-img-top" 
                     alt="<?php echo htmlspecialchars($book['title']); ?>"
                     style="border-radius: 10px 10px 0 0; height: 500px; object-fit: cover;"
                     onerror="this.src='https://via.placeholder.com/600x900/667eea/ffffff?text=<?php echo urlencode($book['title']); ?>'">
                <div class="card-body text-center">
                    <span class="badge bg-primary mb-2 px-3 py-2">
                        <i class="bi bi-tag"></i> 
                        <?php echo htmlspecialchars($book['category_name']); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Thông tin sách -->
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-body">
                    <h2 class="card-title mb-3">
                        <?php echo htmlspecialchars($book['title']); ?>
                    </h2>
                    
                    <div class="book-info mb-4">
                        <p class="mb-2">
                            <i class="bi bi-person-fill text-primary"></i>
                            <strong>Tác giả:</strong> 
                            <?php echo htmlspecialchars($book['author']); ?>
                        </p>
                        <p class="mb-2">
                            <i class="bi bi-building text-success"></i>
                            <strong>Nhà xuất bản:</strong> 
                            <?php echo htmlspecialchars($book['publisher']); ?>
                        </p>
                        <p class="mb-2">
                            <i class="bi bi-calendar text-info"></i>
                            <strong>Năm xuất bản:</strong> 
                            <?php echo $book['publish_year']; ?>
                        </p>
                        <p class="mb-2">
                            <i class="bi bi-upc text-secondary"></i>
                            <strong>ISBN:</strong> 
                            <?php echo htmlspecialchars($book['isbn']); ?>
                        </p>
                        <p class="mb-2">
                            <i class="bi bi-book text-warning"></i>
                            <strong>Số lượng:</strong> 
                            <span class="badge bg-info"><?php echo $book['quantity']; ?> cuốn</span>
                        </p>
                        <p class="mb-2">
                            <i class="bi bi-check-circle text-success"></i>
                            <strong>Còn lại:</strong> 
                            <span class="badge <?php echo $book['available'] > 0 ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo $book['available']; ?> cuốn
                            </span>
                        </p>
                    </div>

                    <hr>

                    <h5><i class="bi bi-file-text"></i> Mô tả:</h5>
                    <p class="text-muted">
                        <?php echo nl2br(htmlspecialchars($book['description'])); ?>
                    </p>

                    <hr>

                    <!-- Form mượn sách -->
                    <?php if (isset($_SESSION['reader_id'])): ?>
                        <?php if ($book['available'] > 0): ?>
                        <form method="POST" class="mt-4">
                            <div class="row align-items-center">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label"><strong>Số lượng mượn:</strong></label>
                                    <select name="quantity" class="form-select" required>
                                        <?php for($i = 1; $i <= min(3, $book['available']); $i++): ?>
                                        <option value="<?php echo $i; ?>"><?php echo $i; ?> cuốn</option>
                                        <?php endfor; ?>
                                    </select>
                                    <small class="text-muted">Tối đa 3 cuốn/lần</small>
                                </div>
                                <div class="col-md-8 mb-3">
                                    <button type="submit" class="btn btn-primary btn-lg w-100">
                                        <i class="bi bi-book"></i> Mượn sách ngay
                                    </button>
                                </div>
                            </div>
                            <div class="alert alert-info">
                                <small>
                                    <i class="bi bi-info-circle"></i>
                                    <strong>Lưu ý:</strong> Sau khi đặt mượn, bạn có <strong>3 ngày</strong> để đến thư viện lấy sách. 
                                    Sau thời hạn, phiếu mượn sẽ tự động bị hủy.
                                </small>
                            </div>
                        </form>
                        <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            <strong>Hết sách!</strong> Hiện tại sách này đã hết. Vui lòng quay lại sau.
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="bi bi-lock"></i>
                        Vui lòng <a href="../login.php" class="alert-link">đăng nhập</a> để mượn sách.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Sách liên quan -->
    <?php if ($related_books->num_rows > 0): ?>
    <div class="mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="mb-0"><i class="bi bi-bookshelf"></i> Sách liên quan</h3>
            <span class="badge bg-primary"><?php echo $related_books->num_rows; ?> cuốn</span>
        </div>
        <div class="row">
            <?php 
            // Mảng ảnh cho tất cả sách (đồng bộ với book-detail và my-borrows)
            $all_book_images = [
                1 =>    'https://sf-static.upanhlaylink.com/img/image_2025112837f0206abecb6e80f468d4201275766f.jpg" alt="923a128a105332523dd17e2ebdf01f18 (1).jpg',
                2 =>  'https://sf-static.upanhlaylink.com/img/image_20251128936125ac43def41b945af53061ebfa97.jpg" alt="Tôi_thấy_hoa_vàng_trên_cỏ_xanh.jpg',
                3 =>   'https://sf-static.upanhlaylink.com/img/image_20251128d995f6e24c2499e77b7ae51c59d91cd7.jpg" alt="Screenshot 2025-11-28 214057.png',
                4 =>   'https://sf-static.upanhlaylink.com/img/image_202511289fa8e78c4f05a3d900193c389dd534ca.jpg" alt="Screenshot 2025-11-28 164722.png',
                5 =>   'https://sf-static.upanhlaylink.com/img/image_202511289fa8e78c4f05a3d900193c389dd534ca.jpg" alt="Screenshot 2025-11-28 164722.png',
                6 =>   'https://sf-static.upanhlaylink.com/img/image_202511289fa8e78c4f05a3d900193c389dd534ca.jpg" alt="Screenshot 2025-11-28 164722.png',
                7 => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400&h=600&fit=crop',
                8 => 'https://images.unsplash.com/photo-1532012197267-da84d127e765?w=400&h=600&fit=crop',
                9 => 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=400&h=600&fit=crop',
                10 =>   'https://sf-static.upanhlaylink.com/img/image_202511289fa8e78c4f05a3d900193c389dd534ca.jpg" alt="Screenshot 2025-11-28 164722.png',
            ];
            
            while ($related = $related_books->fetch_assoc()): 
                // Lấy ảnh theo ID sách (đồng bộ)
                $related_image = isset($all_book_images[$related['id']]) 
                    ? $all_book_images[$related['id']] 
                    : $all_book_images[($related['id'] % count($all_book_images)) + 1];
            ?>
            <div class="col-md-3 col-sm-6 mb-4">
                <div class="card h-100 shadow-sm related-book-card">
                    <div class="position-relative">
                        <img src="<?php echo $related_image; ?>" 
                             class="card-img-top" 
                             alt="<?php echo htmlspecialchars($related['title']); ?>"
                             style="height: 300px; object-fit: cover; border-radius: 10px 10px 0 0;">
                        
                        <!-- Badge số lượng còn -->
                        <div class="position-absolute bottom-0 end-0 m-2">
                            <?php if ($related['available'] > 0): ?>
                                <span class="badge bg-success shadow">
                                    <i class="bi bi-check-circle"></i> Còn <?php echo $related['available']; ?>
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger shadow">
                                    <i class="bi bi-x-circle"></i> Hết sách
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title" style="min-height: 2.5rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" 
                            title="<?php echo htmlspecialchars($related['title']); ?>">
                            <?php echo htmlspecialchars($related['title']); ?>
                        </h6>
                        <p class="card-text text-muted mb-2">
                            <small>
                                <i class="bi bi-person"></i> 
                                <?php echo htmlspecialchars($related['author']); ?>
                            </small>
                        </p>
                        
                        <div class="mt-auto">
                            <a href="book-detail.php?id=<?php echo $related['id']; ?>" 
                               class="btn btn-sm btn-outline-primary w-100">
                                <i class="bi bi-eye"></i> Xem chi tiết
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.card {
    border: none;
    border-radius: 15px;
    overflow: hidden;
}
.book-info p {
    font-size: 1.05rem;
    line-height: 1.8;
}
.book-info i {
    font-size: 1.2rem;
    margin-right: 8px;
}

/* Card ảnh bìa chính */
.book-cover-card {
    transition: transform 0.3s ease;
}
.book-cover-card:hover {
    transform: scale(1.02);
}
.book-cover-card .card-img-top {
    transition: transform 0.5s ease;
}
.book-cover-card:hover .card-img-top {
    transform: scale(1.05);
}

/* Sách liên quan */
.related-book-card {
    transition: all 0.3s ease;
    border: none;
    border-radius: 15px;
    overflow: hidden;
}
.related-book-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.2) !important;
}
.related-book-card .card-img-top {
    transition: transform 0.3s ease;
}
.related-book-card:hover .card-img-top {
    transform: scale(1.1);
}
.related-book-card .badge {
    font-size: 0.75rem;
    padding: 0.4em 0.6em;
}

/* Badge position */
.position-absolute {
    z-index: 10;
}

/* Responsive */
@media (max-width: 768px) {
    .book-cover-card .card-img-top {
        height: 350px !important;
    }
    .related-book-card .card-img-top {
        height: 200px !important;
    }
}
</style>
</div>

<style>
.card {
    border: none;
    border-radius: 15px;
}
.book-info p {
    font-size: 1.05rem;
}
.book-info i {
    font-size: 1.2rem;
    margin-right: 8px;
}
</style>

<?php include 'footer.php'; ?>