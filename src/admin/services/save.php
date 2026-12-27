<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

// Chỉ cho phép gửi dữ liệu bằng POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Phương thức không được hỗ trợ.');
}

// Kiểm tra CSRF
verify_csrf();

// Nhận dữ liệu
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;

$name = trim((string) ($_POST['name'] ?? ''));
$summary = trim((string) ($_POST['summary'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));

$categoryId = filter_input(
    INPUT_POST,
    'category_id',
    FILTER_VALIDATE_INT
) ?: 0;

$areaId = filter_input(
    INPUT_POST,
    'area_id',
    FILTER_VALIDATE_INT
) ?: null;

$status = strtoupper(trim((string) ($_POST['status'] ?? 'DRAFT')));

$allowedStatuses = ['DRAFT', 'PUBLISHED', 'INACTIVE'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = 'DRAFT';
}

// Kiểm tra tọa độ
$latitude = filter_var(
    $_POST['latitude'] ?? null,
    FILTER_VALIDATE_FLOAT
);

$longitude = filter_var(
    $_POST['longitude'] ?? null,
    FILTER_VALIDATE_FLOAT
);

$validCoordinates =
    $latitude !== false &&
    $longitude !== false &&
    $latitude >= -90 &&
    $latitude <= 90 &&
    $longitude >= -180 &&
    $longitude <= 180;

// Hàm chuyển hướng kèm thông báo
$redirectBack = static function (
    string $message,
    string $type = 'danger'
) use ($id): never {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];

    header(
        'Location: form.php' . ($id > 0 ? '?id=' . $id : '')
    );
    exit;
};

// Kiểm tra dữ liệu bắt buộc
if (
    $name === '' ||
    $address === '' ||
    mb_strlen($phone, 'UTF-8') > 255 ||
    $categoryId <= 0 ||
    !$validCoordinates
) {
    $redirectBack(
        'Vui lòng nhập tên, danh mục, địa chỉ và tọa độ hợp lệ.'
    );
}

if ($status === 'PUBLISHED' && $summary === '') {
    $redirectBack(
        'Vui lòng nhập mô tả ngắn trước khi xuất bản.'
    );
}

$pdo = db();

// Kiểm tra danh mục
$categoryCheck = $pdo->prepare("
    SELECT id, status
    FROM service_categories
    WHERE id = :id
    LIMIT 1
");

$categoryCheck->execute([
    ':id' => $categoryId
]);

$category = $categoryCheck->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    $redirectBack('Danh mục dịch vụ không tồn tại.');
}

if (
    $status === 'PUBLISHED' &&
    $category['status'] !== 'ACTIVE'
) {
    $redirectBack(
        'Không thể xuất bản vì danh mục đang ngừng hoạt động.'
    );
}

