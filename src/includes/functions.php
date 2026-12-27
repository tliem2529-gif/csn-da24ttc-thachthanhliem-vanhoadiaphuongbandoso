<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/* =========================================================
   1. HÀM DÙNG CHUNG
========================================================= */

function e(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function slugify(string $value): string
{
    $value = mb_strtolower(trim($value), 'UTF-8');

    $value = strtr($value, [
        'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a',
        'â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a',
        'ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
        'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e',
        'ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
        'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
        'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o',
        'ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o',
        'ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
        'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u',
        'ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
        'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
        'đ'=>'d',
    ]);

    $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
    $value = preg_replace('/[^a-z0-9]+/', '-', strtolower($value)) ?? '';

    return trim($value, '-') ?: 'dich-vu';
}

/* =========================================================
   2. CSRF
========================================================= */

function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
    }
}

/* =========================================================
   3. KIỂM TRA TỌA ĐỘ
========================================================= */

function is_valid_service_coordinates(
    mixed $latitude,
    mixed $longitude
): bool {
    return is_numeric($latitude)
        && is_numeric($longitude)
        && is_finite((float) $latitude)
        && is_finite((float) $longitude)
        && (float) $latitude >= -90
        && (float) $latitude <= 90
        && (float) $longitude >= -180
        && (float) $longitude <= 180;
}

/* =========================================================
   4. DANH MỤC DỊCH VỤ
========================================================= */

function categories(bool $activeOnly = true): array
{
    $sql = 'SELECT id, name, slug, description, status
            FROM service_categories';

    if ($activeOnly) {
        $sql .= " WHERE status = 'ACTIVE'";
    }

    $sql .= " ORDER BY CASE slug
        WHEN 'an-uong' THEN 1
        WHEN 'cua-hang-tien-ich' THEN 2
        WHEN 'giat-ui' THEN 3
        WHEN 'lam-dep' THEN 4
        WHEN 'luu-tru' THEN 5
        WHEN 'photocopy-in-an' THEN 6
        WHEN 'sua-chua' THEN 7
        WHEN 'van-chuyen' THEN 8
        ELSE 99
    END, name";

    return db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function service_category_icon(string $slug): string
{
    $icons = [
        'an-uong' => '🍜',
        'cua-hang-tien-ich' => '🛒',
        'giat-ui' => '🧺',
        'lam-dep' => '💇',
        'luu-tru' => '🛏️',
        'photocopy-in-an' => '🖨️',
        'sua-chua' => '🔧',
        'van-chuyen' => '🚕',
    ];

    return $icons[$slug] ?? '📍';
}

/* =========================================================
   5. ĐƯỜNG DẪN HÌNH ẢNH
========================================================= */

function service_upload_path(string $path): string
{
    $path = ltrim(str_replace('\\', '/', trim($path)), '/');

    if (
        $path === ''
        || str_contains($path, "\0")
        || preg_match('~^(https?:)?//~i', $path)
        || in_array('..', explode('/', $path), true)
    ) {
        return '';
    }

    if (
        str_starts_with($path, 'uploads/')
        || str_starts_with($path, 'tai-len/')
    ) {
        return $path;
    }

    return 'uploads/services/' . basename($path);
}

function service_upload_absolute_path(string $path): string
{
    $relativePath = service_upload_path($path);

    if ($relativePath === '') {
        return '';
    }

    $root = realpath(dirname(__DIR__));

    if ($root === false) {
        return '';
    }

    return $root . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
}

function service_placeholder_image(): string
{
    return 'tai-nguyen/images/service-placeholder.svg';
}

function service_image_path(string $path): string
{
    $path = trim($path);

    if ($path === '') {
        return service_placeholder_image();
    }

    if (filter_var($path, FILTER_VALIDATE_URL)) {
        return $path;
    }

    $relativePath = service_upload_path($path);

    if ($relativePath === '') {
        return service_placeholder_image();
    }

    $absolutePath = service_upload_absolute_path($relativePath);

    return $absolutePath !== '' && is_file($absolutePath)
        ? $relativePath
        : service_placeholder_image();
}

function service_image(array $service): string
{
    $path = trim((string) ($service['image_path'] ?? ''));

    if ($path === '') {
        return '';
    }

    $result = service_image_path($path);

    return $result === service_placeholder_image() ? '' : $result;
}

/* =========================================================
   6. LẤY ẢNH ĐẠI DIỆN DỊCH VỤ
========================================================= */

function publishable_service_image_path(
    PDO $pdo,
    int $serviceId
): ?string {
    if ($serviceId <= 0) {
        return null;
    }

    $sql = 'SELECT image_url
            FROM service_images
            WHERE service_id = :service_id
            ORDER BY is_thumbnail DESC, sort_order ASC, id ASC
            LIMIT 20';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':service_id' => $serviceId]);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $image) {
        $path = trim((string) ($image['image_url'] ?? ''));

        if ($path === '') {
            continue;
        }

        $resolved = service_image_path($path);

        if ($resolved !== service_placeholder_image()) {
            return $resolved;
        }
    }

    return null;
}

