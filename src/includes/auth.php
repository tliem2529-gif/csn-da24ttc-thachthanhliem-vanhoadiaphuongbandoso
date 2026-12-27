
<?php

require_once __DIR__ . '/functions.php';

// Khởi tạo session
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Kiểm tra đăng nhập
if (empty($_SESSION['user_id'])) {
    header('Location: /local-service-map/admin/login.php');
    exit;
}

// Lấy ID người dùng
$userId = (int) $_SESSION['user_id'];

// Kiểm tra tài khoản có quyền ADMIN và đang hoạt động
$sql = "
    SELECT COUNT(*)
    FROM users u
    INNER JOIN user_roles ur
        ON ur.user_id = u.id
    INNER JOIN roles r
        ON r.id = ur.role_id
    WHERE u.id = :user_id
      AND u.status = 'ACTIVE'
      AND r.role_code = 'ADMIN'
";

$stmt = db()->prepare($sql);

$stmt->execute([
    ':user_id' => $userId
]);

$isAdmin = (int) $stmt->fetchColumn();

// Nếu không phải ADMIN
if ($isAdmin !== 1) {
    http_response_code(403);
    exit('Bạn không có quyền truy cập trang này.');
}

// Chuẩn hóa quyền trong session
$_SESSION['role'] = 'admin';
