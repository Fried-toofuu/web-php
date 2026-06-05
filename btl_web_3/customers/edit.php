<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

require_login('../login.php');

$pageTitle = 'Cập nhật khách hàng';
$basePath = '..';
$activeNav = 'customers';
$values = [
    'ho_ten' => '',
    'email' => '',
    'so_dien_thoai' => '',
    'dia_chi' => '',
];
$errors = [];
$loadError = null;
$saveError = null;
$customer = null;
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false || $id === null) {
    $loadError = 'Không tìm thấy khách hàng.';
} else {
    try {
        $pdo = get_pdo();
        $statement = $pdo->prepare(
            'SELECT id, ho_ten, email, so_dien_thoai, dia_chi FROM customers WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $fetchedCustomer = $statement->fetch();

        if (!is_array($fetchedCustomer)) {
            $loadError = 'Không tìm thấy khách hàng.';
        } else {
            $customer = $fetchedCustomer;
            $values = [
                'ho_ten' => (string) ($customer['ho_ten'] ?? ''),
                'email' => (string) ($customer['email'] ?? ''),
                'so_dien_thoai' => (string) ($customer['so_dien_thoai'] ?? ''),
                'dia_chi' => (string) ($customer['dia_chi'] ?? ''),
            ];
        }
    } catch (Throwable $exception) {
        $loadError = 'Không thể tải thông tin khách hàng. Vui lòng kiểm tra cơ sở dữ liệu và thử lại.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $customer !== null && $id !== false && $id !== null) {
    $values['ho_ten'] = is_string($_POST['ho_ten'] ?? null) ? trim($_POST['ho_ten']) : '';
    $values['email'] = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $values['so_dien_thoai'] = is_string($_POST['so_dien_thoai'] ?? null) ? trim($_POST['so_dien_thoai']) : '';
    $values['dia_chi'] = is_string($_POST['dia_chi'] ?? null) ? trim($_POST['dia_chi']) : '';

    if ($values['ho_ten'] === '') {
        $errors['ho_ten'] = 'Vui lòng nhập họ tên.';
    }

    if ($values['email'] === '') {
        $errors['email'] = 'Vui lòng nhập email.';
    } elseif (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Email không hợp lệ.';
    }

    if ($values['so_dien_thoai'] === '') {
        $errors['so_dien_thoai'] = 'Vui lòng nhập số điện thoại.';
    }

    if ($values['dia_chi'] === '') {
        $errors['dia_chi'] = 'Vui lòng nhập địa chỉ.';
    }

    if (empty($errors)) {
        try {
            $statement = $pdo->prepare(
                'UPDATE customers SET ho_ten = :ho_ten, email = :email, so_dien_thoai = :so_dien_thoai, dia_chi = :dia_chi WHERE id = :id'
            );
            $statement->execute([
                'ho_ten' => $values['ho_ten'],
                'email' => $values['email'],
                'so_dien_thoai' => $values['so_dien_thoai'],
                'dia_chi' => $values['dia_chi'],
                'id' => $id,
            ]);

            header('Location: index.php?updated=1');
            exit;
        } catch (Throwable $exception) {
            $saveError = 'Không thể cập nhật khách hàng. Email có thể đã tồn tại hoặc cơ sở dữ liệu đang bận. Vui lòng thử lại.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <span class="badge bg-warning text-dark mb-2 fs-6"><i class="fa-solid fa-pen-to-square me-1"></i> Cập nhật</span>
                <h1 class="h2 mb-1 fw-bold text-primary">Cập nhật khách hàng</h1>
                <p class="text-muted mb-0">Chỉnh sửa thông tin khách hàng đã lưu trong cơ sở dữ liệu MySQL.</p>
            </div>
            <a class="btn btn-secondary shadow-sm" href="index.php"><i class="fa-solid fa-arrow-left me-1"></i> Quay lại danh sách</a>
        </div>

        <?php if ($loadError !== null): ?>
            <div class="alert alert-warning" role="alert">
                <?= e($loadError) ?>
            </div>
            <a class="btn btn-outline-secondary" href="index.php">Quay lại danh sách</a>
        <?php else: ?>
            <?php if ($saveError !== null): ?>
                <div class="alert alert-danger shadow-sm d-flex align-items-center" role="alert">
                    <i class="fa-solid fa-triangle-exclamation fa-2x me-3"></i>
                    <div><?= e($saveError) ?></div>
                </div>
            <?php endif; ?>

            <div class="card shadow border-0 rounded-4">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <h4 class="h5 text-primary mb-0"><i class="fa-solid fa-address-card me-2"></i> Thông tin khách hàng #<?= e((string)$id) ?></h4>
                </div>
                <div class="card-body p-4">
                    <!-- HTML5 Validate tương tự trang thêm -->
                    <form method="post" action="" class="needs-validation">
                        <div class="mb-4">
                            <label class="form-label fw-semibold" for="ho_ten">Họ tên <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fa-solid fa-user text-muted"></i></span>
                                <input
                                    class="form-control <?= isset($errors['ho_ten']) ? 'is-invalid' : '' ?>"
                                    type="text"
                                    id="ho_ten"
                                    name="ho_ten"
                                    value="<?= e($values['ho_ten']) ?>"
                                    autocomplete="name"
                                    required
                                >
                                <?php if (isset($errors['ho_ten'])): ?>
                                    <div class="invalid-feedback fw-bold"><?= e($errors['ho_ten']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-semibold" for="email">Email <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fa-solid fa-envelope text-muted"></i></span>
                                    <input
                                        class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                                        type="email"
                                        id="email"
                                        name="email"
                                        value="<?= e($values['email']) ?>"
                                        autocomplete="email"
                                        required
                                    >
                                    <?php if (isset($errors['email'])): ?>
                                        <div class="invalid-feedback fw-bold"><?= e($errors['email']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-semibold" for="so_dien_thoai">Số điện thoại <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fa-solid fa-phone text-muted"></i></span>
                                    <input
                                        class="form-control <?= isset($errors['so_dien_thoai']) ? 'is-invalid' : '' ?>"
                                        type="tel"
                                        id="so_dien_thoai"
                                        name="so_dien_thoai"
                                        value="<?= e($values['so_dien_thoai']) ?>"
                                        autocomplete="tel"
                                        pattern="[0-9]{9,11}"
                                        required
                                    >
                                    <?php if (isset($errors['so_dien_thoai'])): ?>
                                        <div class="invalid-feedback fw-bold"><?= e($errors['so_dien_thoai']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold" for="dia_chi">Địa chỉ <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fa-solid fa-location-dot text-muted"></i></span>
                                <input
                                    class="form-control <?= isset($errors['dia_chi']) ? 'is-invalid' : '' ?>"
                                    type="text"
                                    id="dia_chi"
                                    name="dia_chi"
                                    value="<?= e($values['dia_chi']) ?>"
                                    autocomplete="street-address"
                                    required
                                >
                                <?php if (isset($errors['dia_chi'])): ?>
                                    <div class="invalid-feedback fw-bold"><?= e($errors['dia_chi']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <hr class="my-4">
                        <div class="d-flex flex-column flex-sm-row gap-2 justify-content-end">
                            <a class="btn btn-outline-secondary btn-lg" href="index.php">Hủy bỏ</a>
                            <button class="btn btn-warning btn-lg shadow-sm fw-bold border-0 text-dark" type="submit">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Cập nhật khách hàng
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php';
