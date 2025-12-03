<?php
require_once '../config/database.php';

$page_title = 'Tất cả sách';

// Lấy thể loại
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

// Xử lý tìm kiếm và lọc
$where = "1=1";
$search = '';
$category_filter = '';

if (isset($_GET['q']) && !empty($_GET['q'])) {
    $search = clean_input($_GET['q']);
    $where .= " AND (b.title LIKE '%$search%' OR b.author LIKE '%$search%')";
}

if (isset($_GET['category']) && !empty($_GET['category'])) {
    $category_filter = (int)$_GET['category'];
    $where .= " AND b.category_id = $category_filter";
}

// Phân trang
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Đếm tổng số
$total_result = $conn->query("SELECT COUNT(*) as total FROM books b WHERE $where");
$total_books = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_books / $limit);

// Lấy danh sách sách
$sql = "SELECT b.*, c.name as category_name 
        FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id 
        WHERE $where 
        ORDER BY b.created_at DESC 
        LIMIT $limit OFFSET $offset";
$books = $conn->query($sql);

include 'header.php';
?>

<div class="container py-5">
    <h2 class="fw-bold mb-4">Tất cả sách</h2>
    
    <!-- Filter Section -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="books.php" class="row g-3">
                <div class="col-md-6">
                    <input type="text" class="form-control" name="q" 
                           placeholder="Tìm theo tên sách hoặc tác giả..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-4">
                    <select class="form-select" name="category">
                        <option value="">-- Tất cả thể loại --</option>
                        <?php 
                        $categories->data_seek(0);
                        while ($cat = $categories->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo $cat['name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Tìm
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Results Info -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <p class="text-muted mb-0">
                Tìm thấy <strong><?php echo $total_books; ?></strong> kết quả
                <?php if ($search): ?>
                    cho "<strong><?php echo htmlspecialchars($search); ?></strong>"
                <?php endif; ?>
            </p>
        </div>
        <?php if ($search || $category_filter): ?>
        <a href="books.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-x-circle"></i> Xóa bộ lọc
        </a>
        <?php endif; ?>
    </div>
    
    <!-- Books Grid -->
    <?php if ($books->num_rows > 0): ?>
    <div class="row g-4">
        <?php 
        // Mảng ảnh sách thật từ Unsplash
        $book_images = [
            'https://sf-static.upanhlaylink.com/img/image_20251128d995f6e24c2499e77b7ae51c59d91cd7.jpg" alt="Screenshot 2025-11-28 214057.png',
             'https://sf-static.upanhlaylink.com/img/image_2025112837f0206abecb6e80f468d4201275766f.jpg" alt="923a128a105332523dd17e2ebdf01f18 (1).jpg',
            'https://sf-static.upanhlaylink.com/img/image_20251128936125ac43def41b945af53061ebfa97.jpg" alt="Tôi_thấy_hoa_vàng_trên_cỏ_xanh.jpg',
             'https://sf-static.upanhlaylink.com/img/image_202511289fa8e78c4f05a3d900193c389dd534ca.jpg" alt="Screenshot 2025-11-28 164722.png',
                    'https://sf-static.upanhlaylink.com/img/image_202511282ad42e2c4272877ddb083939b04b9331.jpg" alt="lich-su-viet-nam-truyen-thong-va-hien-dai.jpg',
                    'https://sf-static.upanhlaylink.com/img/image_20251128c520de77ca936ca9f137573ca53f934e.jpg" alt="9786044872643_1_1-510x510.jpg',
            'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?w=400',
            'https://images.unsplash.com/photo-1519682337058-a94d519337bc?w=400',
            'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=400',
            'https://images.unsplash.com/photo-1532012197267-da84d127e765?w=400',
            'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400',
            'https://images.unsplash.com/photo-1541963463532-d68292c34b19?w=400',
            'https://images.unsplash.com/photo-1495640388908-05fa85288e61?w=400'
        ];
        
        $index = 0;
        while ($book = $books->fetch_assoc()): 
            $image_url = $book_images[$index % count($book_images)];
            $index++;
        ?>
        <div class="col-md-6 col-lg-3">
            <div class="card book-card h-100">
                <div class="book-cover">
                    <img src="<?php echo $image_url; ?>" alt="<?php echo $book['title']; ?>">
                </div>
                <div class="card-body">
                    <span class="badge category-badge mb-2">
                        <?php echo $book['category_name'] ?? 'Khác'; ?>
                    </span>
                    <h5 class="card-title"><?php echo $book['title']; ?></h5>
                    <p class="text-muted small mb-2">
                        <i class="bi bi-person"></i> <?php echo $book['author']; ?>
                    </p>
                    <p class="text-muted small mb-3">
                        <i class="bi bi-calendar"></i> <?php echo $book['publish_year']; ?>
                    </p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="badge <?php echo $book['available'] > 0 ? 'bg-success' : 'bg-danger'; ?>">
                            <?php echo $book['available'] > 0 ? "Còn: {$book['available']}" : 'Hết sách'; ?>
                        </span>
                        <a href="book-detail.php?id=<?php echo $book['id']; ?>" 
                           class="btn btn-sm btn-outline-primary">
                            Chi tiết <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <nav class="mt-5">
        <ul class="pagination justify-content-center">
            <?php if ($page > 1): ?>
            <li class="page-item">
                <a class="page-link" href="?page=<?php echo $page-1; ?>&q=<?php echo $search; ?>&category=<?php echo $category_filter; ?>">
                    <i class="bi bi-chevron-left"></i>
                </a>
            </li>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&q=<?php echo $search; ?>&category=<?php echo $category_filter; ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
            <li class="page-item">
                <a class="page-link" href="?page=<?php echo $page+1; ?>&q=<?php echo $search; ?>&category=<?php echo $category_filter; ?>">
                    <i class="bi bi-chevron-right"></i>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>
    <?php endif; ?>
    
    <?php else: ?>
    <div class="text-center py-5">
        <i class="bi bi-inbox" style="font-size: 80px; color: #ccc;"></i>
        <h4 class="mt-3 text-muted">Không tìm thấy sách nào</h4>
        <p class="text-muted">Thử tìm kiếm với từ khóa khác</p>
        <a href="books.php" class="btn btn-primary mt-3">Xem tất cả sách</a>
    </div>
    <?php endif; ?>
</div>

<style>
.book-card {
    transition: transform 0.3s, box-shadow 0.3s;
    border: none;
    border-radius: 15px;
    overflow: hidden;
    height: 100%;
}

.book-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.15);
}

.book-cover {
    height: 250px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 80px;
    color: white;
}
.book-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.category-badge {
    background: linear-gradient(135deg, #2563eb, #7c3aed);
    color: white;
    border: none;
}

.pagination .page-link {
    border-radius: 8px;
    margin: 0 3px;
    border: 1px solid #dee2e6;
}

.pagination .page-item.active .page-link {
    background: linear-gradient(135deg, #2563eb, #7c3aed);
    border-color: transparent;
}
</style>

<?php include 'footer.php'; ?>