/* =========================================================
   7. KIỂM TRA ĐIỀU KIỆN CÔNG BỐ
========================================================= */

function service_publication_issues(
    PDO $pdo,
    array $service
): array {
    $issues = [];

    $required = [
        'name' => 'tên cơ sở',
        'summary' => 'mô tả',
        'address' => 'địa chỉ',
        'area' => 'khu vực',
    ];

    foreach ($required as $field => $label) {
        if (trim((string) ($service[$field] ?? '')) === '') {
            $issues[] = $label;
        }
    }

    if (!is_valid_service_coordinates(
        $service['latitude'] ?? null,
        $service['longitude'] ?? null
    )) {
        $issues[] = 'tọa độ hợp lệ';
    }

    $sourceUrl = trim((string) ($service['source_url'] ?? ''));

    if (
        $sourceUrl === ''
        || filter_var($sourceUrl, FILTER_VALIDATE_URL) === false
    ) {
        $issues[] = 'URL nguồn tham khảo hợp lệ';
    }

    $categoryId = (int) ($service['category_id'] ?? 0);

    $stmt = $pdo->prepare(
        "SELECT status
         FROM service_categories
         WHERE id = :id
         LIMIT 1"
    );

    $stmt->execute([':id' => $categoryId]);

    if (strtoupper((string) $stmt->fetchColumn()) !== 'ACTIVE') {
        $issues[] = 'danh mục đang hoạt động';
    }

    if (
        publishable_service_image_path(
            $pdo,
            (int) ($service['id'] ?? 0)
        ) === null
    ) {
        $issues[] = 'hình ảnh cơ sở';
    }

    return $issues;
}

/* =========================================================
   8. DANH SÁCH DỊCH VỤ ĐÃ CÔNG BỐ
========================================================= */

