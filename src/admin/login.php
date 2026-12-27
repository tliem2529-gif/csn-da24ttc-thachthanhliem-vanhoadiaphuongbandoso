
<?php

require_once __DIR__ . '/../includes/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Nếu đã đăng nhập quản trị thì quay về website chính
if (
    !empty($_SESSION['user_id']) &&
    ($_SESSION['role'] ?? '') === 'admin'
) {
    header('Location: ../index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $email = filter_var(
        trim((string) ($_POST['email'] ?? '')),
        FILTER_VALIDATE_EMAIL
    );

    $password = (string) ($_POST['password'] ?? '');

    if ($email && $password !== '') {

        $sql = "
            SELECT
                u.id,
                u.email,
                u.username,
                u.password_hash,
                u.full_name,
                u.status
            FROM users u
            INNER JOIN user_roles ur ON ur.user_id = u.id
            INNER JOIN roles r ON r.id = ur.role_id
            WHERE u.email = :email
              AND u.status = 'ACTIVE'
              AND r.role_code = 'ADMIN'
            LIMIT 1
        ";

        $statement = db()->prepare($sql);

        $statement->execute([
            ':email' => $email
        ]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        if (
            $user &&
            password_verify($password, $user['password_hash'])
        ) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['role'] = 'admin';
            $_SESSION['full_name'] = $user['full_name'];

            // Đăng nhập thành công, quay về trang chủ
            header('Location: ../index.php');
            exit;
        }
    }

    $error = 'Email hoặc mật khẩu không chính xác.';
}

?>

<!doctype html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Đăng nhập quản trị | Local Service Map</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="admin-login">

    <main class="content-panel">

        <a class="navbar-brand mb-4" href="../index.php">
            <span class="brand-mark">L</span>

            <span>
                Local Service Map
                <small>QUẢN TRỊ HỆ THỐNG</small>
            </span>
        </a>

        <h1 class="h3 mt-4">Đăng nhập</h1>

        <p class="text-secondary">
            Khu vực dành cho quản trị viên.
        </p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <div class="mb-3">

                <label class="form-label" for="email">
                    Email
                </label>

                <input
                    class="form-control"
                    type="email"
                    id="email"
                    name="email"
                    autocomplete="username"
                    required
                >

            </div>

            <div class="mb-4">

                <label class="form-label" for="password">
                    Mật khẩu
                </label>

                <input
                    class="form-control"
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >

            </div>

            <button
                class="btn btn-primary w-100"
                type="submit"
            >
                Đăng nhập
            </button>

        </form>

        <a
            class="d-inline-block mt-3 small text-secondary"
            href="../index.php"
        >
            ← Trở về website
        </a>

    </main>

</body>
</html>
