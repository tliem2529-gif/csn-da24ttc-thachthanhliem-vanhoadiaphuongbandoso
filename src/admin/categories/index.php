<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// ========================================
// 1. NHẬN DỮ LIỆU TÌM KIẾM
// ========================================

$search = trim((string) ($_GET['q'] ?? ''));

// ========================================
// 2. TRUY VẤN DANH SÁCH DANH MỤC
// ========================================

$sql = "
    SELECT
        c.id,
        c.name,
        c.slug,
        c.description,
        c.status,
        COUNT(s.id) AS service_count
    FROM service_categories c
    LEFT JOIN local_services s
        ON s.category_id = c.id
";

$params = [];

if ($search !== '') {
    $sql .= "
        WHERE
            c.name LIKE :name
            OR c.slug LIKE :slug
    ";

    $keyword = '%' . $search . '%';

    $params[':name'] = $keyword;
    $params[':slug'] = $keyword;
}

$sql .= "
    GROUP BY
        c.id,
        c.name,
        c.slug,
        c.description,
        c.status
    ORDER BY c.name ASC
";

$statement = db()->prepare($sql);
$statement->execute($params);

$categories = $statement->fetchAll(PDO::FETCH_ASSOC);

// ========================================
// 3. THỐNG KÊ DANH MỤC
// ========================================

$totalCategories = count($categories);

$activeCategories = 0;
$inactiveCategories = 0;

foreach ($categories as $category) {
    $currentStatus = strtoupper(trim($category['status']));

    if ($currentStatus === 'ACTIVE') {
        $activeCategories++;
    } else {
        $inactiveCategories++;
    }
}

// ========================================
// 4. THIẾT LẬP GIAO DIỆN
// ========================================

$adminTitle = 'Quản lý danh mục';

require __DIR__ . '/../header.php';

?>

<!-- TIÊU ĐỀ -->
<div class="d-flex justify-content-between align-items-center mb-4">

    <div>
        <span class="eyebrow">Nội dung</span>

        <h1 class="page-title">
            Danh mục
        </h1>

        <p class="text-secondary mb-0">
            Quản lý các nhóm dịch vụ trên hệ thống.
        </p>
    </div>

    <a
        class="btn btn-primary"
        href="form.php"
    >
        + Thêm danh mục
    </a>

</div>

<!-- THỐNG KÊ -->
<div class="row g-3 mb-4">

    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">
                    Tổng danh mục
                </div>

                <h3 class="mb-0">
                    <?= (int) $totalCategories ?>
                </h3>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">
                    Đang kích hoạt
                </div>

                <h3 class="text-success mb-0">
                    <?= (int) $activeCategories ?>
                </h3>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">
                    Đang khóa
                </div>

                <h3 class="text-secondary mb-0">
                    <?= (int) $inactiveCategories ?>
                </h3>
            </div>
        </div>
    </div>

</div>

<!-- TÌM KIẾM -->
<form
    class="d-flex gap-2 mb-3"
    method="get"
>

    <input
        type="text"
        class="form-control"
        name="q"
        value="<?= e($search) ?>"
        placeholder="Tìm tên hoặc slug..."
    >

    <button
        type="submit"
        class="btn btn-outline-success"
    >
        Tìm
    </button>

    <a
        class="btn btn-outline-secondary"
        href="index.php"
    >
        Xóa
    </a>

</form>

<!-- DANH SÁCH DANH MỤC -->
<div class="table-responsive bg-white border rounded">

    <table class="table align-middle mb-0">

        <thead class="table-light">

            <tr>
                <th>Tên</th>
                <th>Slug</th>
                <th>Số dịch vụ</th>
                <th>Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>

        </thead>

        <tbody>

            <?php foreach ($categories as $category): ?>

                <?php
                $currentStatus = strtoupper(
                    trim($category['status'])
                );

                $isActive = ($currentStatus === 'ACTIVE');

                $statusLabel = $isActive
                    ? 'Đang kích hoạt'
                    : 'Đã khóa';

                $statusColor = $isActive
                    ? 'success'
                    : 'secondary';
                ?>

                <tr>

                    <!-- TÊN DANH MỤC -->
                    <td>

                        <strong>
                            <?= e($category['name']) ?>
                        </strong>

                        <div class="small text-secondary">
                            <?= e($category['description'] ?? '') ?>
                        </div>

                    </td>

                    <!-- SLUG -->
                    <td>
                        <?= e($category['slug']) ?>
                    </td>

                    <!-- SỐ DỊCH VỤ -->
                    <td>
                        <?= (int) $category['service_count'] ?>
                    </td>

                    <!-- TRẠNG THÁI -->
                    <td>

                        <span class="badge text-bg-<?= $statusColor ?>">
                            <?= e($statusLabel) ?>
                        </span>

                    </td>

                    <!-- THAO TÁC -->
                    <td class="text-end text-nowrap">

                        <a
                            class="btn btn-sm btn-outline-primary"
                            href="form.php?id=<?= (int) $category['id'] ?>"
                        >
                            Sửa
                        </a>

                        <!-- KHÓA / KÍCH HOẠT -->
                        <form
                            class="d-inline"
                            method="post"
                            action="toggle.php"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(csrf_token()) ?>"
                            >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int) $category['id'] ?>"
                            >

                            <button
                                class="btn btn-sm btn-outline-warning"
                                type="submit"
                            >
                                <?= $isActive ? 'Khóa' : 'Kích hoạt' ?>
                            </button>

                        </form>

                        <!-- XÓA DANH MỤC KHI CHƯA CÓ DỊCH VỤ -->
                        <?php if ((int) $category['service_count'] === 0): ?>

                            <form
                                class="d-inline"
                                method="post"
                                action="delete.php"
                                onsubmit="return confirm('Bạn có chắc chắn muốn xóa danh mục này?');"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e(csrf_token()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $category['id'] ?>"
                                >

                                <button
                                    class="btn btn-sm btn-outline-danger"
                                    type="submit"
                                >
                                    Xóa
                                </button>

                            </form>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

            <?php if (empty($categories)): ?>

                <tr>
                    <td
                        colspan="5"
                        class="text-center text-secondary py-5"
                    >
                        Không tìm thấy danh mục.

                        <div class="mt-3">
                            <a
                                href="form.php"
                                class="btn btn-primary btn-sm"
                            >
                                + Thêm danh mục
                            </a>
                        </div>
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>

<?php require __DIR__ . '/../footer.php'; ?>
