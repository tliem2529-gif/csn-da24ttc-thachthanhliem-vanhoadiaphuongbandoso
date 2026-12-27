<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

/* =========================================================
   1. KIỂM TRA ID DỊCH VỤ
========================================================= */

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy dịch vụ';

    require __DIR__ . '/includes/header.php';
    ?>

    <section class="container py-5">
        <h1>Không tìm thấy dịch vụ</h1>
        <p class="text-secondary">Đường dẫn không hợp lệ.</p>
        <a href="map.php" class="btn btn-primary">
            Quay lại bản đồ
        </a>
    </section>

    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

/* =========================================================
   2. LẤY THÔNG TIN CƠ SỞ DỊCH VỤ
========================================================= */

$sql = "
    SELECT
        s.id,
        s.category_id,
        s.area_id,
        s.name,
        s.slug,
        s.summary,
        s.address,
        s.latitude,
        s.longitude,
        s.status,

        c.name AS category_name,
        c.slug AS category_slug,

        a.area_name AS area,

        (
            SELECT i.image_url
            FROM service_images i
            WHERE i.service_id = s.id
            ORDER BY
                i.is_thumbnail DESC,
                i.sort_order ASC,
                i.id ASC
            LIMIT 1
        ) AS image_path,

        (
            SELECT src.source_url
            FROM service_sources src
            WHERE src.service_id = s.id
                AND src.source_url IS NOT NULL
                AND src.source_url <> ''
                AND src.source_url NOT LIKE
                    'https://example.org/demo-records/%'
            ORDER BY src.id ASC
            LIMIT 1
        ) AS source_url

    FROM local_services s

    INNER JOIN service_categories c
        ON c.id = s.category_id

    LEFT JOIN areas a
        ON a.id = s.area_id

    WHERE s.id = :id
        AND s.status = 'PUBLISHED'
        AND c.status = 'ACTIVE'
        AND s.name NOT LIKE '%minh họa%'

        AND (
            s.address IS NULL
            OR s.address NOT LIKE '%minh họa%'
        )

        AND NOT EXISTS (
            SELECT 1
            FROM service_sources src
            WHERE src.service_id = s.id
                AND src.source_url LIKE
                    'https://example.org/demo-records/%'
        )

    LIMIT 1
";

$statement = db()->prepare($sql);
$statement->execute([':id' => $id]);

$service = $statement->fetch(PDO::FETCH_ASSOC);

/* =========================================================
   3. XỬ LÝ KHI KHÔNG TÌM THẤY DỊCH VỤ
========================================================= */

if (!$service) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy dịch vụ';

    require __DIR__ . '/includes/header.php';
    ?>

    <section class="container py-5">
        <h1>Không tìm thấy dịch vụ</h1>

        <p class="text-secondary">
            Cơ sở dịch vụ không tồn tại hoặc chưa được công bố.
        </p>

        <a href="map.php" class="btn btn-primary">
            Quay lại bản đồ
        </a>
    </section>

    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

/* =========================================================
   4. LẤY DANH SÁCH HÌNH ẢNH
========================================================= */