// Kiểm tra khu vực nếu có chọn
if ($areaId !== null) {
    $areaCheck = $pdo->prepare("
        SELECT id, status
        FROM areas
        WHERE id = :id
        LIMIT 1
    ");

    $areaCheck->execute([
        ':id' => $areaId
    ]);

    $area = $areaCheck->fetch(PDO::FETCH_ASSOC);

    if (!$area) {
        $redirectBack('Khu vực được chọn không tồn tại.');
    }

    if (
        $status === 'PUBLISHED' &&
        $area['status'] !== 'ACTIVE'
    ) {
        $redirectBack(
            'Không thể xuất bản vì khu vực đang ngừng hoạt động.'
        );
    }
}

// Kiểm tra cơ sở khi chỉnh sửa
if ($id > 0) {
    $checkService = $pdo->prepare("
        SELECT id, published_at
        FROM local_services
        WHERE id = :id
        LIMIT 1
    ");

    $checkService->execute([':id' => $id]);

    $existingService = $checkService->fetch(PDO::FETCH_ASSOC);

    if (!$existingService) {
        http_response_code(404);
        exit('Không tìm thấy cơ sở dịch vụ.');
    }
} else {
    $existingService = null;
}

// Tạo slug
$slugBase = slugify($name);

if ($slugBase === '') {
    $slugBase = 'dich-vu';
}

$slug = $slugBase;

$slugCheck = $pdo->prepare("
    SELECT id
    FROM local_services
    WHERE slug = :slug
      AND id <> :id
    LIMIT 1
");

$slugCheck->execute([
    ':slug' => $slug,
    ':id' => $id
]);

if ($slugCheck->fetch()) {
    $slug = $slugBase . '-' . bin2hex(random_bytes(4));
}

// Thư mục lưu ảnh
$uploadDir = __DIR__ . '/../../uploads/services';

if (
    !is_dir($uploadDir) &&
    !mkdir($uploadDir, 0755, true) &&
    !is_dir($uploadDir)
) {
    $redirectBack('Không tạo được thư mục lưu hình ảnh.');
}

$newPaths = [];
$removedPaths = [];

try {
    $pdo->beginTransaction();

    $userId = (int) $_SESSION['user_id'];

    // Xác định thời gian xuất bản
    $publishedAt = null;

    if ($status === 'PUBLISHED') {
        $publishedAt = $existingService['published_at']
            ?? date('Y-m-d H:i:s');

        if (!$publishedAt) {
            $publishedAt = date('Y-m-d H:i:s');
        }
    }

    // Thêm hoặc cập nhật cơ sở dịch vụ
    if ($id > 0) {
        $sql = "
            UPDATE local_services
            SET
                category_id = :category_id,
                area_id = :area_id,
                name = :name,
                slug = :slug,
                summary = :summary,
                address = :address,
                latitude = :latitude,
                longitude = :longitude,
                status = :status,
                published_at = :published_at,
                updated_by = :updated_by,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ";

        $save = $pdo->prepare($sql);

        $save->execute([
            ':category_id' => $categoryId,
            ':area_id' => $areaId,
            ':name' => $name,
            ':slug' => $slug,
            ':summary' => $summary,
            ':address' => $address,
            ':latitude' => $latitude,
            ':longitude' => $longitude,
            ':status' => $status,
            ':published_at' => $publishedAt,
            ':updated_by' => $userId,
            ':id' => $id
        ]);

    } else {
        $sql = "
            INSERT INTO local_services (
                category_id,
                area_id,
                created_by,
                name,
                slug,
                summary,
                address,
                latitude,
                longitude,
                status,
                published_at
            ) VALUES (
                :category_id,
                :area_id,
                :created_by,
                :name,
                :slug,
                :summary,
                :address,
                :latitude,
                :longitude,
                :status,
                :published_at
            )
        ";

        $save = $pdo->prepare($sql);

        $save->execute([
            ':category_id' => $categoryId,
            ':area_id' => $areaId,
            ':created_by' => $userId,
            ':name' => $name,
            ':slug' => $slug,
            ':summary' => $summary,
            ':address' => $address,
            ':latitude' => $latitude,
            ':longitude' => $longitude,
            ':status' => $status,
            ':published_at' => $publishedAt
        ]);

        $id = (int) $pdo->lastInsertId();
    }

    // Cập nhật số điện thoại liên hệ của cơ sở.
    // Chỉ thay đổi loại liên hệ phone, không ảnh hưởng website hoặc mạng xã hội.
    $deletePhone = $pdo->prepare("
        DELETE FROM service_contacts
        WHERE service_id = :service_id
          AND LOWER(contact_type) = 'phone'
    ");
    $deletePhone->execute([':service_id' => $id]);

    if ($phone !== '') {
        $insertPhone = $pdo->prepare("
            INSERT INTO service_contacts (
                service_id, contact_type, contact_value, label, is_primary, sort_order
            ) VALUES (
                :service_id, 'phone', :contact_value, 'Số điện thoại', 1, 0
            )
        ");
        $insertPhone->execute([
            ':service_id' => $id,
            ':contact_value' => $phone
        ]);
    }

    // Xóa các ảnh được chọn
    $removeImages = $_POST['remove_images'] ?? [];

    if (is_array($removeImages)) {
        foreach ($removeImages as $imageId) {
            $imageId = (int) $imageId;

            if ($imageId <= 0) {
                continue;
            }

            $imageQuery = $pdo->prepare("
                SELECT image_url
                FROM service_images
                WHERE id = :image_id
                  AND service_id = :service_id
            ");

            $imageQuery->execute([
                ':image_id' => $imageId,
                ':service_id' => $id
            ]);

            $image = $imageQuery->fetch(PDO::FETCH_ASSOC);

            if ($image) {
                $removedPaths[] = $image['image_url'];

                $deleteImage = $pdo->prepare("
                    DELETE FROM service_images
                    WHERE id = :id
                      AND service_id = :service_id
                ");

                $deleteImage->execute([
                    ':id' => $imageId,
                    ':service_id' => $id
                ]);
            }
        }
    }

    // Tải hình ảnh mới
    if (
        isset($_FILES['images']) &&
        is_array($_FILES['images']['name'])
    ) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        foreach ($_FILES['images']['name'] as $index => $originalName) {
            $error = $_FILES['images']['error'][$index]
                ?? UPLOAD_ERR_NO_FILE;

            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ($error !== UPLOAD_ERR_OK) {
                throw new RuntimeException(
                    'Tải hình ảnh lên không thành công.'
                );
            }

            $tmp = $_FILES['images']['tmp_name'][$index] ?? '';

            $size = (int) (
                $_FILES['images']['size'][$index] ?? 0
            );

            if (!is_uploaded_file($tmp)) {
                throw new RuntimeException(
                    'Tệp tải lên không hợp lệ.'
                );
            }

            if ($size > 5 * 1024 * 1024) {
                throw new RuntimeException(
                    'Mỗi hình ảnh không được vượt quá 5 MB.'
                );
            }

            $mime = $finfo->file($tmp);

            if (!isset($allowed[$mime])) {
                throw new RuntimeException(
                    'Chỉ chấp nhận ảnh JPG, PNG và WEBP.'
                );
            }

            $filename = bin2hex(random_bytes(16))
                . '.'
                . $allowed[$mime];

            $destination = $uploadDir . '/' . $filename;

            if (!move_uploaded_file($tmp, $destination)) {
                throw new RuntimeException(
                    'Không thể lưu hình ảnh.'
                );
            }

            $relativePath = 'uploads/services/' . $filename;

            $newPaths[] = $relativePath;

            $imageInsert = $pdo->prepare("
                INSERT INTO service_images (
                    service_id,
                    image_url,
                    caption,
                    is_thumbnail,
                    sort_order
                ) VALUES (
                    :service_id,
                    :image_url,
                    :caption,
                    :is_thumbnail,
                    :sort_order
                )
            ");

            $imageInsert->execute([
                ':service_id' => $id,
                ':image_url' => $relativePath,
                ':caption' => pathinfo(
                    (string) $originalName,
                    PATHINFO_FILENAME
                ),
                ':is_thumbnail' => 0,
                ':sort_order' => count($newPaths)
            ]);
        }
    }

    // Hoàn tất giao dịch
    $pdo->commit();

    // Xóa tệp ảnh vật lý sau khi giao dịch thành công
    foreach ($removedPaths as $path) {
        $fullPath = __DIR__ . '/../../' . ltrim($path, '/');

        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }

    $_SESSION['flash'] = [
        'type' => 'success',
        'message' => 'Đã lưu thông tin cơ sở dịch vụ thành công.'
    ];

    header('Location: index.php');
    exit;

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Xóa các ảnh mới tải lên nếu lưu dữ liệu thất bại
    foreach ($newPaths as $path) {
        $fullPath = __DIR__ . '/../../' . ltrim($path, '/');

        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }

    error_log('Lỗi lưu cơ sở dịch vụ: ' . $error->getMessage());

    $_SESSION['flash'] = [
        'type' => 'danger',
        'message' => $error instanceof RuntimeException
            ? $error->getMessage()
            : 'Không thể lưu dịch vụ. Vui lòng kiểm tra dữ liệu và cấu hình database.'
    ];

    header(
        'Location: form.php' . ($id > 0 ? '?id=' . $id : '')
    );
    exit;
}
