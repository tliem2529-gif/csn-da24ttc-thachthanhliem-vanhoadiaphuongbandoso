<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

// Chỉ cho phép gửi yêu cầu bằng POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Phương thức không được hỗ trợ.');
}

// Kiểm tra CSRF
verify_csrf();

// Lấy dữ liệu
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$status = strtoupper(trim((string) ($_POST['status'] ?? '')));

// Kiểm tra ID
if (!$id || $id <= 0) {
    $_SESSION['flash'] = [
        'type' => 'warning',
        'message' => 'ID dịch vụ không hợp lệ.'
    ];

    header('Location: index.php');
    exit;
}

// Kiểm tra trạng thái
$allowedStatuses = ['DRAFT', 'PUBLISHED', 'INACTIVE'];

if (!in_array($status, $allowedStatuses, true)) {
    http_response_code(400);
    exit('Trạng thái không hợp lệ.');
}

$pdo = db();

// Lấy thông tin dịch vụ và trạng thái danh mục
$query = $pdo->prepare("
    SELECT
        s.*,
        c.status AS category_status
    FROM local_services s
    INNER JOIN service_categories c
        ON c.id = s.category_id
    WHERE s.id = :id
    LIMIT 1
");

$query->execute([':id' => $id]);
$service = $query->fetch(PDO::FETCH_ASSOC);

// Kiểm tra dịch vụ
if (!$service) {
    $_SESSION['flash'] = [
        'type' => 'warning',
        'message' => 'Không tìm thấy dịch vụ.'
    ];

    header('Location: index.php');
    exit;
}

// Kiểm tra điều kiện trước khi xuất bản
if ($status === 'PUBLISHED') {
    $latitude = (float) $service['latitude'];
    $longitude = (float) $service['longitude'];

    $hasValidCoordinates =
        $service['latitude'] !== null &&
        $service['longitude'] !== null &&
        $latitude >= -90 &&
        $latitude <= 90 &&
        $longitude >= -180 &&
        $longitude <= 180;

    $hasRequiredInformation =
        trim((string) $service['name']) !== '' &&
        trim((string) $service['summary']) !== '' &&
        trim((string) $service['address']) !== '';

    $categoryIsActive = $service['category_status'] === 'ACTIVE';

    $areaIsActive = true;

    if ($service['area_id'] !== null) {
        $areaQuery = $pdo->prepare("
            SELECT status
            FROM areas
            WHERE id = :area_id
            LIMIT 1
        ");

        $areaQuery->execute([
            ':area_id' => $service['area_id']
        ]);

        $areaStatus = $areaQuery->fetchColumn();
        $areaIsActive = ($areaStatus === 'ACTIVE');
    }

    if (
        !$categoryIsActive ||
        !$areaIsActive ||
        !$hasRequiredInformation ||
        !$hasValidCoordinates
    ) {
        $_SESSION['flash'] = [
            'type' => 'danger',
            'message' => 'Không thể xuất bản: dịch vụ cần có tên, mô tả ngắn, địa chỉ, tọa độ hợp lệ và danh mục/khu vực đang hoạt động.'
        ];

        header('Location: form.php?id=' . $id);
        exit;
    }
}

// Cập nhật trạng thái
$update = $pdo->prepare("
    UPDATE local_services
    SET
        status = :status,
        published_at = CASE
            WHEN :status_check = 'PUBLISHED'
                THEN COALESCE(published_at, CURRENT_TIMESTAMP)
            WHEN :status_check_2 = 'DRAFT'
                THEN NULL
            ELSE published_at
        END,
        updated_at = CURRENT_TIMESTAMP
    WHERE id = :id
");

$update->execute([
    ':status' => $status,
    ':status_check' => $status,
    ':status_check_2' => $status,
    ':id' => $id
]);

$_SESSION['flash'] = [
    'type' => 'success',
    'message' => 'Đã cập nhật trạng thái dịch vụ thành công.'
];

header('Location: index.php');
exit;
