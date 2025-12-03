<?php
session_start();
require_once '../config/database.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../admin-login.php");
    exit();
}

// Lấy danh sách thể loại và đếm số sách
$sql = "SELECT c.*, 
        COUNT(b.id) as book_count 
        FROM categories c
        LEFT JOIN books b ON c.id = b.category_id
        GROUP BY c.id
        ORDER BY c.name";
$categories = $conn->query($sql);

include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="bi bi-tags"></i> Quản lý thể loại</h2>
        </div>
        <div class="col-md-6 text-end">
            <a href="add.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Thêm thể loại
            </a>
        </div>
    </div>

    <!-- Thông báo -->
    <?php if (isset($_GET['msg'])): ?>
        <?php if ($_GET['msg'] == 'added'): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> Thêm thể loại thành công!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['msg'] == 'updated'): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> Cập nhật thể loại thành công!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['msg'] == 'deleted'): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> Đã xóa thể loại 
                <strong><?php echo isset($_GET['name']) ? htmlspecialchars($_GET['name']) : ''; ?></strong> thành công!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <?php if ($_GET['error'] == 'has_books'): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> 
                <strong>Không thể xóa!</strong> 
                Thể loại này còn <?php echo isset($_GET['count']) ? $_GET['count'] : ''; ?> cuốn sách. 
                Vui lòng xóa hoặc chuyển sách sang thể loại khác trước.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['error'] == 'delete_failed'): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> Lỗi khi xóa thể loại!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['error'] == 'not_found'): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> Không tìm thấy thể loại!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['error'] == 'invalid_id'): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> ID thể loại không hợp lệ!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Bảng danh sách -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th width="10%">ID</th>
                            <th width="30%">Tên thể loại</th>
                            <th width="40%">Mô tả</th>
                            <th width="10%" class="text-center">Số sách</th>
                            <th width="10%" class="text-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($categories->num_rows > 0): ?>
                            <?php while ($cat = $categories->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $cat['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($cat['name']); ?></strong>
                                </td>
                                <td>
                                    <?php 
                                    $desc = htmlspecialchars($cat['description']);
                                    echo strlen($desc) > 100 ? substr($desc, 0, 100) . '...' : $desc; 
                                    ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info">
                                        <?php echo $cat['book_count']; ?> cuốn
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="edit.php?id=<?php echo $cat['id']; ?>" 
                                       class="btn btn-sm btn-warning" 
                                       title="Sửa">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    
                                    <!-- Luôn cho phép xóa -->
                                    <a href="javascript:void(0)" 
                                       onclick="confirmDelete(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars($cat['name']); ?>', <?php echo $cat['book_count']; ?>)" 
                                       class="btn btn-sm btn-danger" 
                                       title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center">
                                    <div class="alert alert-info mb-0">
                                        <i class="bi bi-info-circle"></i> Chưa có thể loại nào. 
                                        <a href="add.php">Thêm thể loại đầu tiên</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript xác nhận xóa -->
<script>
function confirmDelete(id, name, bookCount) {
    let message = 'Bạn có chắc chắn muốn xóa thể loại "' + name + '" không?\n\n';
    
    if (bookCount > 0) {
        message += '⚠️ CẢNH BÁO: Thể loại này có ' + bookCount + ' cuốn sách.\n';
        message += 'Các sách sẽ được chuyển sang "Chưa phân loại".\n\n';
        message += 'Hành động này không thể hoàn tác!';
    } else {
        message += 'Hành động này không thể hoàn tác!';
    }
    
    if (confirm(message)) {
        window.location.href = 'delete.php?id=' + id;
    }
}

// Tự động ẩn alert sau 5 giây
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<style>
.table tbody tr:hover {
    background-color: #f8f9fa;
}

.btn-secondary {
    cursor: not-allowed;
    opacity: 0.5;
}

.badge {
    font-size: 0.85rem;
    padding: 0.4em 0.6em;
}
</style>

