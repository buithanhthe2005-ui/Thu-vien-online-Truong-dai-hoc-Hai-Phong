<?php
require_once '../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: books.php");
    exit();
}

$id = (int)$_GET['id'];
$success = '';
$error = '';

// Xử lý mượn sách
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['borrow'])) {
    if (!isset($_SESSION['reader_id'])) {
        header("Location: login.php?redirect=book-detail.php?id=$id");
        exit();
    }
    
    $reader_id = $_SESSION['reader_id'];
    $book_id = (int)$_POST['book_id'];
    $quantity = (int)$_POST['quantity'];
    $borrow_date = date('Y-m-d');
    $due_date = date('Y-m-d', strtotime('+14 days')); // Mặc định 14 ngày
    
    // Kiểm tra sách còn đủ không
    $check = $conn->query("SELECT available FROM books WHERE id = $book_id");
    $book_check = $check->fetch_assoc();
    
    if ($book_check['available'] < $quantity) {
        $error = "Chỉ còn {$book_check['available']} cuốn sách!";
    } else {
        // Thêm phiếu mượn cho từng cuốn
        $success_count = 0;
        for ($i = 0; $i < $quantity; $i++) {
            $sql = "INSERT INTO borrows (reader_id, book_id, borrow_date, due_date, status) 
                    VALUES (?, ?, ?, ?, 'borrowed')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiss", $reader_id, $book_id, $borrow_date, $due_date);
            
            if ($stmt->execute()) {
                $success_count++;
            }
        }
        
        if ($success_count > 0) {
            // Giảm số lượng sách còn lại
            $conn->query("UPDATE books SET available = available - $success_count WHERE id = $book_id");
            $success = "Đã mượn thành công $success_count cuốn sách! Vui lòng đến thư viện để nhận sách.";
        } else {
            $error = "Có lỗi xảy ra khi mượn sách!";
        }
    }
}

// Lấy thông tin sách
$sql = "SELECT b.*, c.name as category_name 
        FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id 
        WHERE b.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: books.php");
    exit();
}

$book = $result->fetch_assoc();

