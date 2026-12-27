
<?php

require_once __DIR__ . '/../includes/auth.php';

$adminTitle = $adminTitle ?? 'Quản trị | Local Service Map';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Đường dẫn gốc của website
$basePath = '/local-service-map11';

?>

<!doctype html>
<html lang="vi">

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($adminTitle) ?></title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <!-- CSS BẢN ĐỒ LEAFLET -->
<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
    crossorigin=""
>

    <link
        rel="stylesheet"
        href="<?= $basePath ?>/assets/css/style.css"
    >

    <style>
        .admin-shell {
            min-height: calc(100vh - 72px);
            display: grid;
            grid-template-columns: 230px 1fr;
        }

        .admin-side {
            background: #173c32;
            padding: 25px 15px;
            color: #dce8dd;
        }

        .admin-side a {
            display: block;
            padding: 10px 12px;
            border-radius: 4px;
            color: #dce8dd;
            font-size: 14px;
            text-decoration: none;
        }

        .admin-side a:hover,
        .admin-side a.active {
            background: #285649;
            color: white;
        }

        .admin-main {
            padding: 30px;
            min-width: 0;
        }

        .admin-top {
            background: white;
            border-bottom: 1px solid var(--line);
            padding: 12px 0;
        }

        .admin-card {
            background: white;
            border: 1px solid var(--line);
            padding: 20px;
            border-radius: 5px;
            height: 100%;
        }

        .admin-stat {
            font: 700 32px var(--display);
            color: var(--green);
        }

        @media (max-width: 767px) {
            .admin-shell {
                grid-template-columns: 1fr;
            }

            .admin-side {
                display: flex;
                overflow-x: auto;
                gap: 4px;
                padding: 8px;
            }

            .admin-side a {
                white-space: nowrap;
            }

            .admin-main {
                padding: 20px 14px;
            }

            .admin-top .container-fluid {
                padding-left: 12px !important;
                padding-right: 12px !important;
            }
        }
    </style>

</head>

<body>

<!-- THANH ĐẦU TRANG -->

<header class="admin-top">

    <div class="container-fluid px-4 d-flex justify-content-between align-items-center">

        <!-- LOGO QUẢN TRỊ -->

        <a
            class="navbar-brand"
            href="<?= $basePath ?>/admin/index.php"
        >

            <span class="brand-mark">
                L
            </span>

            <span>
                Local Service Map
                <small>QUẢN TRỊ HỆ THỐNG</small>
            </span>

        </a>

        <!-- CÁC NÚT TÀI KHOẢN -->

        <div class="d-flex align-items-center gap-3">

            <span class="small text-secondary">
                <?= e($_SESSION['full_name'] ?? 'Quản trị viên') ?>
            </span>

            <!-- TRỞ VỀ WEBSITE CHÍNH -->

            <a
                class="btn btn-sm btn-outline-secondary"
                href="<?= $basePath ?>/index.php"
                target="_blank"
                rel="noopener"
            >
                Xem website
            </a>

            <!-- ĐĂNG XUẤT -->

            <a
                class="btn btn-sm btn-outline-danger"
                href="<?= $basePath ?>/admin/logout.php"
            >
                Đăng xuất
            </a>

        </div>

    </div>

</header>


<!-- BỐ CỤC QUẢN TRỊ -->

<div class="admin-shell">

    <!-- THANH MENU BÊN TRÁI -->

    <aside class="admin-side">

        <a href="<?= $basePath ?>/admin/index.php">
            Tổng quan
        </a>

        <a href="<?= $basePath ?>/admin/categories/index.php">
            Danh mục
        </a>

        <a href="<?= $basePath ?>/admin/services/index.php">
            Dịch vụ
        </a>

        <a href="<?= $basePath ?>/admin/offerings/index.php">
            Dịch vụ cung cấp
        </a>

        <a href="<?= $basePath ?>/admin/images/index.php">
            Hình ảnh
        </a>

        <a href="<?= $basePath ?>/admin/users/index.php">
            Người dùng
        </a>

        <a href="<?= $basePath ?>/admin/statistics/index.php">
            Thống kê
        </a>

    </aside>


    <!-- NỘI DUNG CHÍNH -->

    <main class="admin-main">

        <?php if ($flash): ?>

            <div
                class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show"
                role="alert"
            >

                <?= e($flash['message']) ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Đóng"
                ></button>

            </div>

        <?php endif; ?>
