
<?php
require_once __DIR__ . '/includes/functions.php';

/*
|--------------------------------------------------------------------------
| 1. THIẾT LẬP TRANG
|--------------------------------------------------------------------------
*/

$pageTitle = 'Khám phá dịch vụ địa phương | Trà Vinh';
$activePage = 'index.php';

/*
|--------------------------------------------------------------------------
| 2. LẤY DỮ LIỆU TỪ CSDL
|--------------------------------------------------------------------------
*/

// Lấy tối đa 6 dịch vụ nổi bật
$featured = published_services([], 6);

// Lấy tất cả dịch vụ đã xuất bản
$allServices = published_services();

// Lấy tất cả danh mục đang hoạt động
$categories = categories();

// Những danh mục không hiển thị trên trang chủ
$hiddenCategorySlugs = [
    'dich-vu-thiet-yeu-khac',
    'dac-san-dia-phuong'
];

// Lọc danh mục hiển thị trên trang chủ
$homepageCategories = array_values(array_filter(
    $categories,
    static function (array $category) use ($hiddenCategorySlugs): bool {
        return !in_array(
            $category['slug'] ?? '',
            $hiddenCategorySlugs,
            true
        );
    }
));

// Lấy danh sách khu vực đang hoạt động
$stmtAreas = db()->query("
    SELECT id, area_name, area_type
    FROM areas
    WHERE status = 'ACTIVE'
    ORDER BY area_name ASC
");

$areas = $stmtAreas->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<!-- =====================================================
     PHẦN GIỚI THIỆU VÀ TÌM KIẾM
===================================================== -->

<section class="hero">

    <div class="container">

        <span class="eyebrow">
            Một Trà Vinh gần gũi hơn
        </span>

        <h1>
            Khám phá dịch vụ địa phương
        </h1>

        <p class="hero-copy">
            Tìm những địa điểm hữu ích quanh bạn,
            xem thông tin cần thiết và định vị dễ dàng
            trên bản đồ số.
        </p>

        <!-- BỘ LỌC TÌM KIẾM -->

        <form
            class="search-panel row g-2"
            action="map.php"
            method="get"
        >

            <!-- Tìm kiếm tên hoặc từ khóa -->

            <div class="col-lg">

                <input
                    class="form-control"
                    type="search"
                    name="q"
                    placeholder="Bạn đang tìm dịch vụ nào?"
                >

            </div>

            <!-- Lọc danh mục -->

            <div class="col-sm-5 col-lg-3">

                <select
                    class="form-select"
                    name="category"
                >

                    <option value="">
                        Tất cả danh mục
                    </option>

                    <?php foreach ($homepageCategories as $category): ?>

                        <option value="<?= e($category['slug']) ?>">
                            <?= e($category['name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Lọc khu vực -->

            <div class="col-sm-5 col-lg-3">

                <select
                    class="form-select"
                    name="area"
                >

                    <option value="">
                        Tất cả khu vực
                    </option>

                    <?php foreach ($areas as $area): ?>

                        <option value="<?= (int) $area['id'] ?>">
                            <?= e($area['area_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Nút tìm kiếm -->

            <div class="col-sm-2 col-lg-auto">

                <button
                    class="btn btn-primary w-100 h-100 px-lg-4"
                    type="submit"
                >
                    Tìm kiếm
                </button>

            </div>

        </form>

    </div>

</section>


<!-- =====================================================
     DANH MỤC DỊCH VỤ
===================================================== -->

<section class="section">

    <div class="container">

        <div class="section-heading">

            <div>

                <span class="eyebrow">
                    Danh mục
                </span>

                <h2>
                    Tìm theo nhu cầu
                </h2>

            </div>

            <a href="categories.php">
                Xem tất cả →
            </a>

        </div>

        <?php if (!empty($homepageCategories)): ?>

            <div class="category-grid category-grid--home">

                <?php foreach ($homepageCategories as $index => $category): ?>

                    <a
                        class="category-tile"
                        href="map.php?category=<?= urlencode($category['slug']) ?>"
                    >

                        <span
                            class="category-number"
                            aria-hidden="true"
                        >
                            <?= sprintf('%02d', $index + 1) ?>
                        </span>

                        <strong>
                            <?= e($category['name']) ?>
                        </strong>

                        <?php if (!empty($category['description'])): ?>

                            <p class="text-secondary small mt-2 mb-0">
                                <?= e($category['description']) ?>
                            </p>

                        <?php endif; ?>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p class="text-secondary">
                Hiện chưa có danh mục dịch vụ nào.
            </p>

        <?php endif; ?>

    </div>

</section>


<!-- =====================================================
     DỊCH VỤ NỔI BẬT
===================================================== -->

<section class="section pt-0">

    <div class="container">

        <div class="section-heading">

            <div>

                <span class="eyebrow">
                    Gợi ý khám phá
                </span>

                <h2>
                    Dịch vụ nổi bật
                </h2>

            </div>

            <a href="map.php">
                Mở danh sách dịch vụ →
            </a>

        </div>

        <div class="row g-3">

            <?php foreach ($featured as $service): ?>

                <div class="col-md-6 col-lg-4">

                    <?php service_card($service, true); ?>

                </div>

            <?php endforeach; ?>

            <?php if (empty($featured)): ?>

                <div class="col-12">

                    <p class="text-secondary">
                        Hiện chưa có dịch vụ nào được xuất bản.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</section>


<!-- =====================================================
     BẢN ĐỒ DỊCH VỤ
===================================================== -->

<section class="map-section">

    <div class="container">

        <div class="section-heading">

            <div>

                <span class="eyebrow">
                    Khám phá không gian
                </span>

                <h2>
                    Dịch vụ trên bản đồ
                </h2>

            </div>

            <a href="map.php">
                Mở bản đồ toàn màn hình →
            </a>

        </div>

        <div
            class="map-canvas"
            data-service-map
            data-map-center="[9.9347,106.3453]"
            data-services="<?= e(service_map_json($allServices)) ?>"
            aria-label="Bản đồ các dịch vụ tại Trà Vinh"
        ></div>

        <?php if (empty($allServices)): ?>

            <p class="text-secondary mt-3">
                Chưa có cơ sở dịch vụ được công bố để hiển thị trên bản đồ.
            </p>

        <?php endif; ?>

    </div>

</section>


<!-- =====================================================
     THÔNG TIN DỮ LIỆU
===================================================== -->

<section class="container py-4">

    <p class="alert alert-info mb-0" role="note">

        Thông tin cơ sở dịch vụ trên website phục vụ mục đích
        giới thiệu và tra cứu. Dữ liệu mẫu được sử dụng để
        kiểm thử hệ thống có thể chưa phản ánh thông tin kinh
        doanh thực tế. Người dùng nên kiểm tra lại thông tin
        trước khi đến cơ sở.

    </p>

</section>


<?php require __DIR__ . '/includes/footer.php'; ?>
