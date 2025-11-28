<?php
require_once '../config/database.php';
check_login();

$page_title = 'Quản lý sách';
$base_url = '..';

// Lấy danh sách sách
$sql = "SELECT b.*, c.name as category_name 
        FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id 
        ORDER BY b.created_at DESC";
$books = $conn->query($sql);

// Xử lý xóa
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM books WHERE id = $id");
    header("Location: index.php?msg=deleted");
    exit();
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-book"></i> Quản lý sách</h2>
            <a href="add.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Thêm sách mới
            </a>
        </div>
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php
                switch ($_GET['msg']) {
                    case 'added': echo 'Thêm sách thành công!'; break;
                    case 'updated': echo 'Cập nhật sách thành công!'; break;
                    case 'deleted': echo 'Xóa sách thành công!'; break;
                }
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <div class="mb-3">
                    <input type="text" id="searchInput" class="form-control" placeholder="Tìm kiếm sách..." onkeyup="searchTable()">
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover" id="dataTable">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Tên sách</th>
                                <th>Tác giả</th>
                                <th>Thể loại</th>
                                <th>ISBN</th>
                                <th>NXB</th>
                                <th>Năm XB</th>
                                <th>Tổng số</th>
                                <th>Còn lại</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($book = $books->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $book['id']; ?></td>
                                <td><strong><?php echo $book['title']; ?></strong></td>
                                <td><?php echo $book['author']; ?></td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $book['category_name'] ?? 'Chưa phân loại'; ?>
                                    </span>
                                </td>
                                <td><?php echo $book['isbn']; ?></td>
                                <td><?php echo $book['publisher']; ?></td>
                                <td><?php echo $book['publish_year']; ?></td>
                                <td><?php echo $book['quantity']; ?></td>
                                <td>
                                    <span class="badge <?php echo $book['available'] > 0 ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo $book['available']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit.php?id=<?php echo $book['id']; ?>" class="btn btn-warning" title="Sửa">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="index.php?delete=<?php echo $book['id']; ?>" 
                                           class="btn btn-danger" 
                                           title="Xóa"
                                           onclick="return confirmDelete('Bạn có chắc muốn xóa sách này?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

