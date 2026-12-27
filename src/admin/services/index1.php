<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// ========================================
// 1. NHẬN DỮ LIỆU TÌM KIẾM VÀ LỌC
// ========================================

$search = trim((string) ($_GET['q'] ?? ''));
$status = strtoupper(trim((string) ($_GET['status'] ?? '')));
$categoryId = (int) ($_GET['category'] ?? 0);

// ========================================
// 2. LẤY DANH SÁCH DANH MỤC ĐANG HOẠT ĐỘNG
// ========================================

$categoryQuery = db()->query("
    SELECT id, name
    FROM service_categories
    WHERE LOWER(TRIM(status)) = 'active'
    ORDER BY name ASC
");

$categories = $categoryQuery->fetchAll(PDO::FETCH_ASSOC);
$activeCategoryCount = count($categories);

// ========================================
// 3. TRUY VẤN CƠ SỞ DỊCH VỤ
// ========================================

$sql = "
    SELECT
        s.*,
        c.name AS category_name,
        a.area_name
    FROM local_services s
    INNER JOIN service_categories c
        ON c.id = s.category_id
    LEFT JOIN areas a
        ON a.id = s.area_id
    WHERE 1 = 1
";

$params = [];

// Tìm kiếm tên, địa chỉ, khu vực
if ($search !== '') {
    $sql .= "
        AND (
            s.name LIKE :name
            OR s.address LIKE :address
            OR a.area_name LIKE :area
        )
    ";

    $keyword = '%' . $search . '%';

    $params[':name'] = $keyword;
    $params[':address'] = $keyword;
    $params[':area'] = $keyword;
}

// Lọc danh mục
if ($categoryId > 0) {
    $sql .= " AND s.category_id = :category_id";
    $params[':category_id'] = $categoryId;
}

// Lọc trạng thái cơ sở dịch vụ
$statuses = ['DRAFT', 'PUBLISHED', 'INACTIVE'];

if (in_array($status, $statuses, true)) {
    $sql .= " AND s.status = :status";
    $params[':status'] = $status;
}

// Sắp xếp mới nhất trước
$sql .= " ORDER BY s.id DESC";

$query = db()->prepare($sql);
$query->execute($params);

$services = $query->fetchAll(PDO::FETCH_ASSOC);

// ========================================
// 4. THỐNG KÊ CƠ SỞ DỊCH VỤ
// ========================================

$statisticsQuery = db()->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'PUBLISHED') AS published,
        SUM(status = 'DRAFT') AS draft,
        SUM(status = 'INACTIVE') AS inactive
    FROM local_services
");

$statistics = $statisticsQuery->fetch(PDO::FETCH_ASSOC);

// ========================================
// 5. THIẾT LẬP GIAO DIỆN
// ========================================

$adminTitle = 'Quản lý cơ sở dịch vụ';

require __DIR__ . '/../header.php';

$statusLabels = [
    'DRAFT' => 'Bản nháp',
    'PUBLISHED' => 'Đã xuất bản',
    'INACTIVE' => 'Ngừng hoạt động'
];

$statusColors = [
    'DRAFT' => 'warning',
    'PUBLISHED' => 'success',
    'INACTIVE' => 'secondary'
];

?>

<!-- TIÊU ĐỀ -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <span class="eyebrow">Quản lý nội dung</span>
        <h1 class="page-title">Cơ sở dịch vụ</h1>
        <p class="text-secondary mb-0">
            Quản lý các cơ sở thuộc <?= (int) $activeCategoryCount ?> nhóm dịch vụ tại Trà Vinh.
        </p>
    </div>

    <a href="form.php" class="btn btn-primary">
        + Thêm cơ sở dịch vụ
    </a>
</div>

<!-- THỐNG KÊ -->
<div class="row g-3 mb-4">

    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">Tổng cơ sở</div>
                <h3 class="mb-0">
                    <?= (int) ($statistics['total'] ?? 0) ?>
                </h3>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">Đã xuất bản</div>
                <h3 class="text-success mb-0">
                    <?= (int) ($statistics['published'] ?? 0) ?>
                </h3>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">Bản nháp</div>
                <h3 class="text-warning mb-0">
                    <?= (int) ($statistics['draft'] ?? 0) ?>
                </h3>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">Ngừng hoạt động</div>
                <h3 class="text-secondary mb-0">
                    <?= (int) ($statistics['inactive'] ?? 0) ?>
                </h3>
            </div>
        </div>
    </div>

