
<?php
$pageTitle = 'Giới thiệu | Thanh Liêm - Dịch vụ địa phương';
require __DIR__ . '/includes/header.php';
?>

<!-- Giới thiệu dự án -->
<section class="page-hero">
    <div class="container">
        <span class="eyebrow">Về dự án</span>

        <h1 class="page-title">
            Dịch vụ địa phương, dễ tìm hơn
        </h1>

        <p>
            Thanh Liêm - Dịch vụ địa phương là nền tảng số hóa
            thông tin các cơ sở dịch vụ tại khu vực Trà Vinh,
            tích hợp bản đồ số giúp người dân thuận tiện tìm kiếm,
            tra cứu và xác định vị trí các dịch vụ xung quanh.
        </p>
    </div>
</section>

<!-- Nội dung giới thiệu -->
<section class="container pb-5">

    <div class="content-panel mb-4">
        <h2 class="h4">1. Giới thiệu chung</h2>

        <p>
            Dự án được xây dựng nhằm hỗ trợ số hóa thông tin
            các cơ sở kinh doanh và dịch vụ địa phương.
            Thông tin được tổ chức theo danh mục và khu vực,
            giúp người dùng dễ dàng tìm kiếm, xem chi tiết
            và xác định vị trí cơ sở trên bản đồ số.
        </p>

        <p class="mb-0">
            Hệ thống sử dụng cơ sở dữ liệu MySQL để lưu trữ
            thông tin người dùng, danh mục dịch vụ, khu vực,
            cơ sở dịch vụ và các thông tin liên quan.
        </p>
    </div>

    <div class="content-panel mb-4">
        <h2 class="h4">2. Mục tiêu của dự án</h2>

        <ul class="mb-0">
            <li>
                Số hóa thông tin các cơ sở dịch vụ tại địa phương.
            </li>
            <li>
                Phân loại cơ sở theo danh mục và khu vực địa lý.
            </li>
            <li>
                Tích hợp bản đồ số để hiển thị vị trí các cơ sở.
            </li>
            <li>
                Hỗ trợ người dùng tìm kiếm và tra cứu thông tin dịch vụ.
            </li>
            <li>
                Cung cấp thông tin về hình ảnh, dịch vụ, giờ hoạt động
                và thông tin liên hệ của cơ sở.
            </li>
            <li>
                Hỗ trợ lưu cơ sở yêu thích và đánh giá chất lượng dịch vụ.
            </li>
        </ul>
    </div>

    <div class="content-panel mb-4">
        <h2 class="h4">3. Các chức năng chính</h2>

        <div class="row g-3">

            <div class="col-md-6">
                <h3 class="h6">Tìm kiếm dịch vụ</h3>
                <p class="mb-0">
                    Tìm kiếm cơ sở theo tên, từ khóa, danh mục
                    và khu vực hoạt động.
                </p>
            </div>

            <div class="col-md-6">
                <h3 class="h6">Bản đồ số</h3>
                <p class="mb-0">
                    Hiển thị vị trí cơ sở dịch vụ dựa trên
                    tọa độ địa lý được lưu trong cơ sở dữ liệu.
                </p>
            </div>

            <div class="col-md-6">
                <h3 class="h6">Thông tin cơ sở</h3>
                <p class="mb-0">
                    Cung cấp thông tin giới thiệu, địa chỉ,
                    hình ảnh, dịch vụ và giờ hoạt động.
                </p>
            </div>

            <div class="col-md-6">
                <h3 class="h6">Đánh giá và yêu thích</h3>
                <p class="mb-0">
                    Hỗ trợ lưu cơ sở yêu thích và gửi đánh giá
                    về các cơ sở dịch vụ.
                </p>
            </div>

        </div>
    </div>

    <div class="content-panel mb-4">
        <h2 class="h4">4. Cơ sở dữ liệu hệ thống</h2>

        <p>
            Hệ thống sử dụng cơ sở dữ liệu MySQL với tên
            <strong>local_service_map</strong>, gồm 16 bảng
            được thiết kế để quản lý và liên kết các thông tin:
        </p>

        <ul class="mb-0">
            <li>Người dùng và vai trò quản trị.</li>
            <li>Danh mục dịch vụ và khu vực địa lý.</li>
            <li>Cơ sở dịch vụ và hình ảnh.</li>
            <li>Dịch vụ cung cấp và giờ hoạt động.</li>
            <li>Thông tin liên hệ và nguồn tham khảo.</li>
            <li>Cơ sở yêu thích và đánh giá.</li>
            <li>Từ khóa và nhật ký quản trị.</li>
        </ul>
    </div>

    <div class="content-panel">
        <h2 class="h4">5. Phạm vi và định hướng phát triển</h2>

        <p>
            Trong phạm vi đồ án, hệ thống tập trung vào việc
            xây dựng nền tảng quản lý, tra cứu và hiển thị
            thông tin dịch vụ địa phương trên bản đồ số.
        </p>

        <p class="mb-0">
            Dữ liệu mẫu được sử dụng để kiểm thử các chức năng
            của hệ thống. Những thông tin chưa được xác minh
            cần được cập nhật và kiểm tra trước khi sử dụng
            như dữ liệu thực tế.
        </p>
    </div>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
