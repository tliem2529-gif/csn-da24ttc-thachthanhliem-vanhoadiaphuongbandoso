
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// ========================================
// 1. KIỂM TRA PHƯƠNG THỨC GỬI
// ========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Phương thức không được hỗ trợ.');
}

// ========================================
// 2. KIỂM TRA CSRF
// ========================================

verify_csrf();

// ========================================
// 3. LẤY ID DANH MỤC
// ========================================

$id = filter_input(
    INPUT_POST,
    'id',
    FILTER_VALIDATE_INT
) ?: 0;

if ($id <= 0) {
    $_SESSION['flash'] = [
        'type' => 'danger',
        'message' => 'ID danh mục không hợp lệ.'
    ];

    header('Location: index.php');
    exit;
}

// ========================================
// 4. KIỂM TRA DANH MỤC TỒN TẠI
// ========================================

$check = db()->prepare("
    SELECT id, name, status
    FROM service_categories
    WHERE id = :id
    LIMIT 1
");

$check->execute([
    ':id' => $id
]);

$category = $check->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    $_SESSION['flash'] = [
        'type' => 'danger',
        'message' => 'Danh mục không tồn tại.'
    ];

    header('Location: index.php');
    exit;
}

// ========================================
// 5. CHUYỂN ĐỔI TRẠNG THÁI
// ========================================

$currentStatus = strtoupper(
    trim((string) $category['status'])
);

if ($currentStatus === 'ACTIVE') {

    $newStatus = 'INACTIVE';
    $message = 'Đã khóa danh mục "' . $category['name'] . '".';

} else {

    $newStatus = 'ACTIVE';
    $message = 'Đã kích hoạt danh mục "' . $category['name'] . '".';
}

// ========================================
// 6. CẬP NHẬT DATABASE
// ========================================

try {

    $update = db()->prepare("
        UPDATE service_categories
        SET status = :status
        WHERE id = :id
    ");

    $update->execute([
        ':status' => $newStatus,
        ':id' => $id
    ]);

    $_SESSION['flash'] = [
        'type' => 'success',
        'message' => $message
    ];

} catch (PDOException $exception) {

    error_log(
        'Category toggle error: ' . $exception->getMessage()
    );

    $_SESSION['flash'] = [
        'type' => 'danger',
        'message' => 'Không thể cập nhật trạng thái danh mục.'
    ];
}

// ========================================
// 7. QUAY VỀ DANH SÁCH
// ========================================

header('Location: index.php');
exit;