function published_services(
    array $filters = [],
    int $limit = 0
): array {
    $sql = "SELECT
        s.*,
        c.name AS category_name,
        c.slug AS category_slug,
        a.area_name AS area,

        (
            SELECT ss.source_url
            FROM service_sources ss
            WHERE ss.service_id = s.id
            ORDER BY ss.id ASC
            LIMIT 1
        ) AS source_url

    FROM local_services s

    INNER JOIN service_categories c
        ON c.id = s.category_id

    LEFT JOIN areas a
        ON a.id = s.area_id

    WHERE s.status = 'PUBLISHED'
        AND c.status = 'ACTIVE'

        AND NOT EXISTS (
            SELECT 1
            FROM service_sources ss
            WHERE ss.service_id = s.id
                AND ss.source_url LIKE 'https://example.org/demo-records/%'
        )

        AND LOWER(s.name) NOT LIKE '%minh họa%'

        AND (
            s.address IS NULL
            OR LOWER(s.address) NOT LIKE '%minh họa%'
        )";

    $params = [];

    // Tìm kiếm dịch vụ
    $search = trim((string) ($filters['q'] ?? ''));

    if ($search !== '') {
        $sql .= " AND (
            s.name LIKE :name
            OR s.summary LIKE :summary
            OR a.area_name LIKE :area_search
            OR s.address LIKE :address_search
        )";

        $wildcard = '%' . $search . '%';

        $params[':name'] = $wildcard;
        $params[':summary'] = $wildcard;
        $params[':area_search'] = $wildcard;
        $params[':address_search'] = $wildcard;
    }

    // Lọc theo danh mục
    if (!empty($filters['category'])) {
        $sql .= ' AND c.slug = :category';
        $params[':category'] = (string) $filters['category'];
    }

    // Lọc theo khu vực
    if (!empty($filters['area'])) {
        $sql .= ' AND a.area_name LIKE :area_filter';

        $params[':area_filter'] =
            '%' . trim((string) $filters['area']) . '%';
    }

    // Sắp xếp theo ID để không phụ thuộc cột updated_at
    $sql .= ' ORDER BY s.id DESC';

    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit;
    }

    $pdo = db();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $results = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $service) {
        if (!is_valid_service_coordinates(
            $service['latitude'] ?? null,
            $service['longitude'] ?? null
        )) {
            continue;
        }

        $service['address'] = (string) ($service['address'] ?? '');
        $service['area'] = (string) ($service['area'] ?? '');
        $service['source_url'] = (string) ($service['source_url'] ?? '');

        $service['image_path'] = publishable_service_image_path(
            $pdo,
            (int) $service['id']
        ) ?? '';

        $results[] = $service;
    }

    return $results;
}

/* =========================================================
   9. LẤY CHI TIẾT MỘT DỊCH VỤ
========================================================= */

function published_service_by_id(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $sql = "SELECT
        s.*,
        c.name AS category_name,
        c.slug AS category_slug,
        a.area_name AS area,

        (
            SELECT ss.source_url
            FROM service_sources ss
            WHERE ss.service_id = s.id
            ORDER BY ss.id ASC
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

        AND NOT EXISTS (
            SELECT 1
            FROM service_sources ss
            WHERE ss.service_id = s.id
                AND ss.source_url LIKE 'https://example.org/demo-records/%'
        )

        AND LOWER(s.name) NOT LIKE '%minh họa%'

        AND (
            s.address IS NULL
            OR LOWER(s.address) NOT LIKE '%minh họa%'
        )

    LIMIT 1";

    $pdo = db();
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);

    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        return null;
    }

    if (!is_valid_service_coordinates(
        $service['latitude'] ?? null,
        $service['longitude'] ?? null
    )) {
        return null;
    }

    $service['address'] = (string) ($service['address'] ?? '');
    $service['area'] = (string) ($service['area'] ?? '');
    $service['source_url'] = (string) ($service['source_url'] ?? '');

    $service['image_path'] = publishable_service_image_path(
        $pdo,
        (int) $service['id']
    ) ?? '';

    return $service;
}

function published_service_count(): int
{
    return count(published_services());
}

/* =========================================================
   10. TÍNH KHOẢNG CÁCH HAVERSINE
========================================================= */

function haversine_distance_km(
    float $latitude1,
    float $longitude1,
    float $latitude2,
    float $longitude2
): float {
    $latDelta = deg2rad($latitude2 - $latitude1);
    $lonDelta = deg2rad($longitude2 - $longitude1);

    $lat1 = deg2rad($latitude1);
    $lat2 = deg2rad($latitude2);

    $a = sin($latDelta / 2) ** 2
        + cos($lat1) * cos($lat2)
        * sin($lonDelta / 2) ** 2;

    $a = min(1.0, max(0.0, $a));

    return 6371.0 * 2 * asin(sqrt($a));
}

/* =========================================================
   11. TÌM DỊCH VỤ GẦN NHẤT
========================================================= */

