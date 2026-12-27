<script>
document.addEventListener('DOMContentLoaded', function () {
    const button = document.getElementById('btn-dinh-vi');
    const message = document.getElementById('thong-bao-vi-tri');

    if (!button) return;

    button.addEventListener('click', function () {

        if (!navigator.geolocation) {
            message.textContent =
                'Trình duyệt không hỗ trợ chức năng định vị.';
            return;
        }

        button.disabled = true;
        button.textContent = 'Đang xác định vị trí...';

        navigator.geolocation.getCurrentPosition(
            function (position) {

                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                const radius =
                    document.getElementById('radius').value;

                const url = new URL(window.location.href);

                url.searchParams.delete('service_id');
                url.searchParams.set('lat', lat);
                url.searchParams.set('lng', lng);
                url.searchParams.set('radius', radius);

                window.location.href = url.toString();
            },

            function (error) {
                button.disabled = false;
                button.textContent = 'Dùng vị trí hiện tại';

                if (error.code === 1) {
                    message.textContent =
                        'Bạn chưa cấp quyền truy cập vị trí. ' +
                        'Hãy cho phép định vị trong trình duyệt.';
                } else if (error.code === 2) {
                    message.textContent =
                        'Không xác định được vị trí hiện tại.';
                } else {
                    message.textContent =
                        'Định vị quá thời gian. Vui lòng thử lại.';
                }
            },

            {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 0
            }
        );
    });
});
</script>
<?php
require_once __DIR__ . '/includes/functions.php';

/*
|--------------------------------------------------------------------------
| 1. LẤY THÔNG TIN VỊ TRÍ
|--------------------------------------------------------------------------
*/

$serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT) ?: 0;

$radius = filter_input(INPUT_GET, 'radius', FILTER_VALIDATE_INT);
$radius = in_array($radius, [1, 3, 5], true) ? $radius : 3;

$origin = null;

/*
|--------------------------------------------------------------------------
| 2. LẤY VỊ TRÍ GỐC TỪ CƠ SỞ DỊCH VỤ
|--------------------------------------------------------------------------
*/

