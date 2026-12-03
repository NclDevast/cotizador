<?php
require_once __DIR__ . '/conexion.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // 1) Escribe aquí tu consulta SQL
    $sql = "SELECT id, sku, marca, modelo, precio_unitario, stock
            FROM equipos
            WHERE stock >= :stock_min
            ORDER BY id DESC";

    // 2) Parámetros (usa :nombre para evitar SQL injection)
    $params = [
        ':stock_min' => 10,
    ];

    // 3) Preparar y ejecutar
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // 4) Obtener resultados
    // Para SELECT:
    $rows = $stmt->fetchAll();

    // Para INSERT/UPDATE/DELETE usa:
    // $filasAfectadas = $stmt->rowCount();

    echo json_encode([
        'estado' => 'ok',
        'total' => count($rows),
        'datos' => $rows
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'estado' => 'error',
        'mensaje' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}