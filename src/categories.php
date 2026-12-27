
<?php
require_once __DIR__ . '/includes/functions.php';

/*
|--------------------------------------------------------------------------
| 1. THIẾT LẬP TRANG
|--------------------------------------------------------------------------
*/

$pageTitle = 'Danh mục dịch vụ | Trà Vinh';
$activePage = 'categories.php';

/*
|--------------------------------------------------------------------------
| 2. LẤY DANH SÁCH DANH MỤC TỪ CSDL
|--------------------------------------------------------------------------
|
| Chỉ hiển thị danh mục đang hoạt động.
| Không hiển thị:
| - Dịch vụ thiết yếu khác
| - Đặc sản địa phương
|
| Chỉ đếm các cơ sở có trạng thái PUBLISHED.
|
*/

$sql = "
    SELECT
        c.id,
        c.name,
        c.slug,
        c.description,
        COUNT(
            CASE
                WHEN s.status = 'PUBLISHED' THEN s.id
            END
        ) AS service_count
    FROM service_categories c
    LEFT JOIN local_services s
        ON s.category_id = c.id
    WHERE c.status = 'ACTIVE'
        AND c.slug NOT IN (
            'dich-vu-thiet-yeu-khac',
            'dac-san-dia-phuong'
        )
    GROUP BY
        c.id,
        c.name,
        c.slug,
        c.description
    ORDER BY
        CASE c.slug
            WHEN 'an-uong' THEN 1
            WHEN 'cua-hang-tien-ich' THEN 2
            WHEN 'giat-ui' THEN 3
            WHEN 'lam-dep' THEN 4
            WHEN 'lam-dep-cham-soc-ca-nhan' THEN 4
            WHEN 'luu-tru' THEN 5
            WHEN 'photocopy-in-an' THEN 6
            WHEN 'sua-chua' THEN 7
            WHEN 'van-chuyen' THEN 8
            ELSE 99
        END,
        c.name ASC
";

$query = db()->prepare($sql);
$query->execute();

$categories = $query->fetchAll();

/*
|--------------------------------------------------------------------------
| 3. GIAO DIỆN
|--------------------------------------------------------------------------
*/

require __DIR__ . '/includes/header.php';
?>

<!-- GIỚI THIỆU DANH MỤC -->
<section class="page-hero">
    <div class="container">

        <span class="eyebrow">
            Khám phá theo nhu cầu
        </span>

        <h1 class="page-title">
            Danh mục dịch vụ
        </h1>

        <p>
            Khám phá các nhóm dịch vụ tại Trà Vinh.
            Chọn danh mục phù hợp để xem các cơ sở
            dịch vụ đã được công bố trên bản đồ số.
        </p>

    </div>
</section>

<!-- DANH SÁCH DANH MỤC -->
<section class="container pb-5">

    <?php if (empty($categories)): ?>

        <div class="alert alert-info">
            Hiện chưa có danh mục dịch vụ nào được kích hoạt.
        </div>

    <?php else: ?>

        <div class="category-grid">

            <?php foreach ($categories as $index => $category): ?>

                <a
                    class="category-tile"
                    href="map.php?category=<?= urlencode($category['slug']) ?>"
                >

                    <span class="category-number" aria-hidden="true">
                        <?= sprintf('%02d', $index + 1) ?>
                    </span>

                    <strong>
                        <?= e($category['name']) ?>
                    </strong>

                    <p class="text-secondary small mt-2 mb-2">
                        <?= e($category['description'] ?? '') ?>
                    </p>

                    <span class="small text-success fw-semibold">
                        <?= (int) $category['service_count'] ?>
                        cơ sở dịch vụ
                    </span>

                </a>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
