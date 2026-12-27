<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

// Lấy ID cơ sở dịch vụ
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

// Dữ liệu mặc định
$service = [
    'category_id' => '',
    'area_id' => '',
    'name' => '',
    'summary' => '',
    'phone' => '',
    'address' => '',
    'latitude' => '9.9347000',
    'longitude' => '106.3453000',
    'status' => 'DRAFT'
];

$images = [];

// Nếu là chức năng chỉnh sửa
if ($id > 0) {
    $query = db()->prepare("
        SELECT *
        FROM local_services
        WHERE id = :id
        LIMIT 1
    ");

    $query->execute([':id' => $id]);

    $result = $query->fetch(PDO::FETCH_ASSOC);

    if (!$result) {
        http_response_code(404);
        exit('Không tìm thấy cơ sở dịch vụ.');
    }

    $service = array_merge($service, $result);

    // Lấy danh sách hình ảnh
    $query = db()->prepare("
        SELECT *
        FROM service_images
        WHERE service_id = :id
        ORDER BY sort_order ASC, id ASC
    ");

    $query->execute([':id' => $id]);
    $images = $query->fetchAll(PDO::FETCH_ASSOC);

    // Lấy số điện thoại chính của cơ sở (nếu có)
    $phoneQuery = db()->prepare("
        SELECT contact_value
        FROM service_contacts
        WHERE service_id = :id
          AND LOWER(contact_type) = 'phone'
        ORDER BY is_primary DESC, sort_order ASC, id ASC
        LIMIT 1
    ");
    $phoneQuery->execute([':id' => $id]);
    $service['phone'] = (string) ($phoneQuery->fetchColumn() ?: '');
}

// Lấy danh sách danh mục
$categoryQuery = db()->query("
    SELECT id, name, status
    FROM service_categories
    ORDER BY name ASC
");

$categoryRows = $categoryQuery->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách khu vực
$areaQuery = db()->query("
    SELECT id, area_name, area_type, status
    FROM areas
    ORDER BY area_name ASC
");

$areaRows = $areaQuery->fetchAll(PDO::FETCH_ASSOC);

// Tiêu đề trang
$adminTitle = $id > 0 ? 'Sửa dịch vụ' : 'Thêm dịch vụ';

require __DIR__ . '/../header.php';
?>

<div class="mb-4">

    <a href="index.php" class="small text-secondary">
        ← Quản lý dịch vụ
    </a>

    <h1 class="page-title mt-2">
        <?= $id > 0 ? 'Sửa dịch vụ' : 'Thêm dịch vụ' ?>
    </h1>

</div>

<form
    class="admin-card"
    method="post"
    action="save.php"
    enctype="multipart/form-data"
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

        <!-- Tên cơ sở dịch vụ -->
        <div class="col-md-8">

            <label class="form-label">
                Tên cơ sở dịch vụ *
            </label>

            <input
                class="form-control"
                type="text"
                name="name"
                value="<?= e($service['name']) ?>"
                maxlength="180"
                required
            >

        </div>

        <!-- Danh mục -->
        <div class="col-md-4">

            <label class="form-label">
                Danh mục *
            </label>

            <select
                class="form-select"
                name="category_id"
                required
            >

                <option value="">
                    Chọn danh mục
                </option>

                <?php foreach ($categoryRows as $category): ?>

                    <option
                        value="<?= (int) $category['id'] ?>"
                        <?= (int) $service['category_id'] === (int) $category['id']
                            ? 'selected'
                            : '' ?>
                    >
                        <?= e($category['name']) ?>

                        <?= $category['status'] === 'INACTIVE'
                            ? ' (Đang khóa)'
                            : '' ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <!-- Mô tả ngắn -->
        <div class="col-md-8">

            <label class="form-label">
                Mô tả ngắn
            </label>

            <input
                class="form-control"
                type="text"
                name="summary"
                value="<?= e($service['summary'] ?? '') ?>"
                maxlength="255"
            >

        </div>

        <!-- Trạng thái -->
        <div class="col-md-4">

            <label class="form-label">
                Trạng thái
            </label>

            <select class="form-select" name="status">

                <option
                    value="DRAFT"
                    <?= $service['status'] === 'DRAFT' ? 'selected' : '' ?>
                >
                    Bản nháp
                </option>

                <option
                    value="PUBLISHED"
                    <?= $service['status'] === 'PUBLISHED' ? 'selected' : '' ?>
                >
                    Xuất bản
                </option>

                <option
                    value="INACTIVE"
                    <?= $service['status'] === 'INACTIVE' ? 'selected' : '' ?>
                >
                    Ngừng hoạt động
                </option>

            </select>

        </div>

        <!-- Địa chỉ -->
        <div class="col-md-8">

            <label class="form-label">
                Địa chỉ *
            </label>

            <input
                class="form-control"
                type="text"
                name="address"
                value="<?= e($service['address'] ?? '') ?>"
                maxlength="255"
                required
            >

        </div>

        <!-- Số điện thoại liên hệ -->
        <div class="col-md-4">
            <label class="form-label">Số điện thoại liên hệ</label>
            <input
                class="form-control"
                type="tel"
                name="phone"
                value="<?= e($service['phone'] ?? '') ?>"
                maxlength="255"
                placeholder="Ví dụ: 0294xxxxxx hoặc 09xxxxxxxx"
            >
        </div>

        <!-- Khu vực -->
        <div class="col-md-4">

            <label class="form-label">
                Khu vực
            </label>

            <select class="form-select" name="area_id">

                <option value="">
                    Chọn khu vực
                </option>

                <?php foreach ($areaRows as $area): ?>

                    <option
                        value="<?= (int) $area['id'] ?>"
                        <?= (int) ($service['area_id'] ?? 0) === (int) $area['id']
                            ? 'selected'
                            : '' ?>
                    >
                        <?= e($area['area_name']) ?>

                        <?= $area['status'] === 'INACTIVE'
                            ? ' (Ngừng hoạt động)'
                            : '' ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <!-- Vĩ độ -->
        <div class="col-md-3">

            <label class="form-label">
                Latitude *
            </label>

            <input
                class="form-control"
                type="number"
                step="any"
                min="-90"
                max="90"
                name="latitude"
                value="<?= e((string) $service['latitude']) ?>"
                required
            >

        </div>

        <!-- Kinh độ -->
        <div class="col-md-3">

            <label class="form-label">
                Longitude *
            </label>

            <input
                class="form-control"
                type="number"
                step="any"
                min="-180"
                max="180"
                name="longitude"
                value="<?= e((string) $service['longitude']) ?>"
                required
            >

        </div>

        <!-- Bản đồ -->
        <div class="col-12">

            <label class="form-label">
                Chọn vị trí trên bản đồ
            </label>

            <div
                class="map-canvas"
                style="height: 330px"
                data-location-picker
            ></div>

            <div class="form-text">
                Nhấn vào bản đồ hoặc kéo Marker để chọn vị trí.
                Tọa độ sẽ được cập nhật vào hai ô Latitude và Longitude.
            </div>

        </div>

        <!-- Hình ảnh -->
        <div class="col-12">

            <label class="form-label">
                Hình ảnh cơ sở dịch vụ
            </label>

            <input
                class="form-control"
                type="file"
                name="images[]"
                accept=".jpg,.jpeg,.png,.webp"
                multiple
            >

            <div class="form-text">
                Hỗ trợ JPG, JPEG, PNG và WEBP.
                Dung lượng tối đa 5 MB mỗi ảnh.
            </div>

        </div>

        <!-- Hình ảnh hiện có -->
        <?php if (!empty($images)): ?>

            <div class="col-12">

                <div class="fw-bold small mb-2">
                    Hình ảnh hiện có
                </div>

                <div class="row g-3">

                    <?php foreach ($images as $image): ?>

                        <div class="col-6 col-md-3">

                            <img
                                class="w-100 rounded"
                                style="height: 110px; object-fit: cover"
                                src="<?= e($image['image_url']) ?>"
                                alt="Hình ảnh dịch vụ"
                            >

                            <div class="small mt-2">

                                <label>
                                    <input
                                        type="checkbox"
                                        name="remove_images[]"
                                        value="<?= (int) $image['id'] ?>"
                                    >

                                    Xóa ảnh
                                </label>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        <?php endif; ?>

        <!-- Nút thao tác -->
        <div class="col-12 pt-2">

            <button
                type="submit"
                class="btn btn-primary"
            >
                Lưu dịch vụ
            </button>

            <a
                class="btn btn-outline-secondary"
                href="index.php"
            >
                Hủy
            </a>

        </div>

    </div>

</form>

<?php require __DIR__ . '/../footer.php'; ?>
