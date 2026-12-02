<?php
// Configuración Oracle 21c XE (XEPDB1)
$DB_HOST = getenv('ORACLE_HOST') ?: 'localhost';
$DB_PORT = getenv('ORACLE_PORT') ?: '1521';
$DB_SERVICE = getenv('ORACLE_SERVICE') ?: 'XEPDB1';
$DB_USER = getenv('ORACLE_USER') ?: 'COTIZA';
$DB_PASS = getenv('ORACLE_PASS') ?: 'Piojito111';
$DB_CHARSET = 'AL32UTF8';

$dsn = "oci:dbname=//{$DB_HOST}:{$DB_PORT}/{$DB_SERVICE};charset={$DB_CHARSET}";

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_CASE => PDO::CASE_LOWER,
    ]);

    // Formato consistente para fechas
    $pdo->exec("ALTER SESSION SET NLS_TIMESTAMP_FORMAT = 'YYYY-MM-DD HH24:MI:SS'");
    $pdo->exec("ALTER SESSION SET NLS_DATE_FORMAT = 'YYYY-MM-DD'");
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['estado' => 'error', 'mensaje' => 'Error BD: ' . $e->getMessage()]));
}