</div>

<!-- TÌM KIẾM VÀ LỌC -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">

        <form method="get" class="row g-3">

            <div class="col-md-4">
                <label class="form-label">Tìm kiếm</label>
                <input
                    type="text"
                    name="q"
                    class="form-control"
                    value="<?= e($search) ?>"
                    placeholder="Tên cơ sở, địa chỉ, khu vực..."
                >
            </div>

            <div class="col-md-3">
                <label class="form-label">Nhóm dịch vụ</label>
                <select name="category" class="form-select">
                    <option value="0">Tất cả nhóm dịch vụ</option>

                    <?php foreach ($categories as $category): ?>
                        <option
                            value="<?= (int) $category['id'] ?>"
                            <?= $categoryId === (int) $category['id']
                                ? 'selected'
                                : '' ?>
                        >
                            <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">Trạng thái</label>
                <select name="status" class="form-select">
                    <option value="">Mọi trạng thái</option>

                    <?php foreach ($statusLabels as $key => $label): ?>
                        <option
                            value="<?= e($key) ?>"
                            <?= $status === $key ? 'selected' : '' ?>
                        >
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-success w-100">
                    Lọc
                </button>

                <a href="index.php" class="btn btn-outline-secondary">
                    Xóa
                </a>
            </div>

        </form>

    </div>
</div>

<!-- DANH SÁCH CƠ SỞ -->
<div class="card border-0 shadow-sm">

    <div class="card-body">

        <div class="d-flex justify-content-between mb-3">
            <h5 class="mb-0">Danh sách cơ sở dịch vụ</h5>

            <span class="text-secondary small">
                <?= count($services) ?> kết quả
            </span>
        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>Mã cơ sở</th>
                        <th style="min-width: 220px;">Tên cơ sở</th>
                        <th>Nhóm dịch vụ</th>
                        <th>Khu vực</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($services as $service): ?>

                        <?php
                        $currentStatus = $service['status'];

                        $statusLabel = $statusLabels[$currentStatus]
                            ?? $currentStatus;

                        $statusColor = $statusColors[$currentStatus]
                            ?? 'secondary';
                        ?>

                        <tr>

                            <td class="text-nowrap">
                                <span class="badge text-bg-light border">
                                    DV-<?= str_pad((string) $service['id'], 5, '0', STR_PAD_LEFT) ?>
                                </span>
                            </td>

                            <td>
                                <strong>
                                    <?= e($service['name']) ?>
                                </strong>

                                <div class="small text-secondary">
                                    <?= e($service['address'] ?? '') ?>
                                </div>
                            </td>

                            <td>
                                <?= e($service['category_name']) ?>
                            </td>

                            <td>
                                <?= e($service['area_name'] ?? 'Chưa xác định') ?>
                            </td>

                            <td>
                                <span class="badge text-bg-<?= e($statusColor) ?>">
                                    <?= e($statusLabel) ?>
                                </span>
                            </td>

                            <td class="text-end text-nowrap">

                                <a
                                    href="form.php?id=<?= (int) $service['id'] ?>"
                                    class="btn btn-sm btn-outline-primary"
                                >
                                    Sửa
                                </a>

                                <form
                                    method="post"
                                    action="status.php"
                                    class="d-inline"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e(csrf_token()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $service['id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="status"
                                        value="<?= $currentStatus === 'PUBLISHED'
                                            ? 'INACTIVE'
                                            : 'PUBLISHED' ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-outline-success"
                                    >
                                        <?= $currentStatus === 'PUBLISHED'
                                            ? 'Ngừng'
                                            : 'Xuất bản' ?>
                                    </button>

                                </form>

                                <form
                                    method="post"
                                    action="delete.php"
                                    class="d-inline"
                                    onsubmit="return confirm('Bạn có chắc chắn muốn xóa cơ sở dịch vụ này?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e(csrf_token()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $service['id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-outline-danger"
                                    >
                                        Xóa
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($services)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="text-secondary">
                                    Chưa có cơ sở dịch vụ phù hợp.
                                </div>

                                <a href="form.php" class="btn btn-primary btn-sm mt-3">
                                    + Thêm cơ sở đầu tiên
                                </a>
                            </td>
                        </tr>
                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php require __DIR__ . '/../footer.php'; ?>
