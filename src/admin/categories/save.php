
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
// 3. NHẬN DỮ LIỆU FORM
// ========================================

$id = filter_input(
    INPUT_POST,
    'id',
    FILTER_VALIDATE_INT
) ?: 0;

$name = trim((string) ($_POST['name'] ?? ''));

$slugInput = trim((string) ($_POST['slug'] ?? ''));

$slug = slugify(
    $slugInput !== '' ? $slugInput : $name
);

$description = trim(
    (string) ($_POST['description'] ?? '')
);

$statusInput = strtoupper(
    trim((string) ($_POST['status'] ?? 'ACTIVE'))
);

$status = in_array(
    $statusInput,
    ['ACTIVE', 'INACTIVE'],
    true
) ? $statusInput : 'INACTIVE';

// ========================================
// 4. KIỂM TRA DỮ LIỆU
// ========================================

if (
    $name === ''
    || mb_strlen($name, 'UTF-8') > 120
) {
    $_SESSION['flash'] = [
        'type' => 'danger',
        'message' => 'Tên danh mục không hợp lệ.'
    ];

    header(
        'Location: form.php' . ($id > 0 ? '?id=' . $id : '')
    );
    exit;
}

if (
    $slug === ''
    || mb_strlen($slug, 'UTF-8') > 140
) {
    $_SESSION['flash'] = [
        'type' => 'danger',
        'message' => 'Slug danh mục không hợp lệ.'
    ];

    header(
        'Location: form.php' . ($id > 0 ? '?id=' . $id : '')
    );
    exit;
}

// ========================================
// 5. KIỂM TRA DANH MỤC KHI CẬP NHẬT
// ========================================

if ($id > 0) {

    $findCategory = db()->prepare("
        SELECT id
        FROM service_categories
        WHERE id = :id
        LIMIT 1
    ");

    $findCategory->execute([
        ':id' => $id
    ]);

    if (!$findCategory->fetch(PDO::FETCH_ASSOC)) {

        $_SESSION['flash'] = [
            'type' => 'danger',
            'message' => 'Danh mục cần cập nhật không tồn tại.'
        ];

        header('Location: index.php');
        exit;
    }
}

// ========================================
// 6. KIỂM TRA TÊN VÀ SLUG TRÙNG
// ========================================

$check = db()->prepare("
    SELECT id
    FROM service_categories
    WHERE (name = :name OR slug = :slug)
      AND id <> :id
    LIMIT 1
");

$check->execute([
    ':name' => $name,
    ':slug' => $slug,
    ':id' => $id
]);

if ($check->fetch(PDO::FETCH_ASSOC)) {

    $_SESSION['flash'] = [
        'type' => 'danger',
        'message' => 'Tên hoặc slug danh mục đã được sử dụng.'
    ];

    header(
        'Location: form.php' . ($id > 0 ? '?id=' . $id : '')
    );
    exit;
}

// ========================================
// 7. THÊM MỚI HOẶC CẬP NHẬT DANH MỤC
// ========================================

try {

    if ($id > 0) {

        // CẬP NHẬT DANH MỤC

        $query = db()->prepare("
            UPDATE service_categories
            SET
                name = :name,
                slug = :slug,
                description = :description,
                status = :status
            WHERE id = :id
        ");

        $query->execute([
            ':name' => $name,
            ':slug' => $slug,
            ':description' => $description,
            ':status' => $status,
            ':id' => $id
        ]);

        $message = 'Đã cập nhật danh mục thành công.';

    } else {

        // THÊM DANH MỤC MỚI

        $query = db()->prepare("
            INSERT INTO service_categories (
                name,
                slug,
                description,
                status
            )
            VALUES (
                :name,
                :slug,
                :description,
                :status
            )
        ");

        $query->execute([
            ':name' => $name,
            ':slug' => $slug,
            ':description' => $description,
            ':status' => $status
        ]);

        $message = 'Đã thêm danh mục mới thành công.';
    }

    $_SESSION['flash'] = [
        'type' => 'success',
        'message' => $message
    ];

    header('Location: index.php');
    exit;

} catch (PDOException $exception) {

    error_log(
        'Category save error: ' . $exception->getMessage()
    );

    $_SESSION['flash'] = [
        'type' => 'danger',
        'message' => 'Không thể lưu danh mục. Vui lòng kiểm tra dữ liệu và thử lại.'
    ];

    header(
        'Location: form.php' . ($id > 0 ? '?id=' . $id : '')
    );
    exit;
}
