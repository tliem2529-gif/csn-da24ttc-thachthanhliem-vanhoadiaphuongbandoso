
<?php
require_once __DIR__ . '/includes/functions.php';

/*
|--------------------------------------------------------------------------
| 1. THIẾT LẬP TRANG
|--------------------------------------------------------------------------
*/

$pageTitle = 'Bản đồ dịch vụ | Trà Vinh';
$activePage = 'map.php';

/*
|--------------------------------------------------------------------------
| 2. NHẬN DỮ LIỆU BỘ LỌC
|--------------------------------------------------------------------------
*/

$getFilter = static function (string $key): string {
    $value = $_GET[$key] ?? '';

    return is_string($value) ? trim($value) : '';
};

$q = $getFilter('q');
$categorySlug = $getFilter('category');

$areaValue = $_GET['area'] ?? '';
$selectedArea = 0;

if (is_string($areaValue) && $areaValue !== '') {
    $validatedArea = filter_var($areaValue, FILTER_VALIDATE_INT);

    if ($validatedArea !== false && $validatedArea > 0) {
        $selectedArea = (int) $validatedArea;
    }
}

/*
|--------------------------------------------------------------------------
| 3. LẤY DANH MỤC VÀ KHU VỰC
|--------------------------------------------------------------------------
*/

// Lấy danh mục đang hoạt động
$categories = categories();