$imagesQuery = db()->prepare("
    SELECT image_url, caption
    FROM service_images
    WHERE service_id = :id
    ORDER BY
        is_thumbnail DESC,
        sort_order ASC,
        id ASC
");

$imagesQuery->execute([
    ':id' => (int) $service['id']
]);

$rawImages = $imagesQuery->fetchAll(PDO::FETCH_ASSOC);

$images = [];

foreach ($rawImages as $image) {
    $imagePath = service_image_path(
        (string) ($image['image_url'] ?? '')
    );

    if (
        $imagePath === ''
        || $imagePath === service_placeholder_image()
        || str_contains(
            str_replace('\\', '/', $imagePath),
            '/demo-categories/'
        )
    ) {
        continue;
    }

    $images[] = [
        'file_path' => $imagePath,
        'caption' => $image['caption'] ?? ''
    ];
}

/* Xác định ảnh đại diện */

$detailImage = '';

if (!empty($images)) {
    $detailImage = $images[0]['file_path'];
} elseif (!empty($service['image_path'])) {
    $candidateImage = service_image_path(
        (string) $service['image_path']
    );

    if ($candidateImage !== service_placeholder_image()) {
        $detailImage = $candidateImage;
    }
}

/* =========================================================
   5. LẤY DỊCH VỤ CUNG CẤP
========================================================= */

$offeringsQuery = db()->prepare("
    SELECT
        name,
        description,
        reference_price
    FROM service_offerings
    WHERE service_id = :id
        AND status = 'ACTIVE'
    ORDER BY id ASC
");

$offeringsQuery->execute([
    ':id' => (int) $service['id']
]);

$offerings = $offeringsQuery->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   6. LẤY GIỜ HOẠT ĐỘNG
========================================================= */

$hoursQuery = db()->prepare("
    SELECT
        day_of_week,
        open_time,
        close_time,
        is_closed,
        note
    FROM service_opening_hours
    WHERE service_id = :id
    ORDER BY day_of_week ASC
");

$hoursQuery->execute([
    ':id' => (int) $service['id']
]);

$openingHours = $hoursQuery->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   7. LẤY THÔNG TIN LIÊN HỆ
========================================================= */

$contactsQuery = db()->prepare("
    SELECT
        contact_type,
        contact_value,
        label,
        is_primary
    FROM service_contacts
    WHERE service_id = :id
    ORDER BY
        is_primary DESC,
        sort_order ASC,
        id ASC
");

$contactsQuery->execute([
    ':id' => (int) $service['id']
]);

$contacts = $contactsQuery->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   8. KIỂM TRA TỌA ĐỘ
========================================================= */

$hasCoordinates = is_valid_service_coordinates(
    $service['latitude'] ?? null,
    $service['longitude'] ?? null
);

/* =========================================================
   9. CHUẨN BỊ DỮ LIỆU BẢN ĐỒ
========================================================= */

$locationData = [];

if ($hasCoordinates) {
    $locationData[] = [
        'id' => (int) $service['id'],
        'name' => $service['name'],
        'category' => $service['category_name'],
        'categorySlug' => $service['category_slug'],
        'isDemo' => false,
        'address' => $service['address'] ?? '',
        'hours' => '',
        'image' => $detailImage,
        'latitude' => (float) $service['latitude'],
        'longitude' => (float) $service['longitude'],
        'url' => 'service-detail.php?id=' . (int) $service['id']
    ];
}

/* =========================================================
   10. TIÊU ĐỀ TRANG
========================================================= */

$pageTitle = $service['name'] . ' | Local Service Map';

require __DIR__ . '/includes/header.php';
?>

<!-- =====================================================
     PHẦN GIỚI THIỆU
====================================================== -->

<section class="page-hero">
    <div class="container">

        <a class="small text-secondary" href="map.php">
            ← Bản đồ dịch vụ
        </a>

        <div class="mt-3">

            <span class="eyebrow">
                <?= e($service['category_name']) ?>
            </span>

            <h1 class="page-title">
                <?= e($service['name']) ?>
            </h1>

            <p>
                <?= e($service['summary'] ?? '') ?>
            </p>

        </div>
    </div>
</section>

<section class="container pb-5">

    <!-- Nút chỉ đường -->

    <?php if ($hasCoordinates): ?>
        <div class="mb-3">

            <a
                class="btn btn-success"
                href="navigation.php?id=<?= (int) $service['id'] ?>"
            >
                Chỉ đường
            </a>

        </div>
    <?php endif; ?>

    <div class="detail-layout">

        <div>

            <!-- =================================================
                 HÌNH ẢNH ĐẠI DIỆN
            ================================================== -->

            <?php if ($detailImage !== ''): ?>

                <div class="detail-cover-wrap mb-4">

                    <img
                        class="detail-cover"
                        src="<?= e($detailImage) ?>"
                        alt="<?= e($service['name']) ?>"
                        loading="lazy"
                    >

                </div>

            <?php else: ?>

                <div class="content-panel mb-4 text-center">
                    <p class="text-secondary mb-0">
                        Cơ sở chưa cập nhật hình ảnh.
                    </p>
                </div>

            <?php endif; ?>

            <!-- =================================================
                 THƯ VIỆN HÌNH ẢNH
            ================================================== -->

            <?php if (count($images) > 1): ?>

                <div class="row g-2 mb-4">

                    <?php foreach (array_slice($images, 1) as $image): ?>

                        <div class="col-4">

                            <img
                                class="w-100 rounded"
                                style="height:120px;object-fit:cover"
                                src="<?= e($image['file_path']) ?>"
                                alt="<?= e(
                                    $image['caption']
                                    ?: $service['name']
                                ) ?>"
                                loading="lazy"
                            >

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <!-- =================================================
                 THÔNG TIN DỊCH VỤ
            ================================================== -->

            <div class="content-panel mb-4">

                <h2 class="h4">
                    Thông tin dịch vụ
                </h2>

                <p class="mb-0">
                    <?= nl2br(e(
                        $service['summary']
                        ?? 'Chưa có thông tin mô tả.'
                    )) ?>
                </p>

            </div>

            <!-- =================================================
                 BẢN ĐỒ
            ================================================== -->

            <?php if ($hasCoordinates): ?>

                <div class="content-panel mb-4">

                    <h2 class="h4">
                        Vị trí trên bản đồ
                    </h2>

                    <div
                        class="map-canvas"
                        style="height:330px"
                        data-service-map
                        data-map-center="[<?= (float) $service['latitude'] ?>,<?= (float) $service['longitude'] ?>]"
                        data-services="<?= e(
                            service_map_json($locationData)
                        ) ?>"
                    ></div>

                    <a
                        class="btn btn-primary mt-3"
                        href="map.php?q=<?= urlencode($service['name']) ?>"
                    >
                        Xem trên bản đồ
                    </a>

                </div>

            <?php else: ?>

                <div class="content-panel mb-4">

                    <h2 class="h4">
                        Vị trí trên bản đồ
                    </h2>

                    <p class="text-secondary mb-0">
                        Cơ sở chưa cập nhật tọa độ bản đồ.
                    </p>

                </div>

            <?php endif; ?>

            <!-- =================================================
                 DỊCH VỤ CUNG CẤP
            ================================================== -->

            <div class="content-panel mb-4">

                <h2 class="h4">
                    Dịch vụ cung cấp
                </h2>

                <?php if (!empty($offerings)): ?>

                    <div class="table-responsive">

                        <table class="table align-middle mb-0">

                            <tbody>

                                <?php foreach ($offerings as $offering): ?>

                                    <tr>

                                        <td>

                                            <strong>
                                                <?= e($offering['name']) ?>
                                            </strong>

                                            <?php if (!empty($offering['description'])): ?>

                                                <div class="small text-secondary">
                                                    <?= e($offering['description']) ?>
                                                </div>

                                            <?php endif; ?>

                                        </td>

                                        <td class="text-end">

                                            <?php if (
                                                $offering['reference_price'] !== null
                                            ): ?>

                                                <?= e(number_format(
                                                    (float) $offering['reference_price'],
                                                    0,
                                                    ',',
                                                    '.'
                                                )) ?> đ

                                            <?php else: ?>

                                                Liên hệ

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p class="text-secondary mb-0">
                        Chưa có thông tin dịch vụ cung cấp.
                    </p>

                <?php endif; ?>

            </div>

        </div>

        <!-- =====================================================
             CỘT THÔNG TIN LIÊN HỆ
        ====================================================== -->

        <aside class="content-panel h-100">

            <h2 class="h4 mb-3">
                Thông tin liên hệ
            </h2>

            <div class="detail-facts">

                <!-- Địa chỉ -->

                <div class="detail-fact">

                    <span>Địa chỉ</span>

                    <?= e(
                        $service['address'] ?: 'Chưa cập nhật'
                    ) ?>

                </div>

                <!-- Khu vực -->

                <div class="detail-fact">

                    <span>Khu vực</span>

                    <?= e(
                        $service['area'] ?: 'Chưa cập nhật'
                    ) ?>

                </div>

                <!-- Giờ hoạt động -->

                <div class="detail-fact">

                    <span>Giờ hoạt động</span>

                    <?php if (!empty($openingHours)): ?>

                        <?php foreach ($openingHours as $hour): ?>

                            <div class="mb-2">

                                <strong>
                                    <?= e($hour['day_of_week']) ?>:
                                </strong>

                                <?php if ((int) $hour['is_closed'] === 1): ?>

                                    Nghỉ

                                <?php else: ?>

                                    <?= e(
                                        substr(
                                            (string) $hour['open_time'],
                                            0,
                                            5
                                        )
                                    ) ?>

                                    -

                                    <?= e(
                                        substr(
                                            (string) $hour['close_time'],
                                            0,
                                            5
                                        )
                                    ) ?>

                                <?php endif; ?>

                                <?php if (!empty($hour['note'])): ?>

                                    <div class="small text-secondary">
                                        <?= e($hour['note']) ?>
                                    </div>

                                <?php endif; ?>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        Chưa cập nhật

                    <?php endif; ?>

                </div>

                <!-- Thông tin liên hệ -->

                <?php if (!empty($contacts)): ?>

                    <?php foreach ($contacts as $contact): ?>

                        <?php
                        $type = strtoupper(
                            trim((string) $contact['contact_type'])
                        );

                        $value = trim(
                            (string) $contact['contact_value']
                        );

                        $label = trim(
                            (string) ($contact['label'] ?? '')
                        );

                        if ($label === '') {
                            $label = $type;
                        }
                        ?>

                        <div class="detail-fact">

                            <span><?= e($label) ?></span>

                            <?php if ($type === 'PHONE'): ?>

                                <a href="tel:<?= e($value) ?>">
                                    <?= e($value) ?>
                                </a>

                            <?php elseif ($type === 'EMAIL'): ?>

                                <a href="mailto:<?= e($value) ?>">
                                    <?= e($value) ?>
                                </a>

                            <?php elseif (
                                in_array($type, ['WEBSITE', 'SOCIAL'], true)
                                && filter_var(
                                    $value,
                                    FILTER_VALIDATE_URL
                                )
                                && in_array(
                                    strtolower(
                                        (string) parse_url(
                                            $value,
                                            PHP_URL_SCHEME
                                        )
                                    ),
                                    ['http', 'https'],
                                    true
                                )
                            ): ?>

                                <a
                                    href="<?= e($value) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    Mở liên kết
                                </a>

                            <?php else: ?>

                                <?= e($value) ?>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="detail-fact">

                        <span>Liên hệ</span>

                        Chưa cập nhật

                    </div>

                <?php endif; ?>

                <!-- Nguồn dữ liệu -->

                <div class="detail-fact">

                    <span>Nguồn dữ liệu</span>

                    <?php if (!empty($service['source_url'])): ?>

                        <a
                            href="<?= e($service['source_url']) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Mở nguồn tham khảo
                        </a>

                    <?php else: ?>

                        Chưa cập nhật

                    <?php endif; ?>

                </div>

            </div>

            <!-- Tìm dịch vụ gần đây -->

            <a
                class="btn btn-outline-success w-100 mt-4"
                href="nearby.php?service_id=<?= (int) $service['id'] ?>"
            >
                Tìm dịch vụ gần đây
            </a>

        </aside>

    </div>

</section>

<?php
require __DIR__ . '/includes/footer.php';
?>
