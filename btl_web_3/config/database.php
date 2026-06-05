<?php

declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_NAME = 'quan_ly_khach_hang';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

/**
 * Create a reusable PDO connection for the local XAMPP MySQL database.
 *
 * Pages should catch PDOException at the boundary and show db_error_message()
 * instead of exposing raw connection details to browser users.
 */
function get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
    ]);

    return $pdo;
}

/**
 * Safe browser-facing database error text for page-level catch blocks.
 */
function db_error_message(): string
{
    return 'Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra XAMPP/MySQL và thử lại.';
}
