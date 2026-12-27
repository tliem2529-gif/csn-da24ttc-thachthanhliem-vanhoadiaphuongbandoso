
<?php
/**
 * File: contact.php
 * Chức năng:
 * - Hiển thị thông tin liên hệ Ban quản trị.
 * - Hỗ trợ người dùng đề xuất cập nhật thông tin cơ sở.
 * - Hướng dẫn liên hệ và cung cấp thông tin.
 */

require_once __DIR__ . '/includes/functions.php';

// Thông tin trang.
// Thông tin trang.
$siteName = defined('$siteName') ? $siteName : 'Dịch vụ địa phương';
$areaName = defined('$areaName') ? $areaName : 'Trà Vinh';

$pageTitle = 'Liên hệ | ' . $siteName;
$activePage = 'contact.php';
// Thông tin liên hệ Ban quản trị.
$contactEmail = 'tliem2529@gmail.com';
$contactPhone = '0971048880';
$contactPhoneLink = preg_replace('/[^0-9+]/', '', $contactPhone) ?? '';
$contactAddress = 'Trà Vinh, Việt Nam';

require_once __DIR__ . '/includes/header.php';
?>

<!-- PHẦN GIỚI THIỆU -->
<section class="page-hero">
    <div class="container">
        <span class="eyebrow">LIÊN HỆ</span>

        <h1 class="page-title">Kết nối với chúng tôi</h1>

        <p>
            <?= e($siteName) ?> hỗ trợ người dùng tìm kiếm,
            tra cứu và kết nối với các cơ sở dịch vụ tại
            <?= e($areaName) ?> thông qua bản đồ số.
            Nếu cần hỗ trợ, cập nhật thông tin cơ sở hoặc phản ánh
            dữ liệu chưa chính xác, vui lòng liên hệ Ban quản trị.
        </p>
    </div>
</section>

<!-- NỘI DUNG LIÊN HỆ -->
<section class="container pb-5">

    <!-- 1. HỖ TRỢ CẬP NHẬT -->
    <div class="content-panel mb-4">
        <h2 class="h4">1. Hỗ trợ cập nhật thông tin cơ sở</h2>

        <p>
            Người dùng và chủ cơ sở kinh doanh có thể liên hệ
            Ban quản trị để đề xuất bổ sung hoặc điều chỉnh thông tin
            trên hệ thống.
        </p>

        <ul class="mb-0">
            <li>Bổ sung tên và danh mục cơ sở dịch vụ.</li>
            <li>Cập nhật địa chỉ và khu vực hoạt động.</li>
            <li>Điều chỉnh vị trí tọa độ trên bản đồ số.</li>
            <li>Bổ sung hình ảnh và mô tả dịch vụ.</li>
            <li>Cập nhật số điện thoại và giờ hoạt động.</li>
            <li>Phản ánh thông tin không chính xác hoặc đã ngừng hoạt động.</li>
        </ul>

        <p class="mt-3 mb-0">
            Các thông tin đề xuất sẽ được Ban quản trị kiểm tra,
            xác minh trước khi cập nhật và công khai trên hệ thống.
        </p>
    </div>

    <!-- 2. THÔNG TIN LIÊN HỆ -->
    <div class="content-panel mb-4">

        <h2 class="h4">2. Thông tin liên hệ</h2>

        <p class="text-secondary mb-4">
            Người dùng có thể liên hệ trực tiếp với Ban quản trị
            thông qua địa chỉ, email hoặc số điện thoại dưới đây.
        </p>

        <div class="row g-3">

            <!-- ĐỊA CHỈ -->
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="contact-card h-100">

                    <span class="contact-card__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/>
                            <circle cx="12" cy="10" r="2.5"/>
                        </svg>
                    </span>

                    <h3 class="contact-card__title">Địa chỉ</h3>

                    <p class="contact-card__detail mb-0">
                        <?= e($contactAddress) ?>
                    </p>

                </article>
            </div>

            <!-- EMAIL -->
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="contact-card h-100">

                    <span class="contact-card__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <path d="m3 7 9 6 9-6"/>
                        </svg>
                    </span>

                    <h3 class="contact-card__title">Email hỗ trợ</h3>

                    <a class="contact-card__detail"
                       href="mailto:<?= e($contactEmail) ?>">
                        <?= e($contactEmail) ?>
                    </a>

                </article>
            </div>

            <!-- ĐIỆN THOẠI -->
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="contact-card h-100">

                    <span class="contact-card__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 16.5v3a1.5 1.5 0 0 1-1.6 1.5A18.9 18.9 0 0 1 11.2 18a18.6 18.6 0 0 1-5.7-5.7 18.9 18.9 0 0 1-3-8.2A1.5 1.5 0 0 1 4 2.5h3A1.5 1.5 0 0 1 8.5 3.8c.1 1 .4 2 .7 2.9a1.5 1.5 0 0 1-.3 1.6L7.6 9.6a15 15 0 0 0 6.8 6.8l1.3-1.3a1.5 1.5 0 0 1 1.6-.3c.9.3 1.9.6 2.9.7a1.5 1.5 0 0 1 .8 1Z"/>
                        </svg>
                    </span>

                    <h3 class="contact-card__title">Điện thoại</h3>

                    <a class="contact-card__detail"
                       href="tel:<?= e($contactPhoneLink) ?>">
                        <?= e($contactPhone) ?>
                    </a>

                </article>
            </div>

            <!-- THỜI GIAN -->
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="contact-card h-100">

                    <span class="contact-card__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v5l3 2"/>
                        </svg>
                    </span>

                    <h3 class="contact-card__title">Thời gian hỗ trợ</h3>

                    <p class="contact-card__detail mb-0">
                        Thứ Hai đến Thứ Sáu<br>
                        Giờ hành chính
                    </p>

                </article>
            </div>

        </div>

        <!-- ĐƠN VỊ QUẢN LÝ -->
        <div class="contact-management mt-3">
            <strong>Đơn vị quản lý</strong>

            <p class="mb-0">
                Ban quản trị website
                <?= e($siteName) ?> -
                <?= e($areaName) ?>
            </p>
        </div>

    </div>

    <!-- 3. LƯU Ý -->
    <div class="content-panel">
        <h2 class="h4">3. Lưu ý khi gửi thông tin</h2>

        <ul class="mb-0">
            <li>Cung cấp tên cơ sở và nội dung cần hỗ trợ rõ ràng.</li>
            <li>Địa chỉ phải chính xác để thuận tiện xác minh vị trí.</li>
            <li>Thông tin tọa độ cần phù hợp với vị trí thực tế.</li>
            <li>Chỉ sử dụng hình ảnh có quyền cung cấp và sử dụng.</li>
            <li>Không gửi mật khẩu hoặc thông tin cá nhân nhạy cảm.</li>
            <li>Thông tin đề xuất cần được quản trị viên xác minh trước khi công khai.</li>
        </ul>
    </div>

</section>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
