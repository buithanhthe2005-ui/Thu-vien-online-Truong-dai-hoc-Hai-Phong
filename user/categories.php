<?php
require_once '../config/database.php';

$page_title = 'Thể loại sách';

// Lấy danh sách thể loại kèm số lượng sách
$categories = $conn->query("SELECT c.*, COUNT(b.id) as book_count 
                            FROM categories c 
                            LEFT JOIN books b ON c.id = b.category_id 
                            GROUP BY c.id 
                            ORDER BY c.name");

include 'header.php';
?>

<div class="container py-5">
    <h2 class="fw-bold mb-4">
        <i class="bi bi-tags"></i> Thể loại sách
    </h2>
    
    <p class="lead text-muted mb-5">Khám phá sách theo từng thể loại yêu thích của bạn</p>
    
    <div class="row g-4">
        <?php 
        $colors = [
            'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
            'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
            'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
            'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
            'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
            'linear-gradient(135deg, #30cfd0 0%, #330867 100%)',
            'linear-gradient(135deg, #a8edea 0%, #fed6e3 100%)',
            'linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%)'
        ];
        
        $icons = [
            'bi-book-fill',
            'bi-journal-text',
            'bi-bookmark-fill',
            'bi-collection',
            'bi-newspaper',
            'bi-file-text',
            'bi-card-text',
            'bi-book-half'
        ];
        
        $index = 0;
        while ($category = $categories->fetch_assoc()): 
            $color = $colors[$index % count($colors)];
            $icon = $icons[$index % count($icons)];
            $index++;
        ?>
        <div class="col-md-6 col-lg-3">
            <a href="books.php?category=<?php echo $category['id']; ?>" class="text-decoration-none">
                <div class="card category-card h-100 border-0 shadow-sm" style="background: <?php echo $color; ?>;">
                    <div class="card-body text-white text-center p-4">
                        <i class="bi <?php echo $icon; ?>" style="font-size: 50px; opacity: 0.9;"></i>
                        <h4 class="mt-3 mb-2 fw-bold"><?php echo $category['name']; ?></h4>
                        <p class="mb-3 opacity-75" style="font-size: 14px;">
                            <?php echo $category['description'] ?: 'Khám phá thể loại này'; ?>
                        </p>
                        <div class="d-flex justify-content-center align-items-center">
                            <span class="badge bg-white text-dark px-3 py-2">
                                <?php echo $category['book_count']; ?> cuốn sách
                            </span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <?php endwhile; ?>
        
        <?php if ($categories->num_rows == 0): ?>
        <div class="col-12">
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size: 80px; color: #ccc;"></i>
                <h4 class="mt-3 text-muted">Chưa có thể loại nào</h4>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.category-card {
    transition: transform 0.3s, box-shadow 0.3s;
    border-radius: 20px;
    cursor: pointer;
}

.category-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.2) !important;
}

.category-card .card-body {
    position: relative;
    overflow: hidden;
}

.category-card .card-body::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: radial-gradient(circle at top right, rgba(255,255,255,0.2), transparent);
}

.category-card h4,
.category-card p,
.category-card i {
    position: relative;
    z-index: 1;
}
</style>

<?php include 'footer.php'; ?>