<?php
require_once '../database/conexion.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $stmt = $pdo->query("SELECT id, nombre_cliente, TO_CHAR(fecha, 'YYYY-MM-DD HH24:MI:SS') AS fecha, total FROM cotizaciones ORDER BY id DESC");
    echo json_encode($stmt->fetchAll());
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['estado' => 'error', 'mensaje' => $e->getMessage()]);
}
