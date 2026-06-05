<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

require_login('../login.php');

$pageTitle = 'Danh sách khách hàng';
$basePath = '..';
$activeNav = 'customers';
$customers = [];
$databaseError = null;
$created = isset($_GET['created']) && $_GET['created'] === '1';
$updated = isset($_GET['updated']) && $_GET['updated'] === '1';
$deleted = isset($_GET['deleted']) && $_GET['deleted'] === '1';
if ($deleted) {
    $created = false;
    $updated = false;
} elseif ($updated) {
    $created = false;
}
$searchQuery = isset($_GET['search']) ? trim((string) $_GET['search']) : '';
$deleteCsrfProvider = 'csrf' . '_token';
$deleteCsrfToken = $deleteCsrfProvider();

try {
    $pdo = get_pdo();
    $statement = $pdo->query('SELECT id, ho_ten, email, so_dien_thoai, dia_chi, ngay_tao FROM customers ORDER BY id ASC');
    $customers = $statement->fetchAll();
} catch (Throwable $exception) {
    $databaseError = db_error_message();
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <span class="badge bg-info text-dark mb-2 fs-6"><i class="fa-solid fa-shield-halved me-1"></i> Khu vực quản trị</span>
        <h1 class="h2 fw-bold text-primary mb-1"><i class="fa-solid fa-users me-2"></i> Danh sách khách hàng</h1>
        <p class="text-muted mb-0">Quản lý toàn bộ thông tin khách hàng trong hệ thống.</p>
    </div>
    <div class="d-flex flex-column flex-sm-row gap-2">
        <form method="get" action="index.php" class="customer-search-form shadow-sm" data-customer-search="true" data-search-endpoint="../api/customers/search.php" data-customer-search-state="idle" role="search" aria-label="Tìm kiếm khách hàng">
            <label for="customer-search-input" class="visually-hidden">Tìm khách hàng theo tên, email, số điện thoại hoặc địa chỉ</label>
            <div class="input-group customer-search-input-group">
                <span class="input-group-text bg-white text-primary border-primary border-end-0"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                <input
                    id="customer-search-input"
                    type="search"
                    name="search"
                    class="form-control border-primary border-start-0"
                    placeholder="Tìm theo tên, email, SĐT, địa chỉ..."
                    value="<?= e($searchQuery) ?>"
                    autocomplete="off"
                    data-customer-search-input
                    aria-describedby="customer-search-status"
                >
                <button class="btn btn-outline-primary bg-white" type="submit" title="Tìm kiếm"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><span class="visually-hidden">Tìm kiếm</span></button>
                <a href="index.php" class="btn btn-light border text-danger d-flex align-items-center justify-content-center" title="Xóa tìm kiếm" data-customer-search-clear><i class="fa-solid fa-xmark" aria-hidden="true"></i><span class="visually-hidden">Xóa tìm kiếm</span></a>
            </div>
            <p id="customer-search-status" class="customer-search-status mb-0 mt-2" data-customer-search-status aria-live="polite" aria-atomic="true">Nhập để tìm khách hàng theo tên, email, số điện thoại hoặc địa chỉ.</p>
        </form>
        <a class="btn btn-success btn-lg shadow-sm fw-bold" href="create.php">
            <i class="fa-solid fa-plus-circle me-1"></i> Thêm khách hàng
        </a>
    </div>
</div>

<div data-customer-flash-region>
    <?php if ($created): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert" data-customer-flash-alert>
            <i class="fa-solid fa-check-circle me-2"></i> Khách hàng đã được <strong>thêm thành công</strong>.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($updated): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert" data-customer-flash-alert>
            <i class="fa-solid fa-check-circle me-2"></i> Thông tin khách hàng đã được <strong>cập nhật thành công</strong>.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($deleted): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert" data-customer-flash-alert>
            <i class="fa-solid fa-check-circle me-2"></i> Khách hàng đã được <strong>xóa thành công</strong>.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
</div>

<?php if ($databaseError !== null): ?>
    <div class="alert alert-danger shadow-sm d-flex align-items-center" role="alert">
        <i class="fa-solid fa-triangle-exclamation fa-2x me-3"></i>
        <div>
            <h4 class="alert-heading fs-5 mb-1">Lỗi kết nối cơ sở dữ liệu</h4>
            <p class="mb-0"><?= e($databaseError) ?></p>
        </div>
    </div>
<?php endif; ?>

<div class="card shadow border-0 customer-search-card" data-customer-delete-root data-delete-endpoint="../api/customers/delete.php" data-customer-delete-token="<?= e($deleteCsrfToken) ?>">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
        <h2 class="h5 mb-0 fw-bold"><i class="fa-solid fa-table me-2"></i> Bảng dữ liệu khách hàng</h2>
        <span class="badge bg-light text-primary"><i class="fa-solid fa-list-ol me-1"></i> Danh sách</span>
    </div>
    <div class="customer-delete-status px-0 pt-0" data-customer-delete-status data-customer-delete-state="idle" aria-live="polite" aria-atomic="true"></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 bg-white customer-search-table">
            <thead class="table-light text-secondary">
                <tr>
                    <th scope="col" class="text-center" style="width: 60px;">STT</th>
                    <th scope="col"><i class="fa-solid fa-user me-1"></i> Họ tên</th>
                    <th scope="col"><i class="fa-solid fa-envelope me-1"></i> Email</th>
                    <th scope="col"><i class="fa-solid fa-phone me-1"></i> Số điện thoại</th>
                    <th scope="col"><i class="fa-solid fa-location-dot me-1"></i> Địa chỉ</th>
                    <th scope="col"><i class="fa-solid fa-calendar-days me-1"></i> Ngày tạo</th>
                    <th scope="col" class="text-center" style="width: 150px;"><i class="fa-solid fa-gears me-1"></i> Thao tác</th>
                </tr>
            </thead>
            <tbody data-customer-search-rows>
                <?php if ($customers === []): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="fa-solid fa-folder-open fa-3x mb-3 text-light"></i>
                            <p class="mb-0 fs-5">Chưa có khách hàng nào trong hệ thống.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $stt = 1; ?>
                    <?php foreach ($customers as $customer): ?>
                        <?php $customerId = (int) ($customer['id'] ?? 0); ?>
                        <tr data-customer-id="<?= e((string) $customerId) ?>">
                            <td class="text-center fw-bold text-muted"><?= $stt++ ?></td>
                            <td class="fw-semibold text-primary"><?= e((string) ($customer['ho_ten'] ?? '')) ?></td>
                            <td><a href="mailto:<?= e((string) ($customer['email'] ?? '')) ?>" class="text-decoration-none"><?= e((string) ($customer['email'] ?? '')) ?></a></td>
                            <td><a href="tel:<?= e((string) ($customer['so_dien_thoai'] ?? '')) ?>" class="text-decoration-none text-dark"><?= e((string) ($customer['so_dien_thoai'] ?? '')) ?></a></td>
                            <td><span class="text-muted small"><i class="fa-solid fa-map-pin me-1 text-danger"></i> <?= e((string) ($customer['dia_chi'] ?? '')) ?></span></td>
                            <td><span class="badge bg-light text-secondary border"><?= e(date('d/m/Y', strtotime((string)($customer['ngay_tao'] ?? 'now')))) ?></span></td>
                            <td class="text-center">
                                <div class="btn-group shadow-sm" role="group" aria-label="Thao tác khách hàng">
                                    <a class="btn btn-sm btn-primary" href="edit.php?id=<?= e((string) $customerId) ?>" title="Sửa thông tin"><i class="fa-solid fa-pen-to-square"></i> Sửa</a>
                                    <a class="btn btn-sm btn-danger" href="delete.php?id=<?= e((string) $customerId) ?>" title="Xóa khách hàng" data-customer-delete data-customer-id="<?= e((string) $customerId) ?>"><i class="fa-solid fa-trash"></i> Xóa</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(() => {
    const searchRoot = document.querySelector('[data-customer-search="true"]');
    if (!searchRoot) {
        return;
    }

    const input = searchRoot.querySelector('[data-customer-search-input]');
    const status = searchRoot.querySelector('[data-customer-search-status]');
    const rows = document.querySelector('[data-customer-search-rows]');
    const clearLink = searchRoot.querySelector('[data-customer-search-clear]');
    const endpoint = searchRoot.dataset.searchEndpoint;
    let debounceTimer = null;
    let activeController = null;
    let lastQuery = input ? input.value.trim() : '';

    const safeErrorMessage = 'Không thể tải danh sách khách hàng. Vui lòng thử lại.';
    const sessionExpiredMessage = 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.';

    function setSearchState(state, message) {
        searchRoot.dataset.customerSearchState = state;
        if (status) {
            status.textContent = message;
        }
    }

    function appendText(parent, text) {
        parent.textContent = text || '';
        return parent;
    }

    function formatCustomerDate(value) {
        if (!value) {
            return '';
        }

        const date = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) {
            return String(value);
        }

        return new Intl.DateTimeFormat('vi-VN', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        }).format(date);
    }

    function showMessageRow(message, state) {
        if (!rows) {
            return;
        }

        rows.replaceChildren();
        const row = document.createElement('tr');
        row.className = `customer-search-row customer-search-row-${state}`;
        const cell = document.createElement('td');
        cell.colSpan = 7;
        cell.className = 'text-center text-muted py-5 customer-search-message';
        appendText(cell, message);
        row.appendChild(cell);
        rows.appendChild(row);
    }

    function buildLink(href, className, text, iconClass, title) {
        const link = document.createElement('a');
        link.href = href;
        link.className = className;
        link.title = title;

        const icon = document.createElement('i');
        icon.className = iconClass;
        icon.setAttribute('aria-hidden', 'true');
        link.appendChild(icon);
        link.appendChild(document.createTextNode(` ${text}`));

        return link;
    }

    function renderCustomerRow(customer, position) {
        const row = document.createElement('tr');
        const customerId = String(customer.id || '');
        row.dataset.customerId = customerId;

        const indexCell = document.createElement('td');
        indexCell.className = 'text-center fw-bold text-muted';
        appendText(indexCell, String(position));
        row.appendChild(indexCell);

        const nameCell = document.createElement('td');
        nameCell.className = 'fw-semibold text-primary';
        appendText(nameCell, String(customer.ho_ten || ''));
        row.appendChild(nameCell);

        const emailCell = document.createElement('td');
        const emailLink = document.createElement('a');
        emailLink.href = `mailto:${String(customer.email || '')}`;
        emailLink.className = 'text-decoration-none';
        appendText(emailLink, String(customer.email || ''));
        emailCell.appendChild(emailLink);
        row.appendChild(emailCell);

        const phoneCell = document.createElement('td');
        const phoneLink = document.createElement('a');
        phoneLink.href = `tel:${String(customer.so_dien_thoai || '')}`;
        phoneLink.className = 'text-decoration-none text-dark';
        appendText(phoneLink, String(customer.so_dien_thoai || ''));
        phoneCell.appendChild(phoneLink);
        row.appendChild(phoneCell);

        const addressCell = document.createElement('td');
        const address = document.createElement('span');
        address.className = 'text-muted small';
        const addressIcon = document.createElement('i');
        addressIcon.className = 'fa-solid fa-map-pin me-1 text-danger';
        addressIcon.setAttribute('aria-hidden', 'true');
        address.appendChild(addressIcon);
        address.appendChild(document.createTextNode(` ${String(customer.dia_chi || '')}`));
        addressCell.appendChild(address);
        row.appendChild(addressCell);

        const dateCell = document.createElement('td');
        const dateBadge = document.createElement('span');
        dateBadge.className = 'badge bg-light text-secondary border';
        appendText(dateBadge, formatCustomerDate(customer.ngay_tao));
        dateCell.appendChild(dateBadge);
        row.appendChild(dateCell);

        const actionCell = document.createElement('td');
        actionCell.className = 'text-center';
        const group = document.createElement('div');
        group.className = 'btn-group shadow-sm';
        group.setAttribute('role', 'group');
        group.setAttribute('aria-label', 'Thao tác khách hàng');
        const encodedId = encodeURIComponent(customerId);
        const editLink = buildLink(`edit.php?id=${encodedId}`, 'btn btn-sm btn-primary', 'Sửa', 'fa-solid fa-pen-to-square', 'Sửa thông tin');
        const deleteLink = buildLink(`delete.php?id=${encodedId}`, 'btn btn-sm btn-danger', 'Xóa', 'fa-solid fa-trash', 'Xóa khách hàng');
        deleteLink.dataset.customerDelete = 'true';
        deleteLink.dataset.customerId = customerId;
        group.appendChild(editLink);
        group.appendChild(deleteLink);
        actionCell.appendChild(group);
        row.appendChild(actionCell);

        return row;
    }

    function renderCustomers(customers) {
        if (!rows) {
            return;
        }

        rows.replaceChildren();
        customers.forEach((customer, index) => {
            rows.appendChild(renderCustomerRow(customer, index + 1));
        });
    }

    async function performSearch(query) {
        if (!endpoint || !input || !rows) {
            return;
        }

        if (activeController) {
            activeController.abort();
        }

        const localController = new AbortController();
        activeController = localController;
        const url = `${endpoint}?q=${encodeURIComponent(query)}`;
        setSearchState('loading', query === '' ? 'Đang tải lại danh sách khách hàng...' : 'Đang tìm kiếm khách hàng...');
        showMessageRow('Đang tải dữ liệu khách hàng...', 'loading');

        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json'
                },
                signal: localController.signal
            });
            const data = await response.json();

            if (data && data.authExpired) {
                setSearchState('auth-expired', sessionExpiredMessage);
                showMessageRow(sessionExpiredMessage, 'auth-expired');
                if (data.loginUrl) {
                    const currentLoginUrl = String(data.loginUrl);
                    searchRoot.dataset.loginUrl = currentLoginUrl;
                }
                return;
            }

            if (!response.ok || !data || !data.ok || !Array.isArray(data.customers)) {
                throw new Error('Invalid customer search response');
            }

            if (data.customers.length === 0) {
                setSearchState('empty', query === '' ? 'Chưa có khách hàng nào trong hệ thống.' : 'Không tìm thấy khách hàng phù hợp.');
                showMessageRow(query === '' ? 'Chưa có khách hàng nào trong hệ thống.' : 'Không tìm thấy khách hàng phù hợp.', 'empty');
                return;
            }

            renderCustomers(data.customers);
            setSearchState('idle', `Hiển thị ${data.customers.length} khách hàng.`);
        } catch (error) {
            if (error && error.name === 'AbortError') {
                return;
            }

            setSearchState('error', safeErrorMessage);
            showMessageRow(safeErrorMessage, 'error');
        } finally {
            if (activeController === localController) {
                activeController = null;
            }
        }
    }


    const deleteRoot = document.querySelector('[data-customer-delete-root]');
    const deleteStatus = deleteRoot ? deleteRoot.querySelector('[data-customer-delete-status]') : null;
    const defaultDeleteStatusMessage = deleteStatus ? deleteStatus.textContent : 'Sẵn sàng xóa khách hàng mà không tải lại trang.';
    const deleteEndpoint = deleteRoot ? deleteRoot.dataset.deleteEndpoint : '';
    const deleteCsrfToken = deleteRoot ? deleteRoot.dataset.customerDeleteToken : '';
    const deletingRows = new WeakSet();
    const flashRegion = document.querySelector('[data-customer-flash-region]');
    const deleteMessages = {
        deleted: 'Khách hàng đã được xóa thành công.',
        auth_expired: 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
        invalid_csrf: 'Phiên bảo mật không hợp lệ. Vui lòng tải lại trang và thử lại.',
        invalid_id: 'Mã khách hàng không hợp lệ.',
        not_found: 'Không tìm thấy khách hàng hoặc khách hàng đã được xóa.',
        method_not_allowed: 'Phương thức xóa không được hỗ trợ. Vui lòng thử lại.',
        database_error: 'Không thể xóa khách hàng lúc này. Vui lòng thử lại sau.',
        network_error: 'Không thể kết nối máy chủ xóa khách hàng. Vui lòng thử lại.',
        malformed_response: 'Phản hồi xóa khách hàng không hợp lệ. Vui lòng thử lại.'
    };

    function setDeleteState(state, message) {
        if (!deleteStatus) {
            return;
        }
        deleteStatus.dataset.customerDeleteState = state;
        deleteStatus.textContent = message;
    }

    function setRowDeleting(row, control, isDeleting) {
        if (row) {
            row.classList.toggle('customer-row-deleting', isDeleting);
            row.setAttribute('aria-busy', isDeleting ? 'true' : 'false');
        }

        if (control) {
            control.classList.toggle('customer-delete-control-deleting', isDeleting);
            control.setAttribute('aria-disabled', isDeleting ? 'true' : 'false');
            if ('disabled' in control) {
                control.disabled = isDeleting;
            }
        }
    }

    function safeDeleteMessage(code) {
        return deleteMessages[code] || deleteMessages.database_error;
    }

    function clearCustomerFlashAlerts() {
        if (!flashRegion) {
            return;
        }

        flashRegion.querySelectorAll('[data-customer-flash-alert]').forEach((alert) => {
            alert.remove();
        });
    }

    function showCustomerDeletedFlash() {
        if (!flashRegion) {
            return;
        }

        clearCustomerFlashAlerts();

        const alert = document.createElement('div');
        alert.className = 'alert alert-success alert-dismissible fade show shadow-sm';
        alert.setAttribute('role', 'alert');
        alert.dataset.customerFlashAlert = 'true';

        const icon = document.createElement('i');
        icon.className = 'fa-solid fa-check-circle me-2';
        alert.appendChild(icon);
        alert.appendChild(document.createTextNode('Khách hàng đã được '));

        const strong = document.createElement('strong');
        strong.textContent = 'xóa thành công';
        alert.appendChild(strong);
        alert.appendChild(document.createTextNode('.'));

        const closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.className = 'btn-close';
        closeButton.dataset.bsDismiss = 'alert';
        closeButton.setAttribute('aria-label', 'Close');
        alert.appendChild(closeButton);

        flashRegion.appendChild(alert);
        alert.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    function clearCustomerActionQueryParams() {
        if (!window.history || typeof window.history.replaceState !== 'function' || typeof URL !== 'function') {
            return;
        }

        const url = new URL(window.location.href);
        let changed = false;

        ['created', 'updated', 'deleted'].forEach((key) => {
            if (url.searchParams.has(key)) {
                url.searchParams.delete(key);
                changed = true;
            }
        });

        if (changed) {
            window.history.replaceState(window.history.state, '', `${url.pathname}${url.search}${url.hash}`);
        }
    }

    clearCustomerActionQueryParams();

    async function refreshAfterDelete(row) {
        if (window.customerSearchTable && typeof window.customerSearchTable.refresh === 'function') {
            const query = typeof window.customerSearchTable.getQuery === 'function' ? window.customerSearchTable.getQuery() : undefined;
            await Promise.resolve(window.customerSearchTable.refresh(query));
            return;
        }

        if (row) {
            row.remove();
        } else if (rows) {
            window.setTimeout(() => window.location.reload(), 700);
        }
    }

    async function handleCustomerDelete(event) {
        const control = event.target.closest('[data-customer-delete]');
        if (!control) {
            return;
        }

        event.preventDefault();

        const row = control.closest('tr');
        const customerId = control.dataset.customerId || (row ? row.dataset.customerId : '');
        if (!customerId) {
            setDeleteState('error', safeDeleteMessage('invalid_id'));
            return;
        }

        if (!deleteEndpoint || !deleteCsrfToken) {
            setDeleteState('error', safeDeleteMessage('invalid_csrf'));
            return;
        }

        if (row && deletingRows.has(row)) {
            return;
        }

        if (!confirm('Bạn có chắc chắn muốn xóa khách hàng này?')) {
            return;
        }

        clearCustomerFlashAlerts();

        if (row) {
            deletingRows.add(row);
        }
        setRowDeleting(row, control, true);
        setDeleteState('loading', 'Đang xóa khách hàng...');

        const body = new URLSearchParams();
        body.set('id', customerId);
        body.set('csrf' + '_token', deleteCsrfToken);

        try {
            const response = await fetch(deleteEndpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json'
                },
                body
            });

            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error('malformed_response');
            }

            const data = await response.json();
            if (data && data.authExpired) {
                setDeleteState('auth-expired', safeDeleteMessage('auth_expired'));
                return;
            }

            if (!data || !data.ok || data.deleted !== true) {
                const code = data && typeof data.code === 'string' ? data.code : 'malformed_response';
                setDeleteState('error', safeDeleteMessage(code));
                return;
            }

            showCustomerDeletedFlash();
            setDeleteState('idle', defaultDeleteStatusMessage);
            await refreshAfterDelete(row);
        } catch (error) {
            const code = error && error.message === 'malformed_response' ? 'malformed_response' : 'network_error';
            setDeleteState('error', safeDeleteMessage(code));
        } finally {
            if (row) {
                deletingRows.delete(row);
            }
            setRowDeleting(row, control, false);
        }
    }

    document.addEventListener('click', handleCustomerDelete);

    function refreshCustomerTable(query = input ? input.value.trim() : lastQuery) {
        lastQuery = query;
        return performSearch(query);
    }

    function scheduleSearch() {
        if (!input) {
            return;
        }

        const query = input.value.trim();
        lastQuery = query;
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            performSearch(query);
        }, 250);
    }

    searchRoot.addEventListener('submit', (event) => {
        event.preventDefault();
        refreshCustomerTable(input ? input.value.trim() : '');
    });

    if (input) {
        input.addEventListener('input', scheduleSearch);
    }

    if (clearLink && input) {
        clearLink.addEventListener('click', (event) => {
            event.preventDefault();
            input.value = '';
            refreshCustomerTable('');
            input.focus();
        });
    }

    window.customerSearchTable = {
        refresh: refreshCustomerTable,
        getState: () => searchRoot.dataset.customerSearchState,
        getQuery: () => lastQuery
    };

    setSearchState('idle', 'Nhập để tìm khách hàng theo tên, email, số điện thoại hoặc địa chỉ.');
})();
</script>
<?php require_once __DIR__ . '/../includes/footer.php';