function nearby_published_services(
    float $latitude,
    float $longitude,
    int $excludeServiceId,
    float $radiusKm,
    ?int $categoryId = null
): array {
    if (
        !is_valid_service_coordinates($latitude, $longitude)
        || !in_array((float) $radiusKm, [1.0, 3.0, 5.0], true)
    ) {
        throw new InvalidArgumentException(
            'Vị trí hoặc bán kính tìm kiếm không hợp lệ.'
        );
    }

    $services = published_services();
    $results = [];

    foreach ($services as $service) {
        $id = (int) $service['id'];

        if ($id === $excludeServiceId) {
            continue;
        }

        if (
            $categoryId !== null
            && (int) $service['category_id'] !== $categoryId
        ) {
            continue;
        }

        $distance = haversine_distance_km(
            $latitude,
            $longitude,
            (float) $service['latitude'],
            (float) $service['longitude']
        );

        if ($distance <= $radiusKm) {
            $service['distance_km'] = $distance;
            $results[] = $service;
        }
    }

    usort(
        $results,
        static fn(array $a, array $b): int =>
            $a['distance_km'] <=> $b['distance_km']
    );

    return $results;
}

/* =========================================================
   12. HIỂN THỊ THẺ DỊCH VỤ
========================================================= */

function service_card(
    array $service,
    bool $showMapLink = false
): void {
    $image = service_image($service);

    $hasCoordinates = is_valid_service_coordinates(
        $service['latitude'] ?? null,
        $service['longitude'] ?? null
    );
    ?>

    <article class="service-card h-100"
        data-service-card="<?= (int) ($service['id'] ?? 0) ?>">

        <?php if ($image !== ''): ?>
            <a class="service-card__image"
                href="service-detail.php?id=<?= (int) $service['id'] ?>">

                <img
                    src="<?= e($image) ?>"
                    alt="<?= e($service['name'] ?? '') ?>"
                    loading="lazy">
            </a>
        <?php endif; ?>

        <div class="service-card__body">

            <h3>
                <a href="service-detail.php?id=<?= (int) $service['id'] ?>">
                    <?= e($service['name'] ?? '') ?>
                </a>
            </h3>

            <p><?= e($service['summary'] ?? '') ?></p>

            <?php if (!empty($service['address'])): ?>
                <div class="service-card__detail">
                    ⌖ <?= e($service['address']) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($service['area'])): ?>
                <div class="service-card__area">
                    <?= e($service['area']) ?>
                </div>
            <?php endif; ?>

            <div class="service-card__actions">

                <a class="btn btn-sm btn-primary"
                    href="service-detail.php?id=<?= (int) $service['id'] ?>">
                    Xem chi tiết
                </a>

                <?php if ($showMapLink && $hasCoordinates): ?>
                    <button
                        class="btn btn-sm btn-outline-primary"
                        type="button"
                        data-focus-service="<?= (int) $service['id'] ?>">
                        Xem trên bản đồ
                    </button>
                <?php endif; ?>

            </div>
        </div>
    </article>

    <?php
}

/* =========================================================
   13. DỮ LIỆU JSON CHO BẢN ĐỒ
========================================================= */

function service_map_json(array $services): string
{
    $items = [];

    foreach ($services as $service) {
        if (!is_valid_service_coordinates(
            $service['latitude'] ?? null,
            $service['longitude'] ?? null
        )) {
            continue;
        }

        $items[] = [
            'id' => (int) $service['id'],
            'name' => $service['name'] ?? '',
            'category' => $service['category_name'] ?? '',
            'categorySlug' => $service['category_slug'] ?? '',
            'address' => $service['address'] ?? '',
            'hours' => $service['opening_hours'] ?? '',
            'image' => service_image($service),
            'latitude' => (float) $service['latitude'],
            'longitude' => (float) $service['longitude'],
            'url' => 'service-detail.php?id=' . (int) $service['id'],
        ];
    }

    return json_encode(
        $items,
        JSON_HEX_TAG
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_HEX_AMP
        | JSON_UNESCAPED_UNICODE
        | JSON_INVALID_UTF8_SUBSTITUTE
        | JSON_THROW_ON_ERROR
    );
}
