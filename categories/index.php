<?php
require_once '../config/database.php';
check_login();

$page_title = 'Quản lý thể loại';
$base_url = '..';

// Lấy danh sách thể loại kèm số lượng sách
$sql = "SELECT c.*, COUNT(b.id) as book_count 
        FROM categories c 
        LEFT JOIN books b ON c.id = b.category_id 
        GROUP BY c.id 
        ORDER BY c.name";
$categories = $conn->query($sql);

// Xử lý xóa
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Kiểm tra xem thể loại có sách không
    $check = $conn->query("SELECT COUNT(*) as total FROM books WHERE category_id = $id");
    $result = $check->fetch_assoc();
    
    if ($result['total'] > 0) {
        header("Location: index.php?error=has_books");
    } else {
        $conn->query("DELETE FROM categories WHERE id = $id");
        header("Location: index.php?msg=deleted");
    }
    exit();
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-tags"></i> Quản lý thể loại sách</h2>
            <a href="add.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Thêm thể loại
            </a>
        </div>
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php
                switch ($_GET['msg']) {
                    case 'added': echo 'Thêm thể loại thành công!'; break;
                    case 'updated': echo 'Cập nhật thể loại thành công!'; break;
                    case 'deleted': echo 'Xóa thể loại thành công!'; break;
                }
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error']) && $_GET['error'] == 'has_books'): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                Không thể xóa thể loại này vì còn sách thuộc thể loại!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th width="80">ID</th>
                                <th>Tên thể loại</th>
                                <th>Mô tả</th>
                                <th width="120">Số lượng sách</th>
                                <th width="150">Ngày tạo</th>
                                <th width="120">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($category = $categories->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $category['id']; ?></td>
                                <td>
                                    <strong><?php echo $category['name']; ?></strong>
                                </td>
                                <td><?php echo $category['description'] ?: '-'; ?></td>
                                <td>
                                    <span class="badge bg-primary">
                                        <?php echo $category['book_count']; ?> sách
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($category['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit.php?id=<?php echo $category['id']; ?>" 
                                           class="btn btn-warning" title="Sửa">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if ($category['book_count'] == 0): ?>
                                        <a href="index.php?delete=<?php echo $category['id']; ?>" 
                                           class="btn btn-danger" 
                                           title="Xóa"
                                           onclick="return confirmDelete('Bạn có chắc muốn xóa thể loại này?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                        <?php else: ?>
                                        <button class="btn btn-secondary" disabled title="Không thể xóa vì còn sách">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if ($categories->num_rows == 0): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Chưa có thể loại nào
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
