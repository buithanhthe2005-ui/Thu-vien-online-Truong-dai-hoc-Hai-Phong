<?php
require_once '../config/database.php';

// Lấy sách mới nhất
$new_books = $conn->query("SELECT b.*, c.name as category_name 
                           FROM books b 
                           LEFT JOIN categories c ON b.category_id = c.id 
                           WHERE b.available > 0 
                           ORDER BY b.created_at DESC 
                           LIMIT 8");

$page_title = 'Thư viện trực tuyến';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #7c3aed;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 100px 0 80px;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><rect width="100" height="100" fill="none"/><path d="M0 0L50 50L0 100L100 100L50 50L100 0Z" fill="white" opacity="0.05"/></svg>');
            opacity: 0.1;
        }
        
        .hero-content {
            position: relative;
            z-index: 1;
        }
        
        .search-box {
            background: white;
            border-radius: 50px;
            padding: 8px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        .search-box input {
            border: none;
            padding: 12px 24px;
            font-size: 16px;
        }
        
        .search-box input:focus {
            outline: none;
            box-shadow: none;
        }
        
        .search-box button {
            border-radius: 50px;
            padding: 12px 32px;
        }
        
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
            height: 300px;
            overflow: hidden;
            position: relative;
            background: #f8f9fa;
        }
        
        .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .navbar-custom {
            background: white !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .section-title {
            position: relative;
            display: inline-block;
            margin-bottom: 40px;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border-radius: 2px;
        }
        
        .category-badge {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light navbar-custom sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="bi bi-book text-primary"></i> Thư viện Đại học Hải Phòng
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Trang chủ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="books.php">Tất cả sách</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="categories.php">Thể loại</a>
                    </li>
                    <?php if (isset($_SESSION['reader_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="my-borrows.php">
                            <i class="bi bi-book-half"></i> Sách của tôi
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?php echo $_SESSION['reader_name']; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">Thông tin cá nhân</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Đăng xuất</a></li>
                        </ul>
                    </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-primary rounded-pill px-4" href="login.php">
                            <i class="bi bi-box-arrow-in-right"></i> Đăng nhập
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container hero-content">
            <div class="row align-items-center">
                <div class="col-lg-8 mx-auto text-center">
                    <h1 class="display-4 fw-bold mb-4">Khám phá thế giới tri thức</h1>
                    <p class="lead mb-5">Hàng ngàn đầu sách đang chờ bạn khám phá. Tìm kiếm, đọc và học hỏi mọi lúc mọi nơi.</p>
                    
                    <!-- Search Box -->
                    <form action="search.php" method="GET" class="search-box">
                        <div class="row g-0 align-items-center">
                            <div class="col">
                                <input type="text" name="q" class="form-control form-control-lg" 
                                       placeholder="Tìm kiếm sách, tác giả..." required>
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-search"></i> Tìm kiếm
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- New Books Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title fw-bold">Sách mới nhất</h2>
            <div class="row g-4 mt-2">
                <?php 
                // Mảng ảnh sách mẫu từ các nguồn miễn phí
                $book_images = [
                     'https://sf-static.upanhlaylink.com/img/image_20251128d995f6e24c2499e77b7ae51c59d91cd7.jpg" alt="Screenshot 2025-11-28 214057.png',
                    'https://sf-static.upanhlaylink.com/img/image_2025112837f0206abecb6e80f468d4201275766f.jpg" alt="923a128a105332523dd17e2ebdf01f18 (1).jpg',
                    'https://sf-static.upanhlaylink.com/img/image_20251128936125ac43def41b945af53061ebfa97.jpg" alt="Tôi_thấy_hoa_vàng_trên_cỏ_xanh.jpg',
                    'https://sf-static.upanhlaylink.com/img/image_202511289fa8e78c4f05a3d900193c389dd534ca.jpg" alt="Screenshot 2025-11-28 164722.png',
                    'https://sf-static.upanhlaylink.com/img/image_202511282ad42e2c4272877ddb083939b04b9331.jpg" alt="lich-su-viet-nam-truyen-thong-va-hien-dai.jpg',
                    'https://sf-static.upanhlaylink.com/img/image_20251128c520de77ca936ca9f137573ca53f934e.jpg" alt="9786044872643_1_1-510x510.jpg',
                    'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?w=400',
                    'https://images.unsplash.com/photo-1519682337058-a94d519337bc?w=400',
                    'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=400'
                ];
                
                $index = 0;
                while ($book = $new_books->fetch_assoc()): 
                    $image_url = $book_images[$index % count($book_images)];
                    $index++;
                ?>
                <div class="col-md-6 col-lg-3">
                    <div class="card book-card">
                        <div class="book-cover">
                            <img src="<?php echo $image_url; ?>" alt="<?php echo $book['title']; ?>">
                        </div>
                        <div class="card-body">
                            <span class="badge category-badge mb-2"><?php echo $book['category_name'] ?? 'Khác'; ?></span>
                            <h5 class="card-title"><?php echo $book['title']; ?></h5>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-person"></i> <?php echo $book['author']; ?>
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge bg-success">Còn: <?php echo $book['available']; ?></span>
                                <a href="book-detail.php?id=<?php echo $book['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    Chi tiết <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            
            <div class="text-center mt-5">
                <a href="books.php" class="btn btn-primary btn-lg rounded-pill px-5">
                    Xem tất cả sách <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5 class="fw-bold mb-3">
                        <i class="bi bi-book"></i> Thư viện Đại học Hải Phòng
                    </h5>
                    <p class="text-light">Thư viện Đại học Hải Phòng - Nơi hội tụ tri thức và nghiên cứu khoa học.</p>
                    <div class="mt-3">
                        <a href="https://www.facebook.com/thuviendhhp" target="_blank" class="text-white me-3">
                            <i class="bi bi-facebook fs-5"></i>
                        </a>
                        <a href="#" class="text-white me-3"><i class="bi bi-youtube fs-5"></i></a>
                        <a href="https://lib.dhhp.edu.vn" class="text-white me-3"><i class="bi bi-globe fs-5"></i></a>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <h6 class="fw-bold mb-3">Liên kết nhanh</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <a href="index.php" class="text-light text-decoration-none">
                                <i class="bi bi-chevron-right"></i> Trang chủ
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="books.php" class="text-light text-decoration-none">
                                <i class="bi bi-chevron-right"></i> Tất cả sách
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="categories.php" class="text-light text-decoration-none">
                                <i class="bi bi-chevron-right"></i> Thể loại sách
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="https://dhhp.edu.vn" target="_blank" class="text-light text-decoration-none">
                                <i class="bi bi-chevron-right"></i> Website chính thức ĐHHP
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="../login.php" class="text-light text-decoration-none">
                                <i class="bi bi-chevron-right"></i> Quản trị viên
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h6 class="fw-bold mb-3">Thông tin liên hệ</h6>
                    <div class="mb-3">
                        <p class="text-white mb-1">
                            <i class="bi bi-geo-alt-fill text-primary"></i> 
                            <strong>Địa chỉ:</strong>
                        </p>
                        <p class="text-light ps-4 mb-2">
                            Toà C4, Số 171 Phan Đăng Lưu, Phù Liễn, TP.Hải Phòng<br>
                        </p>
                    </div>
                    
                    <div class="mb-3">
                        <p class="text-white mb-1">
                            <i class="bi bi-telephone-fill text-success"></i> 
                            <strong>Điện thoại:</strong>
                        </p>
                        <p class="text-light ps-4 mb-0">094 559 19 24</p>
                    </div>
                    
                    <div class="mb-3">
                        <p class="text-white mb-1">
                            <i class="bi bi-envelope-fill text-danger"></i> 
                            <strong>Email:</strong>
                        </p>
                        <p class="text-light ps-4 mb-0">trungtamtttv@dhhp.edu.vn</p>
                    </div>
                    
                    <div class="mb-3">
                        <p class="text-white mb-1">
                            <i class="bi bi-globe text-info"></i> 
                            <strong>Website:</strong>
                        </p>
                        <p class="ps-4 mb-0">
                            <a href="https://sv.dhhp.edu.vn/" target="_blank" class="text-primary text-decoration-none">
                                sv.dhhp.edu.vn <i class="bi bi-box-arrow-up-right small"></i>
                            </a>
                        </p>
                    </div>
                    
                    <div class="mb-0">
                        <p class="text-white mb-1">
                            <i class="bi bi-clock-fill text-warning"></i> 
                            <strong>Giờ mở cửa:</strong>
                        </p>
                        <p class="text-light ps-4 mb-0">
                            Thứ 2 - Thứ 6: 7:00 - 17:00<br>
                            Thứ 7: 7:00 - 11:00<br>
                            Chủ nhật: Nghỉ
                        </p>
                    </div>
                </div>
            </div>
            <hr class="border-secondary my-4">
            <div class="text-center text-light">
                <small>© 2025 Thư viện Đại học Hải Phòng. Phát triển bởi Khoa Công nghệ Thông tin</small>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>