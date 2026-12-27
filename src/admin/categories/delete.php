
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
    SELECT id, name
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
        'type' => 'warning',
        'message' => 'Danh mục không tồn tại hoặc đã được xóa.'
    ];

    header('Location: index.php');
    exit;
}

// ========================================
// 5. KIỂM TRA CƠ SỞ DỊCH VỤ LIÊN KẾT
// ========================================

$countQuery = db()->prepare("
    SELECT COUNT(*)
    FROM local_services
    WHERE category_id = :category_id
");

$countQuery->execute([
    ':category_id' => $id
]);

$serviceCount = (int) $countQuery->fetchColumn();

if ($serviceCount > 0) {

    $_SESSION['flash'] = [
        'type' => 'warning',
        'message' => 'Không thể xóa danh mục "' .
            $category['name'] .
            '" vì đang có ' .
            $serviceCount .
            ' cơ sở dịch vụ liên kết. Hãy chuyển các cơ sở sang danh mục khác trước khi xóa.'
    ];

    header('Location: index.php');
    exit;
}

// ========================================
// 6. XÓA DANH MỤC
// ========================================

try {

    $delete = db()->prepare("
        DELETE FROM service_categories
        WHERE id = :id
        AND NOT EXISTS (
            SELECT 1
            FROM local_services
            WHERE category_id = :category_id
        )
    ");

    $delete->execute([
        ':id' => $id,
        ':category_id' => $id
    ]);

    if ($delete->rowCount() > 0) {

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Đã xóa danh mục "' .
                $category['name'] .
                '" thành công.'
        ];

    } else {

        $_SESSION['flash'] = [
            'type' => 'warning',
            'message' => 'Không thể xóa danh mục vì dữ liệu đã thay đổi hoặc danh mục đang được sử dụng.'
        ];
    }

} catch (PDOException $exception) {

    error_log(
        'Category delete error: ' . $exception->getMessage()
    );

    $_SESSION['flash'] = [
        'type' => 'danger',
        'message' => 'Không thể xóa danh mục. Có thể danh mục đang được liên kết với dữ liệu khác trong hệ thống.'
    ];
}

// ========================================
// 7. QUAY VỀ DANH SÁCH
// ========================================

header('Location: index.php');
exit;
