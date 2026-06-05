<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('admin_asset')) {
    function admin_asset(string $path, string $basePath): string
    {
        $normalizedBasePath = trim($basePath, '/');
        $normalizedPath = ltrim($path, '/');

        return $normalizedBasePath === '' ? $normalizedPath : $normalizedBasePath . '/' . $normalizedPath;
    }
}

$pageTitle = $pageTitle ?? 'Quản lý khách hàng';
$basePath = trim((string) ($basePath ?? ''), '/');
$activeNav = (string) ($activeNav ?? '');
$currentAdmin = current_admin();
$dashboardUrl = admin_asset('dashboard.php', $basePath);
$customersUrl = admin_asset('customers/index.php', $basePath);
$loginUrl = admin_asset('login.php', $basePath);
$logoutUrl = admin_asset('logout.php', $basePath);
$adminCssUrl = admin_asset('assets/admin.css', $basePath);
$adminName = is_array($currentAdmin) && isset($currentAdmin['ho_ten']) ? (string) $currentAdmin['ho_ten'] : 'Quản trị viên';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/flatly/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= e($adminCssUrl) ?>">
</head>
<body class="admin-shell d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg admin-topbar" aria-label="Điều hướng quản trị">
    <div class="container">
        <a class="navbar-brand fw-bold fs-4 d-inline-flex align-items-center gap-2" href="<?= e($dashboardUrl) ?>">
            <span class="admin-brand-mark" aria-hidden="true"><i class="fa-solid fa-chart-line"></i></span>
            <span>CRM</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Mở menu điều hướng">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav admin-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link<?= $activeNav === 'dashboard' ? ' active' : '' ?>" href="<?= e($dashboardUrl) ?>"<?= $activeNav === 'dashboard' ? ' aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-gauge-high" aria-hidden="true"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $activeNav === 'customers' ? ' active' : '' ?>" href="<?= e($customersUrl) ?>"<?= $activeNav === 'customers' ? ' aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-users" aria-hidden="true"></i> Khách hàng
                    </a>
                </li>
            </ul>
            <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2">
                <?php if ($currentAdmin !== null): ?>
                    <span class="admin-user-pill" title="<?= e($adminName) ?>"><i class="fa-solid fa-user-shield" aria-hidden="true"></i> <span><?= e($adminName) ?></span></span>
                    <a class="btn btn-danger btn-sm" href="<?= e($logoutUrl) ?>"><i class="fa-solid fa-sign-out-alt me-1" aria-hidden="true"></i> Đăng xuất</a>
                <?php else: ?>
                    <a class="btn btn-primary btn-sm" href="<?= e($loginUrl) ?>"><i class="fa-solid fa-sign-in-alt me-1" aria-hidden="true"></i> Đăng nhập</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="container pb-5 flex-grow-1">
