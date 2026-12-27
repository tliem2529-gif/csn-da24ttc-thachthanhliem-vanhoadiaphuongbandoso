<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// ========================================
// 1. LẤY ID DANH MỤC
// ========================================

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

// Dữ liệu mặc định khi thêm mới
$category = [
    'name' => '',
    'slug' => '',
    'description' => '',
    'status' => 'ACTIVE'
];

// ========================================
// 2. LẤY THÔNG TIN DANH MỤC KHI SỬA
// ========================================

if ($id > 0) {
    $statement = db()->prepare("
        SELECT
            id,
            name,
            slug,
            description,
            status
        FROM service_categories
        WHERE id = :id
        LIMIT 1
    ");

    $statement->execute([
        ':id' => $id
    ]);

    $result = $statement->fetch(PDO::FETCH_ASSOC);

    // Không tìm thấy danh mục thì quay lại danh sách
    if (!$result) {
        header('Location: index.php');
        exit;
    }

    $category = $result;
}

// Chuẩn hóa trạng thái
$category['status'] = strtoupper(trim($category['status']));

// ========================================
// 3. THIẾT LẬP GIAO DIỆN
// ========================================

$adminTitle = $id > 0
    ? 'Sửa danh mục'
    : 'Thêm danh mục';

require __DIR__ . '/../header.php';
?>

<!-- TIÊU ĐỀ -->
<div class="mb-4">

    <a href="index.php" class="small text-secondary text-decoration-none">
        ← Danh mục
    </a>

    <h1 class="page-title mt-2">
        <?= $id > 0 ? 'Sửa danh mục' : 'Thêm danh mục' ?>
    </h1>

    <p class="text-secondary">
        Nhập thông tin danh mục dịch vụ.
    </p>

</div>

<!-- FORM DANH MỤC -->
<form
    class="admin-card"
    method="post"
    action="save.php"
>

    <input
        type="hidden"
        name="csrf_token"
        value="<?= e(csrf_token()) ?>"
    >

    <input
        type="hidden"
        name="id"
        value="<?= (int) $id ?>"
    >

    <div class="row g-3">

        <!-- TÊN DANH MỤC -->
        <div class="col-md-6">

            <label class="form-label">
                Tên danh mục <span class="text-danger">*</span>
            </label>

            <input
                type="text"
                class="form-control"
                name="name"
                value="<?= e($category['name']) ?>"
                maxlength="120"
                placeholder="Ví dụ: Du Lịch"
                required
            >

        </div>

        <!-- SLUG -->
        <div class="col-md-6">

            <label class="form-label">
                Slug <span class="text-danger">*</span>
            </label>

            <input
                type="text"
                class="form-control"
                name="slug"
                value="<?= e($category['slug']) ?>"
                maxlength="140"
                placeholder="Ví dụ: du-lich"
                required
            >

            <div class="form-text">
                Slug dùng để tạo đường dẫn thân thiện cho danh mục.
            </div>

        </div>

        <!-- MÔ TẢ -->
        <div class="col-12">

            <label class="form-label">
                Mô tả
            </label>

            <textarea
                class="form-control"
                name="description"
                rows="4"
                placeholder="Nhập mô tả cho danh mục dịch vụ..."
            ><?= e($category['description'] ?? '') ?></textarea>

        </div>

        <!-- TRẠNG THÁI -->
        <div class="col-md-5">

            <label class="form-label">
                Trạng thái
            </label>

            <select
                class="form-select"
                name="status"
            >

                <option
                    value="ACTIVE"
                    <?= $category['status'] === 'ACTIVE'
                        ? 'selected'
                        : '' ?>
                >
                    Kích hoạt
                </option>

                <option
                    value="INACTIVE"
                    <?= $category['status'] === 'INACTIVE'
                        ? 'selected'
                        : '' ?>
                >
                    Khóa
                </option>

            </select>

        </div>

        <!-- NÚT THAO TÁC -->
        <div class="col-12">

            <button
                type="submit"
                class="btn btn-primary"
            >
                Lưu danh mục
            </button>

            <a
                href="index.php"
                class="btn btn-outline-secondary"
            >
                Hủy
            </a>

        </div>

    </div>

</form>

<?php require __DIR__ . '/../footer.php'; ?>