if ($serviceId > 0) {
    $originQuery = db()->prepare("
        SELECT
            s.id,
            s.name,
            s.latitude,
            s.longitude
        FROM local_services s
        WHERE s.id = :id
          AND s.status = 'PUBLISHED'
          AND s.latitude BETWEEN -90 AND 90
          AND s.longitude BETWEEN -180 AND 180
          AND s.name NOT LIKE '%minh họa%'
          AND NOT EXISTS (
              SELECT 1
              FROM service_sources src
              WHERE src.service_id = s.id
                AND src.source_url LIKE 'https://example.org/demo-records/%'
          )
        LIMIT 1
    ");

    $originQuery->execute([
        ':id' => $serviceId
    ]);

    $origin = $originQuery->fetch();
}

/*
|--------------------------------------------------------------------------
| 3. LẤY VỊ TRÍ TỪ TỌA ĐỘ NGƯỜI DÙNG CHỌN
|--------------------------------------------------------------------------
*/

elseif (
    isset($_GET['lat'], $_GET['lng'])
    && is_numeric($_GET['lat'])
    && is_numeric($_GET['lng'])
) {
    $lat = (float) $_GET['lat'];
    $lng = (float) $_GET['lng'];

    if (
        $lat >= -90 && $lat <= 90
        && $lng >= -180 && $lng <= 180
    ) {
        $origin = [
            'id' => 0,
            'name' => 'Vị trí đã chọn',
            'latitude' => $lat,
            'longitude' => $lng
        ];
    }
}

/*
|--------------------------------------------------------------------------
| 4. TÌM CÁC CƠ SỞ DỊCH VỤ GẦN ĐÂY
|--------------------------------------------------------------------------
*/

$results = [];

if ($origin) {

    // Công thức Haversine tính khoảng cách theo km.
    $distance = "
        (
            6371 * ACOS(
                LEAST(1, GREATEST(-1,
                    COS(RADIANS(:lat1))
                    * COS(RADIANS(s.latitude))
                    * COS(RADIANS(s.longitude) - RADIANS(:lng1))
                    + SIN(RADIANS(:lat2))
                    * SIN(RADIANS(s.latitude))
                ))
            )
        )
    ";

    $sql = "
        SELECT
            s.id,
            s.name,
            s.summary,
            s.address,
            s.latitude,
            s.longitude,

            a.area_name AS area,
            c.name AS category_name,

            (
                SELECT i.image_url
                FROM service_images i
                WHERE i.service_id = s.id
                ORDER BY i.is_thumbnail DESC, i.sort_order ASC, i.id ASC
                LIMIT 1
            ) AS image_path,

            (
                SELECT GROUP_CONCAT(
                    CONCAT(
                        CASE h.day_of_week
                            WHEN 1 THEN 'Thứ Hai'
                            WHEN 2 THEN 'Thứ Ba'
                            WHEN 3 THEN 'Thứ Tư'
                            WHEN 4 THEN 'Thứ Năm'
                            WHEN 5 THEN 'Thứ Sáu'
                            WHEN 6 THEN 'Thứ Bảy'
                            WHEN 7 THEN 'Chủ Nhật'
                        END,
                        ': ',
                        CASE
                            WHEN h.is_closed = 1 THEN 'Đóng cửa'
                            ELSE CONCAT(
                                TIME_FORMAT(h.open_time, '%H:%i'),
                                ' - ',
                                TIME_FORMAT(h.close_time, '%H:%i')
                            )
                        END
                    )
                    ORDER BY h.day_of_week
                    SEPARATOR '; '
                )
                FROM service_opening_hours h
                WHERE h.service_id = s.id
            ) AS opening_hours,

            {$distance} AS distance_km

        FROM local_services s

        INNER JOIN service_categories c
            ON c.id = s.category_id

        LEFT JOIN areas a
            ON a.id = s.area_id

        WHERE s.status = 'PUBLISHED'
          AND c.status = 'ACTIVE'

          AND s.id <> :exclude_id

          AND s.latitude BETWEEN -90 AND 90
          AND s.longitude BETWEEN -180 AND 180

          AND s.name NOT LIKE '%minh họa%'
          AND s.address NOT LIKE '%minh họa%'

          AND NOT EXISTS (
              SELECT 1
              FROM service_sources src
              WHERE src.service_id = s.id
                AND src.source_url LIKE 'https://example.org/demo-records/%'
          )

        HAVING distance_km <= :radius

        ORDER BY distance_km ASC
    ";

    $nearbyQuery = db()->prepare($sql);

    $nearbyQuery->execute([
        ':lat1' => (float) $origin['latitude'],
        ':lng1' => (float) $origin['longitude'],
        ':lat2' => (float) $origin['latitude'],
        ':exclude_id' => (int) $origin['id'],
        ':radius' => $radius
    ]);

    $results = $nearbyQuery->fetchAll();
}

/*
|--------------------------------------------------------------------------
| 5. THIẾT LẬP GIAO DIỆN
|--------------------------------------------------------------------------
*/

$pageTitle = 'Dịch vụ gần đây | Trà Vinh';
$activePage = 'nearby.php';

require __DIR__ . '/includes/header.php';
?>

<!-- PHẦN GIỚI THIỆU -->
<section class="page-hero">
    <div class="container">

        <span class="eyebrow">Khám phá lân cận</span>

        <h1 class="page-title">
            Dịch vụ gần đây
        </h1>

        <p>
            <?php if ($origin): ?>
                Tìm các cơ sở dịch vụ xung quanh
                <strong><?= e($origin['name']) ?></strong>.
            <?php else: ?>
                Tìm kiếm các cơ sở dịch vụ gần vị trí
                bạn đã chọn trên bản đồ.
            <?php endif; ?>
        </p>

    </div>
</section>

<!-- DANH SÁCH DỊCH VỤ -->
<section class="container pb-5">

    <div class="content-panel">

        <!-- CHỌN BÁN KÍNH -->
        <form class="d-flex flex-wrap gap-2 align-items-center mb-4"
              method="get">

            <?php if ($serviceId > 0): ?>
                <input type="hidden"
                       name="service_id"
                       value="<?= (int) $serviceId ?>">
            <?php endif; ?>

            <?php if (isset($_GET['lat'], $_GET['lng'])): ?>
                <input type="hidden"
                       name="lat"
                       value="<?= e($_GET['lat']) ?>">

                <input type="hidden"
                       name="lng"
                       value="<?= e($_GET['lng']) ?>">
            <?php endif; ?>

            <label for="radius" class="fw-semibold">
                Bán kính tìm kiếm
            </label>

            <select class="form-select w-auto"
                    name="radius"
                    id="radius">

                <?php foreach ([1, 3, 5] as $option): ?>
                    <option value="<?= $option ?>"
                        <?= $radius === $option ? 'selected' : '' ?>>
                        <?= $option ?> km
                    </option>
                <?php endforeach; ?>

            </select>

            <button type="submit" class="btn btn-primary">
                Áp dụng
            </button>

        </form>
<button type="button"
        class="btn btn-success mb-4"
        id="btn-dinh-vi">
    <i class="bi bi-geo-alt"></i>
    Dùng vị trí hiện tại
</button>

<p id="thong-bao-vi-tri"
   class="small text-secondary">
    Cho phép trình duyệt truy cập vị trí để tìm dịch vụ gần bạn.
</p>
        <!-- THÔNG BÁO -->
        <?php if (!$origin): ?>

            <div class="alert alert-info mb-0">
                Chưa có vị trí gốc hợp lệ.
                Vui lòng mở trang chi tiết cơ sở dịch vụ
                và chọn chức năng tìm dịch vụ gần đây.
            </div>

        <?php elseif (!$results): ?>

            <div class="alert alert-secondary mb-0">
                Không tìm thấy cơ sở dịch vụ nào
                trong bán kính <?= $radius ?> km.
            </div>

        <?php else: ?>

            <div class="d-flex justify-content-between
                        align-items-center mb-3">

                <h2 class="h5 mb-0">
                    Các dịch vụ phù hợp
                </h2>

                <span class="text-secondary">
                    <?= count($results) ?> kết quả
                </span>

            </div>

            <!-- HIỂN THỊ TRÊN ĐIỆN THOẠI -->
            <div class="row g-3 d-lg-none mb-4">

                <?php foreach ($results as $result): ?>

                    <div class="col-md-6">

                        <div class="small text-secondary mb-2">
                            Khoảng cách:
                            <strong>
                                <?= number_format(
                                    (float) $result['distance_km'],
                                    2
                                ) ?> km
                            </strong>
                        </div>

                        <?php service_card($result); ?>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- HIỂN THỊ TRÊN MÁY TÍNH -->
            <div class="table-responsive d-none d-lg-block">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Tên cơ sở</th>
                            <th>Danh mục</th>
                            <th>Địa chỉ</th>
                            <th class="text-end">Khoảng cách</th>
                            <th class="text-end">Chức năng</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($results as $result): ?>

                            <tr>

                                <td>
                                    <a class="fw-bold"
                                       href="service-detail.php?id=<?= (int) $result['id'] ?>">
                                        <?= e($result['name']) ?>
                                    </a>
                                </td>

                                <td>
                                    <?= e($result['category_name']) ?>
                                </td>

                                <td>
                                    <?= e($result['address']) ?>
                                </td>

                                <td class="text-end">
                                    <strong>
                                        <?= number_format(
                                            (float) $result['distance_km'],
                                            2
                                        ) ?> km
                                    </strong>
                                </td>

                                <td class="text-end">

                                    <?php if (
                                        is_valid_service_coordinates(
                                            $result['latitude'] ?? null,
                                            $result['longitude'] ?? null
                                        )
                                    ): ?>

                                        <a class="btn btn-sm btn-success"
                                           href="navigation.php?id=<?= (int) $result['id'] ?>">
                                            Chỉ đường
                                        </a>

                                    <?php endif; ?>

                                    <a class="btn btn-sm btn-outline-primary"
                                       href="service-detail.php?id=<?= (int) $result['id'] ?>">
                                        Chi tiết
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
