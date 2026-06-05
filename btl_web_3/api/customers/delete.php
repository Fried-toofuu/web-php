<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_json_login();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    json_response([
        'ok' => false,
        'code' => 'method_not_allowed',
        'message' => 'Phương thức không được hỗ trợ. Vui lòng gửi yêu cầu POST.',
        'deleted' => false,
        'id' => null,
    ], 405);
}

/**
 * Read a scalar request value from form data first, with small JSON-body support
 * for future AJAX clients that choose application/json.
 */
function customer_delete_request_value(string $key): mixed
{
    if (array_key_exists($key, $_POST)) {
        return $_POST[$key];
    }

    static $jsonBody = null;
    if ($jsonBody === null) {
        $jsonBody = [];
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($contentType, 'application/json')) {
            $decoded = json_decode((string) file_get_contents('php://input'), true);
            if (is_array($decoded)) {
                $jsonBody = $decoded;
            }
        }
    }

    return is_array($jsonBody) && array_key_exists($key, $jsonBody) ? $jsonBody[$key] : null;
}

$rawId = customer_delete_request_value('id');
$id = filter_var($rawId, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false) {
    json_response([
        'ok' => false,
        'code' => 'invalid_id',
        'message' => 'Mã khách hàng không hợp lệ.',
        'deleted' => false,
        'id' => null,
    ], 422);
}

$csrfToken = customer_delete_request_value('csrf_token');
if (!verify_csrf_token($csrfToken)) {
    json_response([
        'ok' => false,
        'code' => 'invalid_csrf',
        'message' => 'Phiên bảo mật không hợp lệ. Vui lòng tải lại trang và thử lại.',
        'deleted' => false,
        'id' => $id,
    ], 403);
}

try {
    $pdo = get_pdo();
    $statement = $pdo->prepare('DELETE FROM customers WHERE id = :id');
    $statement->execute(['id' => $id]);

    if ($statement->rowCount() === 0) {
        json_response([
            'ok' => false,
            'code' => 'not_found',
            'message' => 'Không tìm thấy khách hàng hoặc khách hàng đã được xóa.',
            'deleted' => false,
            'id' => $id,
        ], 404);
    }

    json_response([
        'ok' => true,
        'code' => 'deleted',
        'message' => 'Khách hàng đã được xóa thành công.',
        'deleted' => true,
        'id' => $id,
    ]);
} catch (Throwable $exception) {
    json_response([
        'ok' => false,
        'code' => 'database_error',
        'message' => db_error_message(),
        'deleted' => false,
        'id' => $id,
    ], 500);
}
