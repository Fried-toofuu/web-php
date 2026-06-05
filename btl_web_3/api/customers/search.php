<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

require_json_login();

$rawQuery = $_GET['q'] ?? '';
$query = trim((string) $rawQuery);
$query = substr($query, 0, 100);

try {
    $pdo = get_pdo();

    if ($query === '') {
        $statement = $pdo->prepare(
            'SELECT id, ho_ten, email, so_dien_thoai, dia_chi, ngay_tao
             FROM customers
             ORDER BY id ASC
             LIMIT 100'
        );
        $statement->execute();
    } else {
        $statement = $pdo->prepare(
            'SELECT id, ho_ten, email, so_dien_thoai, dia_chi, ngay_tao
             FROM customers
             WHERE ho_ten LIKE :search1
                OR email LIKE :search2
                OR so_dien_thoai LIKE :search3
                OR dia_chi LIKE :search4
             ORDER BY id ASC
             LIMIT 100'
        );
        $wildcard = '%' . $query . '%';
        $statement->execute([
            'search1' => $wildcard,
            'search2' => $wildcard,
            'search3' => $wildcard,
            'search4' => $wildcard,
        ]);
    }

    $rows = $statement->fetchAll();
    if (!is_array($rows)) {
        $rows = [];
    }

    $customers = [];
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }

        $customers[] = [
            'id' => isset($row['id']) && is_numeric($row['id']) ? (int) $row['id'] : 0,
            'ho_ten' => (string) ($row['ho_ten'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'so_dien_thoai' => (string) ($row['so_dien_thoai'] ?? ''),
            'dia_chi' => (string) ($row['dia_chi'] ?? ''),
            'ngay_tao' => (string) ($row['ngay_tao'] ?? ''),
        ];
    }

    json_response([
        'ok' => true,
        'query' => $query,
        'count' => count($customers),
        'customers' => $customers,
    ]);
} catch (Throwable $exception) {
    json_response([
        'ok' => false,
        'message' => db_error_message(),
    ], 500);
}
