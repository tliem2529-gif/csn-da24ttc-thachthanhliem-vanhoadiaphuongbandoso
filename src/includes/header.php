
<?php

require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Local Service Map | Trà Vinh';
$activePage = $activePage ?? '';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Kiểm tra quyền quản trị viên
$userRole = strtolower((string) ($_SESSION['role'] ?? ''));
$isAdmin = (
    !empty($_SESSION['user_id']) &&
    $userRole === 'admin'
);

// Tên quản trị viên
$adminName = $_SESSION['full_name'] ?? 'Quản trị viên';

?>
<!doctype html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta
        name="description"
        content="Nền tảng khám phá dịch vụ địa phương tại Trà Vinh trên bản đồ số."
    >

    <title><?= e($pageTitle) ?></title>

    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/vietnamese-typography.css">

    <link
        rel="stylesheet"
        href="assets/css/site-enhancements.css?v=<?= is_file(__DIR__ . '/../assets/css/site-enhancements.css') ? (int) filemtime(__DIR__ . '/../assets/css/site-enhancements.css') : time() ?>"
    >

    <link
        rel="stylesheet"
        href="assets/css/navigation.css?v=<?= is_file(__DIR__ . '/../assets/css/navigation.css') ? (int) filemtime(__DIR__ . '/../assets/css/navigation.css') : time() ?>"
    >

</head>

<body>

<nav class="navbar navbar-expand-lg site-nav">

    <div class="container">

        <!-- LOGO WEBSITE -->

        <a class="navbar-brand" href="index.php">

            <span class="brand-mark" aria-hidden="true">
                TL
            </span>

            <span>
                Thanh Liêm
                <small>TRÀ VINH · DỊCH VỤ ĐỊA PHƯƠNG</small>
            </span>

        </a>

        <!-- NÚT MENU MOBILE -->

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#siteNav"
            aria-controls="siteNav"
            aria-expanded="false"
            aria-label="Mở menu"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="siteNav">

            <ul class="navbar-nav ms-auto align-items-lg-center">

                <!-- MENU CHÍNH -->

                <?php
                $menuItems = [
                    'index.php' => 'Trang chủ',
                    'categories.php' => 'Danh mục',
                    'map.php' => 'Bản đồ',
                    'nearby.php' => 'Dịch vụ gần đây',
                    'about.php' => 'Giới thiệu',
                    'contact.php' => 'Liên hệ'
                ];
                ?>

                <?php foreach ($menuItems as $href => $label): ?>

                    <li class="nav-item">

                        <a
                            class="nav-link <?= $activePage === $href ? 'active' : '' ?>"
                            href="<?= e($href) ?>"
                        >
                            <?= e($label) ?>
                        </a>

                    </li>

                <?php endforeach; ?>


                <!-- MENU QUẢN TRỊ -->

                <?php if ($isAdmin): ?>

                    <li class="nav-item ms-lg-2">

                        <a
                            class="nav-link"
                            href="admin/index.php"
                        >
                            Quản trị
                        </a>

                    </li>

                    <!-- THÊM CƠ SỞ DỊCH VỤ -->

                    <li class="nav-item ms-lg-2">

                        <a
                            class="btn btn-success btn-sm"
                            href="admin/services/form.php"
                        >
                            + Thêm cơ sở dịch vụ
                        </a>

                    </li>

                    <!-- TÊN QUẢN TRỊ VIÊN -->

                    <li class="nav-item ms-lg-2">

                        <span class="nav-link">
                            Xin chào, <?= e($adminName) ?>
                        </span>

                    </li>

                    <!-- ĐĂNG XUẤT -->

                    <li class="nav-item ms-lg-2">

                        <a
                            class="btn btn-outline-danger btn-sm"
                            href="admin/logout.php"
                        >
                            Đăng xuất
                        </a>

                    </li>

                <?php else: ?>

                    <!-- ĐĂNG NHẬP -->

                    <li class="nav-item ms-lg-2">

                        <a
                            class="btn btn-primary btn-sm"
                            href="admin/login.php"
                        >
                            Đăng nhập
                        </a>

                    </li>

                <?php endif; ?>

            </ul>

        </div>

    </div>

</nav>

<main>
