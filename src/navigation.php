
<?php
require_once __DIR__ . '/includes/functions.php';

/*
|--------------------------------------------------------------------------
| 1. LẤY ID CƠ SỞ DỊCH VỤ
|--------------------------------------------------------------------------
*/

$serviceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$serviceId = ($serviceId !== false && $serviceId !== null && $serviceId > 0)
    ? (int) $serviceId
    : 0;

/*
|--------------------------------------------------------------------------
| 2. LẤY THÔNG TIN CƠ SỞ TỪ CSDL MỚI
|--------------------------------------------------------------------------
|
| local_services:
|   - Thông tin cơ sở
|   - Địa chỉ
|   - Tọa độ
|   - Trạng thái
|
| service_categories:
|   - Thông tin danh mục
|
*/

$statement = db()->prepare(
    "SELECT
        s.id,
        s.name,
        s.status,
        s.address,
        s.latitude,
        s.longitude,
        c.name AS category_name
     FROM local_services s
     INNER JOIN service_categories c
        ON c.id = s.category_id
     WHERE s.id = :id
       AND s.status = 'PUBLISHED'
       AND c.status = 'ACTIVE'
       AND s.latitude BETWEEN -90 AND 90
       AND s.longitude BETWEEN -180 AND 180
     LIMIT 1"
);

$statement->execute([
    ':id' => $serviceId
]);

$service = $statement->fetch();

/*
|--------------------------------------------------------------------------
| 3. KIỂM TRA TỌA ĐỘ
|--------------------------------------------------------------------------
*/

if (
    !$service ||
    !is_valid_service_coordinates(
        $service['latitude'] ?? null,
        $service['longitude'] ?? null
    )
) {
    http_response_code(404);

    $pageTitle = 'Không thể dẫn đường | Local Service Map';
    $activePage = 'map.php';

    require __DIR__ . '/includes/header.php';
    ?>

    <section class="container py-5">

        <div class="content-panel">

            <h1 class="h4">
                Không thể dẫn đường đến cơ sở này
            </h1>

            <p class="text-secondary">
                Cơ sở không tồn tại, chưa được công bố,
                danh mục chưa hoạt động hoặc chưa có
                tọa độ hợp lệ.
            </p>

            <a href="map.php" class="btn btn-primary">
                Quay lại bản đồ
            </a>

        </div>

    </section>

    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

/*
|--------------------------------------------------------------------------
| 4. TẠO THÔNG TIN ĐIỂM ĐẾN
|--------------------------------------------------------------------------
*/

$destination = [
    'id'        => (int) $service['id'],
    'name'      => (string) $service['name'],
    'address'   => (string) ($service['address'] ?? ''),
    'category'  => (string) ($service['category_name'] ?? ''),
    'latitude'  => (float) $service['latitude'],
    'longitude' => (float) $service['longitude']
];

/*
|--------------------------------------------------------------------------
| 5. THIẾT LẬP GIAO DIỆN
|--------------------------------------------------------------------------
*/

$pageTitle = 'Chỉ đường đến ' . $service['name'] . ' | Local Service Map';
$activePage = 'map.php';

require __DIR__ . '/includes/header.php';
?>

<div class="navigation-page">

    <section
        class="navigation-shell"
        data-navigation

        data-destination="<?= e(json_encode(
            $destination,
            JSON_UNESCAPED_UNICODE |
            JSON_HEX_APOS |
            JSON_HEX_QUOT |
            JSON_THROW_ON_ERROR
        )) ?>"

        data-route-api="api/navigation-route.php"

        data-detail-url="<?= e(
            'service-detail.php?id=' . (int) $service['id']
        ) ?>"
    >

        <!-- THANH TIÊU ĐỀ -->

        <div class="navigation-topbar">

            <a
                class="navigation-back"
                href="<?= e(
                    'service-detail.php?id=' . (int) $service['id']
                ) ?>"
                aria-label="Quay lại trang chi tiết"
            >
                &larr;
            </a>

            <div class="navigation-heading">

                <span>Đi đến</span>

                <strong>
                    <?= e($service['name']) ?>
                </strong>

            </div>

        </div>


        <!-- THÔNG TIN QUÃNG ĐƯỜNG -->

        <div class="navigation-stats" role="status" aria-live="polite">

            <div>

                <span>Khoảng cách còn lại</span>

                <strong data-navigation-distance>
                    --
                </strong>

            </div>

            <div>

                <span>Thời gian dự kiến</span>

                <strong data-navigation-duration>
                    --
                </strong>

            </div>

        </div>


        <!-- HƯỚNG DẪN DI CHUYỂN -->

        <div
            class="navigation-instruction"
            data-navigation-instruction
        >

            <span
                class="navigation-instruction__icon"
                aria-hidden="true"
            >
                ↑
            </span>

            <div>

                <small>
                    Hướng dẫn tiếp theo
                </small>

                <strong data-navigation-step>
                    Đang lấy vị trí hiện tại...
                </strong>

            </div>

        </div>


        <!-- BẢN ĐỒ DẪN ĐƯỜNG -->

        <div
            class="navigation-map"
            data-navigation-map
            data-map-center="[9.9347,106.3453]"
            aria-label="Bản đồ dẫn đường đến <?= e($service['name']) ?>"
        ></div>


        <!-- THÔNG BÁO -->

        <div
            class="navigation-message"
            data-navigation-message
            role="alert"
            aria-live="polite"
        ></div>


        <!-- CÁC NÚT ĐIỀU KHIỂN -->

        <div class="navigation-actions">

            <button
                class="navigation-btn navigation-btn--primary"
                type="button"
                data-navigation-start
            >
                Bắt đầu
            </button>

            <button
                class="navigation-btn"
                type="button"
                data-navigation-pause
                hidden
            >
                Tạm dừng
            </button>

            <button
                class="navigation-btn"
                type="button"
                data-navigation-resume
                hidden
            >
                Tiếp tục
            </button>

            <button
                class="navigation-btn navigation-btn--danger"
                type="button"
                data-navigation-end
                hidden
            >
                Kết thúc
            </button>

        </div>

    </section>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
