<?php
require_once '../config/database.php';
check_login();

$page_title = 'Sửa thông tin sách';
$base_url = '..';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int)$_GET['id'];

// Lấy thông tin sách
$result = $conn->query("SELECT * FROM books WHERE id = $id");
if ($result->num_rows == 0) {
    header("Location: index.php");
    exit();
}
$book = $result->fetch_assoc();

// Lấy danh sách thể loại
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = clean_input($_POST['title']);
    $author = clean_input($_POST['author']);
    $category_id = (int)$_POST['category_id'];
    $isbn = clean_input($_POST['isbn']);
    $publisher = clean_input($_POST['publisher']);
    $publish_year = (int)$_POST['publish_year'];
    $quantity = (int)$_POST['quantity'];
    $description = clean_input($_POST['description']);
    
    // Tính số lượng còn lại mới
    $borrowed = $book['quantity'] - $book['available'];
    $new_available = $quantity - $borrowed;
    
    if ($new_available < 0) {
        $error = 'Số lượng mới không được nhỏ hơn số đang mượn (' . $borrowed . ')!';
    } elseif (empty($title) || empty($author)) {
        $error = 'Vui lòng điền đầy đủ thông tin!';
    } else {
        $sql = "UPDATE books SET 
                title = ?, author = ?, category_id = ?, isbn = ?, 
                publisher = ?, publish_year = ?, quantity = ?, 
                available = ?, description = ? 
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssissiiisi", $title, $author, $category_id, $isbn, 
                         $publisher, $publish_year, $quantity, $new_available, $description, $id);
        
        if ($stmt->execute()) {
            header("Location: index.php?msg=updated");
            exit();
        } else {
            $error = 'Có lỗi xảy ra: ' . $conn->error;
        }
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-pencil"></i> Sửa thông tin sách</h2>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Quay lại
            </a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card form-card">
            <div class="card-body">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tên sách <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" 
                                   value="<?php echo $book['title']; ?>" required>
                            <div class="invalid-feedback">Vui lòng nhập tên sách</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tác giả <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="author" 
                                   value="<?php echo $book['author']; ?>" required>
                            <div class="invalid-feedback">Vui lòng nhập tác giả</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Thể loại</label>
                            <select class="form-select" name="category_id">
                                <option value="">-- Chọn thể loại --</option>
                                <?php while ($cat = $categories->fetch_assoc()): ?>
                                    <option value="<?php echo $cat['id']; ?>" 
                                            <?php echo $book['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo $cat['name']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ISBN</label>
                            <input type="text" class="form-control" name="isbn" 
                                   value="<?php echo $book['isbn']; ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nhà xuất bản</label>
                            <input type="text" class="form-control" name="publisher" 
                                   value="<?php echo $book['publisher']; ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Năm xuất bản</label>
                            <input type="number" class="form-control" name="publish_year" 
                                   value="<?php echo $book['publish_year']; ?>" min="1900" max="2100">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Số lượng <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="quantity" 
                               value="<?php echo $book['quantity']; ?>" min="0" required>
                        <div class="form-text">
                            Đang mượn: <?php echo $book['quantity'] - $book['available']; ?> cuốn | 
                            Còn lại: <?php echo $book['available']; ?> cuốn
                        </div>
                        <div class="invalid-feedback">Vui lòng nhập số lượng</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Mô tả</label>
                        <textarea class="form-control" name="description" rows="4"><?php echo $book['description']; ?></textarea>
                    </div>
                    
                    <div class="alert alert-info">
                        <small>
                            <i class="bi bi-info-circle"></i>
                            <strong>Ngày thêm:</strong> <?php echo date('d/m/Y H:i', strtotime($book['created_at'])); ?>
                        </small>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Hủy
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Cập nhật
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
validateForm('bookForm');
</script>

<?php include '../includes/footer.php'; ?>