// Lấy sách liên quan
$related = $conn->query("SELECT * FROM books 
                        WHERE category_id = {$book['category_id']} 
                        AND id != $id 
                        AND available > 0 
                        LIMIT 4");

$page_title = $book['title'];

// Mảng ảnh sách
$book_images = [
    'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=600',
    'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=600',
    'https://images.unsplash.com/photo-1512820790803-83ca734da794?w=600',
    'https://images.unsplash.com/photo-1589998059171-988d887df646?w=600',
    'https://images.unsplash.com/photo-1524578271613-d550eacf6090?w=600',
    'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?w=600',
    'https://images.unsplash.com/photo-1519682337058-a94d519337bc?w=600',
    'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=600'
];
$main_image = $book_images[$book['id'] % count($book_images)];

include 'header.php';
?>

<div class="container py-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
            <li class="breadcrumb-item"><a href="books.php">Sách</a></li>
            <li class="breadcrumb-item active"><?php echo $book['title']; ?></li>
        </ol>
    </nav>
    
    <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle"></i> <?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="book-cover-large">
                    <img src="<?php echo $main_image; ?>" alt="<?php echo $book['title']; ?>">
                </div>
            </div>
            
            <div class="card border-0 shadow-sm mt-3">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Trạng thái</h6>
                    <?php if ($book['available'] > 0): ?>
                        <div class="alert alert-success mb-3">
                            <i class="bi bi-check-circle"></i>
                            <strong>Còn <?php echo $book['available']; ?> cuốn</strong><br>
                            <small>Có thể mượn ngay</small>
                        </div>
                        
                        <?php if (isset($_SESSION['reader_id'])): ?>
                        <!-- Form mượn sách -->
                        <form method="POST" action="">
                            <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Số lượng muốn mượn:</label>
                                <select class="form-select" name="quantity" required>
                                    <?php for ($i = 1; $i <= min(3, $book['available']); $i++): ?>
                                        <option value="<?php echo $i; ?>"><?php echo $i; ?> cuốn</option>
                                    <?php endfor; ?>
                                </select>
                                <small class="text-muted">Tối đa 3 cuốn/lần mượn</small>
                            </div>
                            
                            <div class="alert alert-info small mb-3">
                                <i class="bi bi-info-circle"></i>
                                Thời gian mượn: <strong>14 ngày</strong><br>
                                Hạn trả: <strong><?php echo date('d/m/Y', strtotime('+14 days')); ?></strong>
                            </div>
                            
                            <button type="submit" name="borrow" class="btn btn-primary w-100">
                                <i class="bi bi-bookmark-plus"></i> Mượn sách
                            </button>
                        </form>
                        <?php else: ?>
                        <a href="login.php?redirect=book-detail.php?id=<?php echo $book['id']; ?>" 
                           class="btn btn-primary w-100">
                            <i class="bi bi-box-arrow-in-right"></i> Đăng nhập để mượn
                        </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert alert-danger mb-0">
                            <i class="bi bi-x-circle"></i>
                            <strong>Tạm hết sách</strong><br>
                            <small>Vui lòng quay lại sau</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <h1 class="fw-bold mb-3"><?php echo $book['title']; ?></h1>
            
            <div class="mb-4">
                <span class="badge category-badge fs-6 px-3 py-2">
                    <i class="bi bi-tag"></i> <?php echo $book['category_name'] ?? 'Chưa phân loại'; ?>
                </span>
            </div>
            
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="fw-bold mb-4">Thông tin chi tiết</h5>
                    
                    <table class="table table-borderless">
                        <tr>
                            <td class="text-muted" width="150">
                                <i class="bi bi-person"></i> Tác giả:
                            </td>
                            <td class="fw-bold"><?php echo $book['author']; ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">
                                <i class="bi bi-building"></i> Nhà xuất bản:
                            </td>
                            <td><?php echo $book['publisher'] ?? 'Đang cập nhật'; ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">
                                <i class="bi bi-calendar"></i> Năm xuất bản:
                            </td>
                            <td><?php echo $book['publish_year'] ?? 'Đang cập nhật'; ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">
                                <i class="bi bi-upc"></i> ISBN:
                            </td>
                            <td><code><?php echo $book['isbn'] ?? 'Không có'; ?></code></td>
                        </tr>
                        <tr>
                            <td class="text-muted">
                                <i class="bi bi-stack"></i> Tổng số:
                            </td>
                            <td><?php echo $book['quantity']; ?> cuốn</td>
                        </tr>
                        <tr>
                            <td class="text-muted">
                                <i class="bi bi-check-circle"></i> Còn lại:
                            </td>
                            <td>
                                <span class="badge <?php echo $book['available'] > 0 ? 'bg-success' : 'bg-danger'; ?> fs-6">
                                    <?php echo $book['available']; ?> cuốn
                                </span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <?php if ($book['description']): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">Mô tả</h5>
                    <p class="text-muted" style="line-height: 1.8;">
                        <?php echo nl2br($book['description']); ?>
                    </p>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle"></i>
                <strong>Lưu ý:</strong> 
                Sau khi đặt mượn sách trực tuyến, vui lòng đến thư viện trong vòng 3 ngày để nhận sách. 
                Quá thời gian sẽ tự động hủy đặt chỗ.
            </div>
        </div>
    </div>
    
    <!-- Related Books -->
    <?php if ($related->num_rows > 0): ?>
    <div class="mt-5">
        <h3 class="fw-bold mb-4">Sách liên quan</h3>
        <div class="row g-4">
            <?php 
            $rel_index = 0;
            while ($rel_book = $related->fetch_assoc()): 
                $rel_image = $book_images[$rel_index % count($book_images)];
                $rel_index++;
            ?>
            <div class="col-md-3">
                <div class="card book-card h-100">
                    <div class="book-cover" style="height: 200px;">
                        <img src="<?php echo $rel_image; ?>" alt="<?php echo $rel_book['title']; ?>">
                    </div>
                    <div class="card-body">
                        <h6 class="card-title"><?php echo $rel_book['title']; ?></h6>
                        <p class="text-muted small mb-2">
                            <i class="bi bi-person"></i> <?php echo $rel_book['author']; ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="badge bg-success">Còn: <?php echo $rel_book['available']; ?></span>
                            <a href="book-detail.php?id=<?php echo $rel_book['id']; ?>" 
                               class="btn btn-sm btn-outline-primary">
                                Xem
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
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background: #f8f9fa;
}

.book-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.book-cover-large {
    height: 500px;
    overflow: hidden;
    background: #f8f9fa;
}

.book-cover-large img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.category-badge {
    background: linear-gradient(135deg, #2563eb, #7c3aed);
    color: white;
    border: none;
}
</style>

<?php include 'footer.php'; ?>