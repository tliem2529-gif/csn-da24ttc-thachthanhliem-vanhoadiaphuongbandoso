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

// Lấy ID dịch vụ
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    $_SESSION['flash'] = [
        'type' => 'warning',
        'message' => 'ID dịch vụ không hợp lệ.'
    ];

    header('Location: index.php');
    exit;
}

$pdo = db();

try {
    $pdo->beginTransaction();

    // Kiểm tra dịch vụ có tồn tại không
    $stmt = $pdo->prepare("
        SELECT id
        FROM local_services
        WHERE id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $id]);

    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $pdo->rollBack();

        $_SESSION['flash'] = [
            'type' => 'warning',
            'message' => 'Không tìm thấy dịch vụ cần xóa.'
        ];

        header('Location: index.php');
        exit;
    }

    // Lấy danh sách hình ảnh của dịch vụ
    $imageStmt = $pdo->prepare("
        SELECT image_url
        FROM service_images
        WHERE service_id = :id
    ");
    $imageStmt->execute([':id' => $id]);

    $images = $imageStmt->fetchAll(PDO::FETCH_COLUMN);

    // Xóa dịch vụ
    // Các dữ liệu liên quan sẽ được xóa theo khóa ngoại ON DELETE CASCADE
    $deleteStmt = $pdo->prepare("
        DELETE FROM local_services
        WHERE id = :id
    ");
    $deleteStmt->execute([':id' => $id]);

    $pdo->commit();

    // Xóa các tập tin hình ảnh trên máy chủ
    foreach ($images as $imagePath) {
        $fileName = basename((string) $imagePath);

        // Chỉ cho phép xóa ảnh trong thư mục uploads/services
        $filePath = __DIR__ . '/../../uploads/services/' . $fileName;

        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    $_SESSION['flash'] = [
        'type' => 'success',
        'message' => 'Đã xóa dịch vụ và dữ liệu liên quan thành công.'
    ];

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Delete service error: ' . $e->getMessage());

    $_SESSION['flash'] = [
        'type' => 'danger',
        'message' => 'Không thể xóa dịch vụ. Vui lòng kiểm tra lại dữ liệu.'
    ];
}

// Quay về danh sách dịch vụ
header('Location: index.php');
exit;
