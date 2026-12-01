<?php
declare(strict_types=1);

/**
 * Database configuration and connection helper for Mama Njeri's Kitchen.
 * Uses standard XAMPP MySQL defaults (host: localhost, user: root, empty password).
 */

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_NAME', getenv('DB_NAME') ?: 'mama_njeri_db');
define('DB_PORT', (int) (getenv('DB_PORT') ?: 3306));

/**
 * Creates a MySQLi connection and ensures the schema exists.
 *
 * @throws RuntimeException When the database connection or setup fails.
 */
function getDbConnection(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
        $conn->set_charset('utf8mb4');

        $dbNameEscaped = str_replace('`', '``', DB_NAME);
        $conn->query(
            "CREATE DATABASE IF NOT EXISTS `{$dbNameEscaped}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
        $conn->select_db(DB_NAME);

        $conn->query(
            "CREATE TABLE IF NOT EXISTS reservations (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                full_name VARCHAR(120) NOT NULL,
                email VARCHAR(160) NOT NULL,
                phone VARCHAR(30) NOT NULL,
                reservation_date DATE NOT NULL,
                guests TINYINT UNSIGNED NOT NULL,
                preferred_meal VARCHAR(80) DEFAULT NULL,
                special_requests TEXT DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_reservation_date (reservation_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        return $conn;
    } catch (mysqli_sql_exception $e) {
        throw new RuntimeException('Database connection failed: ' . $e->getMessage(), 0, $e);
    }
}
