<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

require_login('login.php');

$pageTitle = 'Bảng điều khiển quản trị';
$basePath = '';
$activeNav = 'dashboard';

$totalCustomers = 0;
$newestCustomers = [];
$dailyCounts = [];
$monthlyCounts = [];
$databaseError = '';

$currentAdmin = current_admin();
$sessionMetadata = array_replace([
    'last_activity_at' => null,
    'expires_at' => null,
    'timeout_seconds' => 0,
    'timeout_remaining_seconds' => 0,
    'remembered' => false,
    'previous_login_at' => null,
    'last_login_at' => null,
], admin_session_metadata());

$adminDisplayName = is_array($currentAdmin) && isset($currentAdmin['ho_ten']) ? (string) $currentAdmin['ho_ten'] : 'Quản trị viên';
$previousLoginText = $sessionMetadata['previous_login_at'] ?? 'Chưa có dữ liệu';
$lastLoginText = $sessionMetadata['last_login_at'] ?? 'Chưa có dữ liệu';
$timeoutRemainingRaw = $sessionMetadata['timeout_remaining_seconds'] ?? 0;
$timeoutRemainingSeconds = is_numeric($timeoutRemainingRaw) ? max(0, (int) $timeoutRemainingRaw) : 0;
$rememberedText = !empty($sessionMetadata['remembered']) ? 'Đăng nhập bằng ghi nhớ' : 'Đăng nhập phiên hiện tại';

try {
    $pdo = get_pdo();

    $totalValue = $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
    $totalCustomers = is_numeric($totalValue) ? (int) $totalValue : 0;

    $newestRows = $pdo->query(
        'SELECT id, ho_ten, email, so_dien_thoai, ngay_tao FROM customers ORDER BY ngay_tao DESC, id DESC LIMIT 5'
    )->fetchAll();
    $newestCustomers = is_array($newestRows) ? $newestRows : [];

    $dailyRows = $pdo->query(
        'SELECT DATE(ngay_tao) AS customer_date, COUNT(*) AS customer_count FROM customers GROUP BY DATE(ngay_tao) ORDER BY customer_date DESC LIMIT 7'
    )->fetchAll();
    $dailyCounts = is_array($dailyRows) ? $dailyRows : [];

    $monthlyRows = $pdo->query(
        "SELECT DATE_FORMAT(ngay_tao, '%Y-%m') AS customer_month, COUNT(*) AS customer_count FROM customers GROUP BY DATE_FORMAT(ngay_tao, '%Y-%m') ORDER BY customer_month DESC LIMIT 6"
    )->fetchAll();
    $monthlyCounts = is_array($monthlyRows) ? $monthlyRows : [];
} catch (Throwable $exception) {
    $totalCustomers = 0;
    $newestCustomers = [];
    $dailyCounts = [];
    $monthlyCounts = [];
    $databaseError = db_error_message();
}

$dailyChartData = array_map(
    static fn (array $row): array => [
        'label' => (string) ($row['customer_date'] ?? ''),
        'count' => (int) ($row['customer_count'] ?? 0),
    ],
    array_reverse($dailyCounts)
);
$monthlyChartData = array_map(
    static fn (array $row): array => [
        'label' => (string) ($row['customer_month'] ?? ''),
        'count' => (int) ($row['customer_count'] ?? 0),
    ],
    array_reverse($monthlyCounts)
);

