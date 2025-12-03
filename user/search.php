<?php
session_start();
require_once '../config/database.php';

// Lấy từ khóa tìm kiếm
$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Query tìm kiếm
if (!empty($keyword)) {
    $keyword_escaped = $conn->real_escape_string($keyword);
    
    $sql = "SELECT b.*, c.name as category_name 
            FROM books b 
            LEFT JOIN categories c ON b.category_id = c.id 
            WHERE (b.title LIKE '%$keyword_escaped%' 
                   OR b.author LIKE '%$keyword_escaped%'
                   OR b.isbn LIKE '%$keyword_escaped%'
                   OR b.publisher LIKE '%$keyword_escaped%')";
    
    if ($category_id > 0) {
        $sql .= " AND b.category_id = $category_id";
    }
    
    $sql .= " ORDER BY b.title ASC";
    $results = $conn->query($sql);
} else {
    $results = null;
}

// Lấy danh sách thể loại cho filter
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

include 'header.php';
?>

<div class="container mt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2><i class="bi bi-search"></i> Tìm kiếm sách</h2>
            <?php if (!empty($keyword)): ?>
            <p class="text-muted">
                Kết quả tìm kiếm cho: <strong>"<?php echo htmlspecialchars($keyword); ?>"</strong>
            </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Form tìm kiếm -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="GET" action="search.php">
                <div class="row g-3">
                    <div class="col-md-8 d-flex align-items-center">
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-primary text-white">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" 
                                   name="q" 
                                   class="form-control" 
                                   placeholder="Tìm theo tên sách, tác giả, ISBN, nhà xuất bản..."
                                   value="<?php echo htmlspecialchars($keyword); ?>"
                                   autofocus>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <button type="submit" class="btn btn-primary btn-lg me-2">
                            <i class="bi bi-search"></i> Tìm kiếm
                        </button>
                        <a href="search.php" class="btn btn-outline-secondary btn-lg">
                            <i class="bi bi-arrow-clockwise"></i> Làm mới
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Kết quả tìm kiếm -->
    <?php if ($results !== null): ?>
        <?php if ($results->num_rows > 0): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> 
                Tìm thấy <strong><?php echo $results->num_rows; ?></strong> kết quả
            </div>

            <div class="row">
                <?php 
                // Mảng ảnh sách ĐỒNG BỘ (giống book-detail.php và my-borrows.php)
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
                    10 => 'https://images.unsplash.com/photo-1516259762381-22954d7d3ad2?w=400&h=600&fit=crop',
                ];
                
                while ($book = $results->fetch_assoc()): 
                    // Lấy ảnh theo ID sách (ĐỒNG BỘ 100%)
                    $book_id = $book['id'];
                    $image_url = isset($book_images[$book_id]) 
                        ? $book_images[$book_id] 
                        : $book_images[($book_id % count($book_images)) + 1];
                ?>
                <div class="col-md-3 col-sm-6 mb-4">
                    <div class="card h-100 shadow-sm search-result-card">
                        <!-- Ảnh bìa sách -->
                        <div class="position-relative">
                            <img src="<?php echo $image_url; ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($book['title']); ?>"
                                 style="height: 300px; object-fit: cover;">
                            
                            <!-- Badge số lượng -->
                            <div class="position-absolute bottom-0 end-0 m-2">
                                <?php if ($book['available'] > 0): ?>
                                    <span class="badge bg-success shadow">
                                        <i class="bi bi-check-circle"></i> Còn <?php echo $book['available']; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger shadow">
                                        <i class="bi bi-x-circle"></i> Hết sách
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="card-body d-flex flex-column">
                            <!-- Thể loại -->
                            <div class="mb-2">
                                <span class="badge bg-primary">
                                    <?php echo htmlspecialchars($book['category_name']); ?>
                                </span>
                            </div>
                            
                            <!-- Tên sách -->
                            <h6 class="card-title" 
                                style="min-height: 2.5rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"
                                title="<?php echo htmlspecialchars($book['title']); ?>">
                                <?php 
                                // Highlight từ khóa trong tên sách
                                $title = htmlspecialchars($book['title']);
                                if (!empty($keyword)) {
                                    $title = preg_replace('/(' . preg_quote($keyword, '/') . ')/i', '<mark>$1</mark>', $title);
                                }
                                echo $title;
                                ?>
                            </h6>
                            
                            <!-- Tác giả -->
                            <p class="card-text text-muted mb-2">
                                <small>
                                    <i class="bi bi-person"></i> 
                                    <?php 
                                    // Highlight từ khóa trong tác giả
                                    $author = htmlspecialchars($book['author']);
                                    if (!empty($keyword)) {
                                        $author = preg_replace('/(' . preg_quote($keyword, '/') . ')/i', '<mark>$1</mark>', $author);
                                    }
                                    echo $author;
                                    ?>
                                </small>
                            </p>
                            
                            <!-- Thông tin thêm -->
                            <p class="card-text">
                                <small class="text-muted">
                                    <i class="bi bi-building"></i> <?php echo htmlspecialchars($book['publisher']); ?>
                                </small>
                            </p>
                            
                            <!-- Nút xem chi tiết -->
                            <div class="mt-auto">
                                <a href="book-detail.php?id=<?php echo $book['id']; ?>" 
                                   class="btn btn-sm btn-primary w-100">
                                    <i class="bi bi-eye"></i> Xem chi tiết
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            
        <?php else: ?>
            <!-- Không tìm thấy -->
            <div class="alert alert-warning">
                <h5><i class="bi bi-exclamation-triangle"></i> Không tìm thấy kết quả</h5>
                <p class="mb-0">
                    Không tìm thấy sách nào phù hợp với từ khóa 
                    <strong>"<?php echo htmlspecialchars($keyword); ?>"</strong>
                </p>
                <hr>
                <p class="mb-0">
                    <strong>Gợi ý:</strong>
                </p>
                <ul>
                    <li>Kiểm tra chính tả từ khóa</li>
                    <li>Thử tìm với từ khóa khác</li>
                    <li>Thử tìm theo tác giả hoặc nhà xuất bản</li>
                    <li>Xem <a href="books.php">tất cả sách</a> trong thư viện</li>
                </ul>
            </div>
        <?php endif; ?>
        
    <?php else: ?>
        <!-- Chưa tìm kiếm -->
        <div class="text-center py-5">
            <i class="bi bi-search" style="font-size: 5rem; color: #ccc;"></i>
            <h4 class="mt-3 text-muted">Nhập từ khóa để tìm kiếm</h4>
            <p class="text-muted">Tìm kiếm theo tên sách, tác giả, ISBN hoặc nhà xuất bản</p>
        </div>
        
        <!-- Gợi ý tìm kiếm -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-lightbulb"></i> Gợi ý tìm kiếm</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6><i class="bi bi-book"></i> Ví dụ tìm theo tên sách:</h6>
                        <ul>
                            <li><a href="search.php?q=Lập trình">Lập trình</a></li>
                            <li><a href="search.php?q=Lịch Sử">Lịch sử</a></li>
                            <li><a href="search.php?q=Kinh Tế">Kinh tế</a></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6><i class="bi bi-person"></i> Ví dụ tìm theo tác giả:</h6>
                        <ul>
                            <li><a href="search.php?q=Nguyễn">Nguyễn</a></li>
                            <li><a href="search.php?q=Trần">Trần</a></li>
                            <li><a href="search.php?q=Lê">Lê</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.search-result-card {
    transition: all 0.3s ease;
    border: none;
    border-radius: 15px;
    overflow: hidden;
}
.search-result-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.2) !important;
}
.search-result-card .card-img-top {
    transition: transform 0.3s ease;
}
.search-result-card:hover .card-img-top {
    transform: scale(1.1);
}
.search-result-card mark {
    background-color: #fff59d;
    padding: 2px 4px;
    border-radius: 3px;
    font-weight: bold;
}
.position-absolute {
    z-index: 10;
}
.input-group-text {
    font-size: 1.2rem;
}
</style>

<?php include 'footer.php'; ?>