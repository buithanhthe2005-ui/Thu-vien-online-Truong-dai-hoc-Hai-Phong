<?php
require_once '../config/database.php';

$page_title = 'Tìm kiếm sách';

// Lấy từ khóa tìm kiếm
$search = isset($_GET['q']) ? clean_input($_GET['q']) : '';

if (empty($search)) {
    header("Location: books.php");
    exit();
}

// Phân trang
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Tìm kiếm
$search_query = "%$search%";
$count_sql = "SELECT COUNT(*) as total FROM books 
              WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ?";
$stmt = $conn->prepare($count_sql);
$stmt->bind_param("sss", $search_query, $search_query, $search_query);
$stmt->execute();
$total_books = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_books / $limit);

// Lấy kết quả
$sql = "SELECT b.*, c.name as category_name 
        FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id 
        WHERE b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?
        ORDER BY b.created_at DESC 
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sssii", $search_query, $search_query, $search_query, $limit, $offset);
$stmt->execute();
$books = $stmt->get_result();

include 'header.php';
?>

<div class="container py-5">
    <h2 class="fw-bold mb-4">
        <i class="bi bi-search"></i> Kết quả tìm kiếm
    </h2>
    
    <!-- Search Box -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="search.php" class="row g-3">
                <div class="col-md-10">
                    <input type="text" class="form-control form-control-lg" name="q" 
                           placeholder="Tìm theo tên sách, tác giả hoặc ISBN..." 
                           value="<?php echo htmlspecialchars($search); ?>" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        <i class="bi bi-search"></i> Tìm
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Results Info -->
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i>
        Tìm thấy <strong><?php echo $total_books; ?></strong> kết quả cho 
        "<strong><?php echo htmlspecialchars($search); ?></strong>"
    </div>
    
    <!-- Books Grid -->
    <?php if ($books->num_rows > 0): ?>
    <div class="row g-4">
        <?php 
        $book_images = [
            'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=400',
            'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=400',
            'https://images.unsplash.com/photo-1512820790803-83ca734da794?w=400',
            'https://images.unsplash.com/photo-1589998059171-988d887df646?w=400',
            'https://images.unsplash.com/photo-1524578271613-d550eacf6090?w=400',
            'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?w=400',
            'https://images.unsplash.com/photo-1519682337058-a94d519337bc?w=400',
            'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=400'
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
                <a class="page-link" href="?q=<?php echo urlencode($search); ?>&page=<?php echo $page-1; ?>">
                    <i class="bi bi-chevron-left"></i>
                </a>
            </li>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?q=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
            <li class="page-item">
                <a class="page-link" href="?q=<?php echo urlencode($search); ?>&page=<?php echo $page+1; ?>">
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
        <h4 class="mt-3 text-muted">Không tìm thấy kết quả</h4>
        <p class="text-muted">Thử tìm kiếm với từ khóa khác hoặc xem tất cả sách</p>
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
}

.book-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
}

.book-cover {
    height: 250px;
    overflow: hidden;
    background: #f8f9fa;
}

.book-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.category-badge {
    background: linear-gradient(135deg, #2563eb, #7c3aed);
    color: white;
}

.pagination .page-link {
    border-radius: 8px;
    margin: 0 3px;
}

.pagination .page-item.active .page-link {
    background: linear-gradient(135deg, #2563eb, #7c3aed);
    border-color: transparent;
}
</style>

<?php include 'footer.php'; ?>