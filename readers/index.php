<?php
require_once '../config/database.php';
check_login();

$page_title = 'Quản lý độc giả';
$base_url = '..';

// Lấy danh sách độc giả
$readers = $conn->query("SELECT * FROM readers ORDER BY created_at DESC");

// Xử lý xóa
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM readers WHERE id = $id");
    header("Location: index.php?msg=deleted");
    exit();
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-people"></i> Quản lý độc giả</h2>
            <a href="add.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Thêm độc giả
            </a>
        </div>
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php
                switch ($_GET['msg']) {
                    case 'added': echo 'Thêm độc giả thành công!'; break;
                    case 'updated': echo 'Cập nhật độc giả thành công!'; break;
                    case 'deleted': echo 'Xóa độc giả thành công!'; break;
                }
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <div class="mb-3">
                    <input type="text" id="searchInput" class="form-control" placeholder="Tìm kiếm độc giả..." onkeyup="searchTable()">
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover" id="dataTable">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Họ tên</th>
                                <th>Email</th>
                                <th>Số điện thoại</th>
                                <th>Địa chỉ</th>
                                <th>Số thẻ</th>
                                <th>Trạng thái</th>
                                <th>Ngày đăng ký</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($reader = $readers->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $reader['id']; ?></td>
                                <td><strong><?php echo $reader['full_name']; ?></strong></td>
                                <td><?php echo $reader['email']; ?></td>
                                <td><?php echo $reader['phone']; ?></td>
                                <td><?php echo $reader['address']; ?></td>
                                <td><code><?php echo $reader['card_number']; ?></code></td>
                                <td>
                                    <?php if ($reader['status'] == 'active'): ?>
                                        <span class="badge status-active">Hoạt động</span>
                                    <?php else: ?>
                                        <span class="badge status-inactive">Ngưng hoạt động</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($reader['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit.php?id=<?php echo $reader['id']; ?>" class="btn btn-warning" title="Sửa">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="index.php?delete=<?php echo $reader['id']; ?>" 
                                           class="btn btn-danger" 
                                           title="Xóa"
                                           onclick="return confirmDelete('Bạn có chắc muốn xóa độc giả này?')">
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