function dashboard_json(array $payload): string
{
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    return is_string($json) ? $json : '[]';
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="dashboard-hero mb-4">
    <div class="row align-items-end g-4">
        <div class="col-12 col-lg-7">
            <span class="eyebrow mb-3"><i class="fa-solid fa-sparkles" aria-hidden="true"></i> Trang quản trị</span>
            <h1 class="display-5 fw-black dashboard-title mb-3">Bảng điều khiển khách hàng</h1>
            <p class="dashboard-copy lead mb-0 text-white-50">Theo dõi tăng trưởng khách hàng, dữ liệu mới nhất và trạng thái phiên đăng nhập trong một giao diện quản trị riêng cho CRM.</p>
        </div>
        <div class="col-12 col-lg-5 text-lg-end">
            <a class="btn btn-light btn-lg shadow-sm" href="customers/index.php">
                <i class="fa-solid fa-list me-1" aria-hidden="true"></i> Xem danh sách khách hàng
            </a>
        </div>
    </div>
</section>

<?php if ($databaseError !== ''): ?>
    <div class="alert alert-danger d-flex align-items-start gap-2 shadow-sm" role="alert">
        <i class="fa-solid fa-triangle-exclamation mt-1" aria-hidden="true"></i>
        <div>
            <strong>Không thể tải dữ liệu dashboard.</strong>
            <div><?= e($databaseError) ?></div>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-12 col-md-6 col-xl-3">
        <article class="metric-card">
            <div class="d-flex justify-content-between align-items-start gap-3">
                <div>
                    <p class="metric-label mb-2">Tổng khách hàng</p>
                    <div class="display-6 fw-bold text-primary metric-value"><?= number_format($totalCustomers) ?></div>
                </div>
                <span class="metric-icon" aria-hidden="true"><i class="fa-solid fa-users"></i></span>
            </div>
        </article>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <article class="metric-card session-card">
            <p class="metric-label mb-2">Quản trị viên</p>
            <div class="h5 fw-bold mb-2"><?= e($adminDisplayName) ?></div>
            <span class="badge bg-success-subtle text-success rounded-pill"><?= e($rememberedText) ?></span>
        </article>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <article class="metric-card session-card">
            <p class="metric-label mb-2">Đăng nhập gần nhất</p>
            <div class="fw-semibold tabular-number"><?= e($lastLoginText) ?></div>
            <small class="text-muted">Lần trước: <?= e($previousLoginText) ?></small>
        </article>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <article class="metric-card session-card">
            <p class="metric-label mb-2">Thời gian phiên còn lại</p>
            <div class="h4 fw-bold mb-0 tabular-number"><?= number_format($timeoutRemainingSeconds) ?> giây</div>
            <small class="text-muted">Tự động hết hạn khi không hoạt động</small>
        </article>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-xl-7">
        <section class="card h-100">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold mb-0"><i class="fa-solid fa-chart-column me-2 text-primary" aria-hidden="true"></i> Khách hàng theo ngày</h2>
                <span class="badge bg-primary-subtle text-primary rounded-pill">Tối đa 7 ngày</span>
            </div>
            <div class="card-body">
                <div class="chart-shell" data-chart-state="<?= $dailyChartData === [] ? 'empty' : 'ready' ?>">
                    <?php if ($dailyChartData === []): ?>
                        <div class="empty-state" data-empty-state="daily-chart">
                            <i class="fa-solid fa-chart-simple fa-2x mb-3" aria-hidden="true"></i>
                            <p class="mb-0">Chưa có dữ liệu theo ngày để vẽ biểu đồ.</p>
                        </div>
                    <?php endif; ?>
                    <canvas id="dailyCustomersChart" aria-label="Biểu đồ khách hàng theo ngày" role="img"></canvas>
                </div>
                <ul class="list-group list-group-flush mt-3">
                    <?php if ($dailyCounts === []): ?>
                        <li class="list-group-item px-0 text-muted">Chưa có dữ liệu theo ngày.</li>
                    <?php else: ?>
                        <?php foreach ($dailyCounts as $day): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><?= e((string) ($day['customer_date'] ?? '')) ?></span>
                                <span class="badge bg-primary rounded-pill tabular-number"><?= number_format((int) ($day['customer_count'] ?? 0)) ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </section>
    </div>

    <div class="col-12 col-xl-5">
        <section class="card h-100">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold mb-0"><i class="fa-solid fa-chart-line me-2 text-primary" aria-hidden="true"></i> Xu hướng theo tháng</h2>
                <span class="badge bg-primary-subtle text-primary rounded-pill">Tối đa 6 tháng</span>
            </div>
            <div class="card-body">
                <div class="chart-shell" data-chart-state="<?= $monthlyChartData === [] ? 'empty' : 'ready' ?>">
                    <?php if ($monthlyChartData === []): ?>
                        <div class="empty-state" data-empty-state="monthly-chart">
                            <i class="fa-solid fa-calendar-days fa-2x mb-3" aria-hidden="true"></i>
                            <p class="mb-0">Chưa có dữ liệu theo tháng để vẽ biểu đồ.</p>
                        </div>
                    <?php endif; ?>
                    <canvas id="monthlyCustomersChart" aria-label="Biểu đồ khách hàng theo tháng" role="img"></canvas>
                </div>
                <ul class="list-group list-group-flush mt-3">
                    <?php if ($monthlyCounts === []): ?>
                        <li class="list-group-item px-0 text-muted">Chưa có dữ liệu theo tháng.</li>
                    <?php else: ?>
                        <?php foreach ($monthlyCounts as $month): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><?= e((string) ($month['customer_month'] ?? '')) ?></span>
                                <span class="badge bg-primary rounded-pill tabular-number"><?= number_format((int) ($month['customer_count'] ?? 0)) ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </section>
    </div>
</div>

<section class="card">
    <div class="card-header bg-white border-0 py-3 d-flex flex-column flex-md-row justify-content-between gap-2">
        <div>
            <h2 class="h5 fw-bold mb-1"><i class="fa-solid fa-user-clock me-2 text-primary" aria-hidden="true"></i> Khách hàng mới nhất</h2>
            <p class="text-muted mb-0 small">Hiển thị tối đa 5 bản ghi mới nhất từ cơ sở dữ liệu.</p>
        </div>
        <a class="btn btn-outline-primary btn-sm" href="customers/index.php">Quản lý khách hàng</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Số điện thoại</th>
                    <th>Ngày tạo</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($newestCustomers === []): ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state" data-empty-state="newest-customers">
                                <i class="fa-solid fa-folder-open fa-2x mb-3" aria-hidden="true"></i>
                                <p class="mb-0">Chưa có khách hàng mới.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($newestCustomers as $customer): ?>
                        <tr>
                            <td class="tabular-number"><?= e((string) ($customer['id'] ?? '')) ?></td>
                            <td class="fw-semibold"><?= e((string) ($customer['ho_ten'] ?? '')) ?></td>
                            <td><?= e((string) ($customer['email'] ?? '')) ?></td>
                            <td><?= e((string) ($customer['so_dien_thoai'] ?? '')) ?></td>
                            <td class="tabular-number"><?= e((string) ($customer['ngay_tao'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script id="daily-customers-data" type="application/json"><?= dashboard_json($dailyChartData) ?></script>
<script id="monthly-customers-data" type="application/json"><?= dashboard_json($monthlyChartData) ?></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const readChartData = (id) => {
        const source = document.getElementById(id);
        if (!source || source.textContent.trim() === '') {
            return [];
        }

        try {
            const parsed = JSON.parse(source.textContent);
            return Array.isArray(parsed) ? parsed.filter((point) => point && typeof point.label === 'string') : [];
        } catch (error) {
            return [];
        }
    };

    const drawChart = (canvasId, dataId, type, label, colors) => {
        const canvas = document.getElementById(canvasId);
        const points = readChartData(dataId);

        if (!canvas || points.length === 0 || !window.Chart) {
            return;
        }

        new window.Chart(canvas, {
            type,
            data: {
                labels: points.map((point) => point.label),
                datasets: [{
                    label,
                    data: points.map((point) => Number.parseInt(point.count, 10) || 0),
                    backgroundColor: colors.background,
                    borderColor: colors.border,
                    borderWidth: 2,
                    borderRadius: 10,
                    tension: 0.35,
                    fill: type === 'line'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    };

    drawChart('dailyCustomersChart', 'daily-customers-data', 'bar', 'Khách hàng theo ngày', {
        background: 'rgba(20, 108, 148, 0.18)',
        border: '#146c94'
    });
    drawChart('monthlyCustomersChart', 'monthly-customers-data', 'line', 'Khách hàng theo tháng', {
        background: 'rgba(243, 167, 18, 0.16)',
        border: '#f3a712'
    });
});
</script>
<?php require_once __DIR__ . '/includes/footer.php';
