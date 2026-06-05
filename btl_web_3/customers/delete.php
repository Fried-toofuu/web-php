<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

require_login('../login.php');

$pageTitle = 'Xóa khách hàng';
$basePath = '..';
$activeNav = 'customers';
$customer = null;
$loadError = null;
$deleteError = null;
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false || $id === null) {
    $loadError = 'Không tìm thấy khách hàng.';
} else {
    try {
        $pdo = get_pdo();
        $statement = $pdo->prepare(
            'SELECT id, ho_ten, email FROM customers WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $fetchedCustomer = $statement->fetch();

        if (!is_array($fetchedCustomer)) {
            $loadError = 'Không tìm thấy khách hàng.';
        } else {
            $customer = $fetchedCustomer;
        }
    } catch (Throwable $exception) {
        $loadError = 'Không thể tải thông tin khách hàng. Vui lòng kiểm tra cơ sở dữ liệu và thử lại.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $customer !== null && $id !== false && $id !== null) {
    try {
        $statement = $pdo->prepare('DELETE FROM customers WHERE id = :id');
        $statement->execute(['id' => $id]);

        if ($statement->rowCount() === 0) {
            $customer = null;
            $loadError = 'Không tìm thấy khách hàng.';
        } else {
            header('Location: index.php?deleted=1');
            exit;
        }
    } catch (Throwable $exception) {
        $deleteError = 'Không thể xóa khách hàng. Cơ sở dữ liệu đang bận hoặc dữ liệu đã thay đổi. Vui lòng thử lại.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <span class="badge text-bg-danger mb-2">Khu vực quản trị</span>
                <h1 class="h2 mb-1">Xóa khách hàng</h1>
                <p class="text-muted mb-0">Xác nhận trước khi xóa khách hàng khỏi cơ sở dữ liệu MySQL.</p>
            </div>
            <a class="btn btn-outline-secondary" href="index.php">Quay lại danh sách</a>
        </div>

        <?php if ($loadError !== null): ?>
            <div class="alert alert-warning" role="alert">
                <?= e($loadError) ?>
            </div>
            <a class="btn btn-outline-secondary" href="index.php">Quay lại danh sách</a>
        <?php else: ?>
            <?php if ($deleteError !== null): ?>
                <div class="alert alert-danger" role="alert">
                    <?= e($deleteError) ?>
                </div>
            <?php endif; ?>

            <div class="card border-danger shadow-sm">
                <div class="card-header bg-danger text-white">
                    Xác nhận xóa khách hàng
                </div>
                <div class="card-body p-4">
                    <p class="mb-3">
                        Bạn sắp xóa khách hàng
                        <strong><?= e((string) ($customer['ho_ten'] ?? '')) ?></strong>
                        với email
                        <strong><?= e((string) ($customer['email'] ?? '')) ?></strong>.
                    </p>
                    <p class="text-muted mb-4">Hành động này không thể hoàn tác. Vui lòng kiểm tra kỹ trước khi tiếp tục.</p>

                    <form method="post" class="d-flex flex-column flex-sm-row gap-2">
                        <button class="btn btn-danger" type="submit">Xóa khách hàng</button>
                        <a class="btn btn-outline-secondary" href="index.php">Hủy</a>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php';
