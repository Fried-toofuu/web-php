<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Đăng nhập quản trị';
$basePath = '';
$username = '';
$error = '';
$status = '';

if (isset($_GET['logged_out'])) {
    $status = 'Bạn đã đăng xuất khỏi hệ thống.';
} elseif (isset($_GET[AUTH_EXPIRED_QUERY_KEY]) && (string) $_GET[AUTH_EXPIRED_QUERY_KEY] === '1') {
    $status = 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $rememberMe = isset($_POST['remember_me']) && (string) $_POST['remember_me'] === '1';
    $genericLoginError = 'Tên đăng nhập hoặc mật khẩu không đúng.';

    if ($username === '' || $password === '') {
        $error = $genericLoginError;
    } else {
        try {
            $pdo = get_pdo();
            $statement = $pdo->prepare(
                'SELECT id, username, password_hash, ho_ten, last_login_at, previous_login_at FROM admins WHERE username = :username LIMIT 1'
            );
            $statement->execute(['username' => $username]);
            $admin = $statement->fetch();

            if (
                !is_array($admin) ||
                !isset($admin['id'], $admin['username'], $admin['password_hash'], $admin['ho_ten']) ||
                !array_key_exists('last_login_at', $admin) ||
                !array_key_exists('previous_login_at', $admin) ||
                !is_string($admin['password_hash']) ||
                !password_verify($password, $admin['password_hash'])
            ) {
                $error = $genericLoginError;
            } else {
                session_regenerate_id(true);

                $pdo->beginTransaction();
                try {
                    $updateStatement = $pdo->prepare(
                        'UPDATE admins SET previous_login_at = last_login_at, last_login_at = NOW() WHERE id = :id'
                    );
                    $updateStatement->execute(['id' => (int) $admin['id']]);

                    $metadataStatement = $pdo->prepare(
                        'SELECT id, username, ho_ten, previous_login_at, last_login_at FROM admins WHERE id = :id LIMIT 1'
                    );
                    $metadataStatement->execute(['id' => (int) $admin['id']]);
                    $sessionAdmin = $metadataStatement->fetch();

                    if (
                        !is_array($sessionAdmin) ||
                        !isset($sessionAdmin['id'], $sessionAdmin['username'], $sessionAdmin['ho_ten']) ||
                        !array_key_exists('previous_login_at', $sessionAdmin) ||
                        !array_key_exists('last_login_at', $sessionAdmin)
                    ) {
                        throw new RuntimeException('Missing admin login metadata after update.');
                    }

                    establish_admin_session($sessionAdmin, false);

                    if (validated_session_admin() === null) {
                        throw new RuntimeException('Admin session could not be established.');
                    }

                    if ($rememberMe) {
                        create_remember($pdo, (int) $sessionAdmin['id']);
                    }

                    $pdo->commit();

                    header('Location: dashboard.php');
                    exit;
                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    clear_admin_session();
                    if ($rememberMe) {
                        clear_remember_cookie();
                    }
                    $error = 'Không thể xác thực tài khoản lúc này. Vui lòng thử lại sau.';
                }
            }
        } catch (Throwable $exception) {
            $error = 'Không thể xác thực tài khoản lúc này. Vui lòng thử lại sau.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center align-items-center mt-5">
    <div class="col-12 col-md-8 col-lg-5">
        <div class="card shadow border-0 rounded-4">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <div class="bg-primary text-white d-inline-block rounded-circle p-3 mb-3 shadow">
                        <i class="fa-solid fa-user-lock fa-2x"></i>
                    </div>
                    <h1 class="h3 fw-bold text-primary">Đăng nhập quản trị</h1>
                    <p class="text-muted">Nhập tài khoản để vào khu vực quản lý</p>
                </div>

                <?php if ($status !== ''): ?>
                    <div class="alert alert-success d-flex align-items-center" role="alert">
                        <i class="fa-solid fa-circle-check me-2"></i>
                        <div><?= e($status) ?></div>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger d-flex align-items-center" role="alert">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i>
                        <div><?= e($error) ?></div>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php" novalidate>
                    <div class="mb-4">
                        <label for="username" class="form-label fw-semibold"><i class="fa-solid fa-user me-1"></i> Tên đăng nhập</label>
                        <input type="text" class="form-control form-control-lg bg-light" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" autofocus>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold"><i class="fa-solid fa-key me-1"></i> Mật khẩu</label>
                        <input type="password" class="form-control form-control-lg bg-light" id="password" name="password" autocomplete="current-password">
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" value="1" id="remember_me" name="remember_me">
                        <label class="form-check-label" for="remember_me">
                            Ghi nhớ đăng nhập trong 7 ngày
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold shadow-sm">Đăng nhập <i class="fa-solid fa-arrow-right ms-1"></i></button>
                    
                    <div class="text-center mt-4">
                        <small class="text-muted"><i class="fa-solid fa-info-circle me-1"></i> Mặc định: <strong>admin</strong> / <strong>admin123</strong></small>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php';