// Lấy khu vực đang hoạt động
$stmtAreas = db()->query("
    SELECT id, area_name, area_type
    FROM areas
    WHERE status = 'ACTIVE'
    ORDER BY area_name ASC
");

$areas = $stmtAreas->fetchAll(PDO::FETCH_ASSOC);

// Kiểm tra khu vực được chọn có tồn tại không
$areaExists = false;

foreach ($areas as $area) {
    if ((int) $area['id'] === $selectedArea) {
        $areaExists = true;
        break;
    }
}

if ($selectedArea > 0 && !$areaExists) {
    $selectedArea = 0;
}

// Tạo danh sách ánh xạ ID danh mục và slug
$categoryIds = [];

foreach ($categories as $category) {
    if (isset($category['id'], $category['slug'])) {
        $categoryIds[(string) $category['slug']] = (int) $category['id'];
    }
}

// Tìm tên khu vực theo ID
$selectedAreaName = '';

foreach ($areas as $area) {
    if ((int) $area['id'] === $selectedArea) {
        $selectedAreaName = (string) $area['area_name'];
        break;
    }
}

/*
|--------------------------------------------------------------------------
| 4. LẤY TOÀN BỘ CƠ SỞ ĐÃ ĐƯỢC CÔNG BỐ
|--------------------------------------------------------------------------
|
| Không truyền bộ lọc vào published_services() tại đây.
| Bộ lọc sẽ được xử lý bên dưới để tránh sai lệch tên tham số
| hoặc điều kiện lọc giữa map.php và functions.php.
|
*/

$allServices = published_services();

/*
|--------------------------------------------------------------------------
| 5. HÀM HỖ TRỢ ĐỌC THÔNG TIN CƠ SỞ
|--------------------------------------------------------------------------
*/

$getServiceValue = static function (
    array $service,
    array $keys,
    $default = null
) {
    foreach ($keys as $key) {
        if (array_key_exists($key, $service) && $service[$key] !== null) {
            return $service[$key];
        }
    }

    return $default;
};

// Chuẩn hóa chuỗi để tìm kiếm không phân biệt chữ hoa, chữ thường
$normalizeText = static function ($value): string {
    $value = trim((string) $value);

    return function_exists('mb_strtolower')
        ? mb_strtolower($value, 'UTF-8')
        : strtolower($value);
};

/*
|--------------------------------------------------------------------------
| 6. XỬ LÝ TÌM KIẾM VÀ LỌC DỮ LIỆU
|--------------------------------------------------------------------------
*/

$services = [];

foreach ($allServices as $service) {

    if (!is_array($service)) {
        continue;
    }

    /*
    |--------------------------------------------------------------------------
    | Lọc theo từ khóa
    |--------------------------------------------------------------------------
    */

    if ($q !== '') {
        $searchText = $normalizeText($q);
        $matchedKeyword = false;

        // Tìm trên các trường thông tin cơ sở
        $searchFields = [
            'name',
            'service_name',
            'summary',
            'description',
            'address',
            'full_address',
            'area_name',
            'category_name',
            'phone'
        ];

        foreach ($searchFields as $field) {
            if (!isset($service[$field])) {
                continue;
            }

            $fieldValue = $normalizeText($service[$field]);

            if ($fieldValue !== '' && strpos($fieldValue, $searchText) !== false) {
                $matchedKeyword = true;
                break;
            }
        }

        if (!$matchedKeyword) {
            continue;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Lọc theo danh mục
    |--------------------------------------------------------------------------
    */

    if ($categorySlug !== '') {

        $serviceCategorySlug = (string) $getServiceValue(
            $service,
            ['category_slug', 'service_category_slug'],
            ''
        );

        $serviceCategoryId = (int) $getServiceValue(
            $service,
            ['category_id', 'service_category_id', 'danh_muc_id'],
            0
        );

        $expectedCategoryId = $categoryIds[$categorySlug] ?? 0;

        $matchedCategory =
            $serviceCategorySlug === $categorySlug
            || (
                $expectedCategoryId > 0
                && $serviceCategoryId === $expectedCategoryId
            );

        if (!$matchedCategory) {
            continue;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Lọc theo khu vực
    |--------------------------------------------------------------------------
    */

    if ($selectedArea > 0) {

        $serviceAreaId = (int) $getServiceValue(
            $service,
            ['area_id', 'service_area_id', 'khu_vuc_id'],
            0
        );

        $serviceAreaName = (string) $getServiceValue(
            $service,
            ['area_name', 'service_area_name'],
            ''
        );

        $matchedArea =
            $serviceAreaId === $selectedArea
            || (
                $selectedAreaName !== ''
                && $normalizeText($serviceAreaName)
                    === $normalizeText($selectedAreaName)
            );

        if (!$matchedArea) {
            continue;
        }
    }

    // Cơ sở đáp ứng tất cả điều kiện lọc
    $services[] = $service;
}

/*
|--------------------------------------------------------------------------
| 7. TẠO DỮ LIỆU CHO BẢN ĐỒ
|--------------------------------------------------------------------------
*/

$mapServices = service_map_json($services);

$totalServices = count($services);

require __DIR__ . '/includes/header.php';
?>

<!-- =====================================================
     TIÊU ĐỀ VÀ BỘ LỌC
===================================================== -->

<section class="page-hero">
    <div class="container">

        <span class="eyebrow">
            Bản đồ số Trà Vinh
        </span>

        <h1 class="page-title">
            Tìm dịch vụ quanh bạn
        </h1>

        <p>
            Tra cứu các cơ sở dịch vụ địa phương,
            xem thông tin và vị trí trực tiếp trên bản đồ số.
        </p>

        <form
            class="filter-bar"
            method="get"
            action="map.php"
        >

            <input
                class="form-control"
                type="search"
                name="q"
                value="<?= e($q) ?>"
                placeholder="Tên hoặc từ khóa"
            >

            <select
                class="form-select"
                name="category"
            >
                <option value="">Tất cả danh mục</option>

                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= e($category['slug']) ?>"
                        <?= $categorySlug === (string) $category['slug'] ? 'selected' : '' ?>
                    >
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <select
                class="form-select"
                name="area"
            >
                <option value="">Tất cả khu vực</option>

                <?php foreach ($areas as $area): ?>
                    <option
                        value="<?= (int) $area['id'] ?>"
                        <?= $selectedArea === (int) $area['id'] ? 'selected' : '' ?>
                    >
                        <?= e($area['area_name']) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <button
                class="btn btn-primary"
                type="submit"
            >
                Lọc kết quả
            </button>

            <a
                class="btn btn-outline-secondary d-flex align-items-center justify-content-center"
                href="map.php"
            >
                Xóa bộ lọc
            </a>

        </form>

    </div>
</section>

<!-- =====================================================
     DANH SÁCH DỊCH VỤ VÀ BẢN ĐỒ
===================================================== -->

<section class="container pb-5">

    <div class="row g-4">

        <!-- DANH SÁCH DỊCH VỤ -->

        <div class="col-lg-5">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <p class="text-secondary mb-0">
                    <?= $totalServices ?> dịch vụ phù hợp
                </p>
            </div>

            <?php if (!empty($services)): ?>

                <div class="row g-3">

                    <?php foreach ($services as $service): ?>

                        <div class="col-md-6 col-lg-12">
                            <?php service_card($service, true); ?>
                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="content-panel">

                    <h2 class="h5">
                        Không tìm thấy dịch vụ
                    </h2>

                    <p class="text-secondary mb-3">
                        Hiện chưa có cơ sở dịch vụ phù hợp
                        với điều kiện tìm kiếm của bạn.
                    </p>

                    <p class="small text-secondary mb-3">
                        Bạn có thể thử:
                    </p>

                    <ul class="small text-secondary">
                        <li>Thay đổi từ khóa tìm kiếm.</li>
                        <li>Chọn tất cả danh mục.</li>
                        <li>Chọn khu vực khác.</li>
                        <li>Kiểm tra trạng thái công bố của cơ sở.</li>
                    </ul>

                    <a
                        href="map.php"
                        class="btn btn-primary"
                    >
                        Xóa bộ lọc
                    </a>

                </div>

            <?php endif; ?>

        </div>

        <!-- BẢN ĐỒ -->

        <div class="col-lg-7">

            <div
                class="map-canvas sticky-lg-top"
                style="top: 16px"
                data-service-map
                data-map-center="[9.9347,106.3453]"
                data-services="<?= e($mapServices) ?>"
                aria-label="Bản đồ kết quả dịch vụ tại Trà Vinh"
            ></div>

            <?php if (empty($services)): ?>

                <p class="small text-secondary mt-3">
                    Chưa có vị trí cơ sở dịch vụ phù hợp
                    để hiển thị trên bản đồ.
                </p>

            <?php else: ?>

                <p class="small text-secondary mt-3">
                    Bản đồ hiển thị vị trí của các cơ sở
                    trong danh sách kết quả tìm kiếm.
                </p>

            <?php endif; ?>

        </div>

    </div>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
