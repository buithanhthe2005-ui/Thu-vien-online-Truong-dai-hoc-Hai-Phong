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
                        <a href="https://lib.dhhp.edu.vn" target="_blank" class="text-white me-3"><i class="bi bi-globe fs-5"></i></a>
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
                                svdhhp.edu.vn <i class="bi bi-box-arrow-up-right small"></i>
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
    
    <script>
        // Auto hide alerts
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert-dismissible');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>
</body>
</html>