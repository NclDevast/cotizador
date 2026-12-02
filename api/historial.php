<?php
require_once '../database/conexion.php';
header('Content-Type: application/json; charset=utf-8');

try {
    // Detectar tabla de cabecera (compatibilidad: cotizacion / cotizaciones)
    $tablas = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name IN ('cotizaciones','cotizacion')")->fetchAll(PDO::FETCH_COLUMN);
    $tabla = in_array('cotizaciones', $tablas, true) ? 'cotizaciones' : (in_array('cotizacion', $tablas, true) ? 'cotizacion' : null);

    if (!$tabla) {
        echo json_encode([]);
        exit;
    }

    $stmt = $pdo->query("SELECT id, nombre_cliente, fecha, total FROM $tabla ORDER BY id DESC");
    echo json_encode($stmt->fetchAll());
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['estado' => 'error', 'mensaje' => $e->getMessage()]);
}
